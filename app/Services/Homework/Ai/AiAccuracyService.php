<?php

namespace App\Services\Homework\Ai;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Đo chất lượng AI chấm:
 * - A6: so điểm AI với điểm giáo viên chốt (các câu có cả 2 điểm) – sai số TB, khớp tuyệt đối, lệch ≤ 1.
 * - A7: giáo viên bấm ✓/✗ cho từng lỗi / điểm AI nêu → tỉ lệ đúng theo loại lỗi.
 */
class AiAccuracyService
{
    public function feedbackReady(): bool
    {
        static $ready = null;
        return $ready ?? ($ready = Schema::hasTable('hw_ai_feedbacks'));
    }

    /**
     * Ghi / cập nhật đánh giá của giáo viên (1 người – 1 lỗi – 1 phiếu)
     */
    public function vote($answer, string $target, int $errorIndex, int $verdict, int $userId): void
    {
        $fb = json_decode($answer->ai_feedback ?? '', true) ?: [];
        $err = $target === 'error' ? ($fb['errors'][$errorIndex] ?? null) : null;
        $now = date('Y-m-d H:i:s');
        $key = ['answer_id' => (int) $answer->id, 'target' => $target, 'error_index' => $target === 'error' ? $errorIndex : -1, 'user_id' => $userId];
        $row = [
            'submission_id' => (int) $answer->submission_id,
            'question_id' => (int) $answer->question_id,
            'error_type' => $err['type'] ?? null,
            'item_text' => $err ? mb_substr(($err['original'] ?? '') . ' → ' . ($err['fix'] ?? ''), 0, 1000) : ('Điểm AI ' . ($fb['score'] ?? '—')),
            'verdict' => $verdict >= 0 ? 1 : -1,
            'prompt_version' => $fb['prompt_version'] ?? null,
            'model' => $answer->ai_model ?? null,
            'updated_at' => $now,
        ];
        $exists = DB::selectOne('SELECT id FROM hw_ai_feedbacks WHERE answer_id = ? AND target = ? AND error_index = ? AND user_id = ?', array_values($key));
        $exists
            ? u::updateSimpleRow($row, ['id' => $exists->id], 'hw_ai_feedbacks')
            : u::insertSimpleRow($key + $row + ['created_at' => $now], 'hw_ai_feedbacks');
    }

    /**
     * Phiếu của 1 người cho các câu của bài nộp: [answer_id => ['score' => v, 'errors' => [idx => v]]]
     */
    public function votesOf(int $submissionId, int $userId): array
    {
        if (!$this->feedbackReady()) {
            return [];
        }
        $out = [];
        foreach (DB::select('SELECT answer_id, target, error_index, verdict FROM hw_ai_feedbacks WHERE submission_id = ? AND user_id = ?', [$submissionId, $userId]) as $v) {
            if ($v->target === 'score') {
                $out[$v->answer_id]['score'] = (int) $v->verdict;
            } else {
                $out[$v->answer_id]['errors'][$v->error_index] = (int) $v->verdict;
            }
        }
        return $out;
    }

    /**
     * Báo cáo theo tháng (theo ngày giáo viên chốt bài)
     */
    public function report(string $from, string $to, ?int $classId): array
    {
        return [
            'scores' => $this->scoreAgreement($from, $to, $classId),
            'feedback' => $this->feedbackStats($from, $to, $classId),
        ];
    }

    private function scoreAgreement(string $from, string $to, ?int $classId): array
    {
        $sql = "SELECT q.question_type AS type, a.ai_score, a.teacher_score, a.ai_feedback FROM hw_answers a
            JOIN hw_questions q ON q.id = a.question_id JOIN hw_submissions s ON s.id = a.submission_id
            WHERE a.ai_score IS NOT NULL AND a.teacher_score IS NOT NULL AND a.teacher_score <> ''
            AND s.reviewed_at >= ? AND s.reviewed_at < ?";
        $bind = [$from, $to];
        if ($classId) {
            $sql .= ' AND s.class_id = ?';
            $bind[] = $classId;
        }
        $groups = [];
        foreach (DB::select($sql, $bind) as $r) {
            $version = (json_decode($r->ai_feedback ?? '', true) ?: [])['prompt_version'] ?? 'v1';
            $groups[$r->type . '|' . $version][] = [(float) $r->ai_score, (float) $r->teacher_score];
        }
        $rows = [];
        foreach ($groups as $k => $pairs) {
            [$type, $version] = explode('|', $k);
            $rows[] = ['type' => $type, 'prompt_version' => $version] + $this->agreement($pairs);
        }
        return $rows;
    }

    private function agreement(array $pairs): array
    {
        $n = count($pairs);
        $diff = array_map(function ($p) {
            return $p[0] - $p[1];
        }, $pairs);
        $abs = array_map('abs', $diff);
        return [
            'n' => $n,
            'mae' => round(array_sum($abs) / $n, 2),
            'bias' => round(array_sum($diff) / $n, 2), // > 0: AI chấm cao hơn GV
            'exact' => round(count(array_filter($abs, function ($d) {
                return $d < 0.01;
            })) / $n, 3),
            'within1' => round(count(array_filter($abs, function ($d) {
                return $d <= 1;
            })) / $n, 3),
            'avg_ai' => round(array_sum(array_column($pairs, 0)) / $n, 2),
            'avg_teacher' => round(array_sum(array_column($pairs, 1)) / $n, 2),
        ];
    }

    private function feedbackStats(string $from, string $to, ?int $classId): array
    {
        if (!$this->feedbackReady()) {
            return [];
        }
        $sql = "SELECT f.target, COALESCE(f.error_type, '-') AS error_type, f.prompt_version,
            SUM(f.verdict = 1) AS up, SUM(f.verdict = -1) AS down
            FROM hw_ai_feedbacks f JOIN hw_submissions s ON s.id = f.submission_id
            WHERE f.updated_at >= ? AND f.updated_at < ?";
        $bind = [$from, $to];
        if ($classId) {
            $sql .= ' AND s.class_id = ?';
            $bind[] = $classId;
        }
        return DB::select($sql . ' GROUP BY f.target, error_type, f.prompt_version ORDER BY f.target, down DESC', $bind);
    }
}
