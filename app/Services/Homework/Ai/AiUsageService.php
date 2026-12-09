<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Ghi nhận lượt gọi AI & quy tắc tính tiền:
 * - 1 lượt = 1 bài nộp với 1 nội dung (content_hash) cho mỗi action (grade / upgrade_band)
 * - VIDEO: thêm 1 lượt cho mỗi video_minutes_per_unit phút
 * - Lỗi, lấy lại kết quả cũ → không tính
 */
class AiUsageService
{
    /**
     * Lần gọi này có bị tính tiền không (đã có lượt tính tiền cùng bài + action + nội dung thì không)
     */
    public function isBillable(int $submissionId, string $action, string $contentHash): bool
    {
        return !DB::selectOne(
            "SELECT id FROM hw_ai_usages WHERE submission_id = ? AND action = ? AND content_hash = ? AND billable = 1 AND status = 'ok' LIMIT 1",
            [$submissionId, $action, $contentHash]
        );
    }

    /**
     * Còn hạn mức tháng cho loại text/video không
     */
    public function withinQuota(string $billingType): bool
    {
        $quota = (int) config("homework.ai.quota_{$billingType}_monthly");
        if ($quota <= 0) {
            return true;
        }
        $used = DB::selectOne(
            "SELECT COALESCE(SUM(unit_count), 0) AS n FROM hw_ai_usages
            WHERE billing_type = ? AND billable = 1 AND created_at >= ?",
            [$billingType, date('Y-m-01 00:00:00')]
        );
        return (int) $used->n < $quota;
    }

    public function videoUnits(?int $seconds): int
    {
        $perUnit = max(1, (int) config('homework.ai.video_minutes_per_unit')) * 60;
        return max(1, (int) ceil(((int) $seconds) / $perUnit));
    }

    public function costUsd(array $usage): float
    {
        $c = config('homework.ai');
        return round(($usage['input_tokens'] * $c['usd_per_m_input']
            + $usage['audio_tokens'] * $c['usd_per_m_audio']
            + $usage['output_tokens'] * $c['usd_per_m_output']) / 1e6, 6);
    }

    /**
     * Ghi 1 dòng usage
     */
    public function record($submission, array $data): void
    {
        $usage = $data['usage'] ?? ['input_tokens' => 0, 'audio_tokens' => 0, 'output_tokens' => 0];
        $ok = ($data['status'] ?? 'ok') === 'ok';
        $billable = $ok && !empty($data['billable']);
        $now = date('Y-m-d H:i:s');
        u::insertSimpleRow([
            'submission_id' => $submission->id,
            'class_id' => $submission->class_id,
            'branch_id' => $this->branchOf((int) $submission->class_id),
            'student_id' => $submission->student_id,
            'lesson_id' => $submission->lesson_id ?? null,
            'billing_type' => $data['billing_type'],
            'action' => $data['action'],
            'question_ids' => isset($data['question_ids']) ? json_encode(array_values($data['question_ids'])) : null,
            'media_seconds' => $data['media_seconds'] ?? null,
            'input_tokens' => $usage['input_tokens'],
            'output_tokens' => $usage['output_tokens'],
            'audio_tokens' => $usage['audio_tokens'],
            'provider' => 'gemini',
            'model' => $data['model'] ?? null,
            'cost_usd' => $this->costUsd($usage),
            'billable' => $billable ? 1 : 0,
            'unit_count' => $billable ? ($data['units'] ?? 1) : 0,
            'content_hash' => $data['content_hash'] ?? null,
            'status' => $ok ? 'ok' : 'error',
            'error' => isset($data['error']) ? mb_substr($data['error'], 0, 1000) : null,
            'triggered_by' => $data['user_id'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'hw_ai_usages');
    }

    private function branchOf(int $classId): ?int
    {
        $c = u::first("SELECT branch_id FROM classes WHERE id = $classId");
        return $c ? (int) $c->branch_id : null;
    }
}
