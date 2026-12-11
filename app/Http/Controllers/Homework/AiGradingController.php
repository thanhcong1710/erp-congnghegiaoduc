<?php

namespace App\Http\Controllers\Homework;

use App\Enums\SystemCode;
use App\Http\Controllers\Controller;
use App\Jobs\HomeworkAiGradeJob;
use App\Services\Homework\Ai\AiAccuracyService;
use App\Services\Homework\Ai\AiUsageService;
use App\Services\Homework\Ai\SpeakingAiGrader;
use App\Services\Homework\Ai\WritingAiGrader;
use App\Services\Homework\HomeworkClassService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * AI gợi ý chấm bài (giáo viên bấm theo câu / cả bài) + thống kê lượt gọi AI để tính tiền
 */
class AiGradingController extends Controller
{
    private $classes;

    public function __construct(HomeworkClassService $classes)
    {
        $this->classes = $classes;
    }

    /**
     * POST submissions/{id}/ai  { action: grade|upgrade_band, question_ids?: [], force?: bool }
     */
    public function grade(Request $request, $id, WritingAiGrader $writing, SpeakingAiGrader $speaking, AiUsageService $usage)
    {
        $sub = $this->findSubmission((int) $id);
        if (!$sub) {
            return $this->fail('Không tìm thấy bài nộp');
        }
        $force = (bool) $request->force;
        if ((int) $sub->product_id === (int) config('homework.products.speaking')) {
            return $this->gradeSpeaking($sub, $force, $speaking, $usage);
        }
        $action = $request->action === 'upgrade_band' ? 'upgrade_band' : 'grade';
        $questionIds = is_array($request->question_ids) ? array_map('intval', $request->question_ids) : null;
        return $this->gradeWriting($sub, $action, $questionIds, $force, $writing, $usage);
    }

    private function gradeWriting($sub, string $action, ?array $questionIds, bool $force, WritingAiGrader $writing, AiUsageService $usage)
    {
        $items = $writing->pendingItems($sub, $questionIds, $force, $action);
        if (!$items) {
            return $this->ok('Đã có gợi ý AI cho các câu này', ['mode' => 'cached', 'ai' => $this->aiState($sub->id)]);
        }
        $hash = $writing->contentHash($sub, $action);
        if ($usage->isBillable((int) $sub->id, $action, $hash) && !$usage->withinQuota('text')) {
            return $this->fail('Đã hết hạn mức lượt AI (TEXT) của tháng này');
        }
        $userId = (int) Auth::user()->id;
        if ($writing->callCount($items, $action) <= (int) config('homework.ai.sync_max_calls')) {
            try {
                $action === 'upgrade_band' ? $writing->upgrade($sub, $items, $userId) : $writing->grade($sub, $items, $userId);
            } catch (\Exception $e) {
                return $this->fail('AI lỗi, vui lòng thử lại: ' . mb_substr($e->getMessage(), 0, 150));
            }
            return $this->ok('AI đã gợi ý xong', ['mode' => 'sync', 'ai' => $this->aiState($sub->id)]);
        }
        if ($action === 'grade') {
            $writing->markProcessing($items);
        }
        HomeworkAiGradeJob::dispatchAfterResponse((int) $sub->id, 'writing', $action, $questionIds, $userId, $force);
        return $this->ok('AI đang chấm ' . count($items) . ' câu...', ['mode' => 'async', 'ai' => $this->aiState($sub->id)]);
    }

    private function gradeSpeaking($sub, bool $force, SpeakingAiGrader $speaking, AiUsageService $usage)
    {
        if (!$sub->media_key) {
            return $this->fail('Bài nộp chưa có video/audio');
        }
        if (!$force && $speaking->isFresh($sub)) {
            return $this->ok('Đã có phân tích AI', ['mode' => 'cached', 'ai' => $this->aiState($sub->id)]);
        }
        if ($sub->ai_status === 'processing') {
            return $this->ok('AI đang phân tích...', ['mode' => 'async', 'ai' => $this->aiState($sub->id)]);
        }
        if ($usage->isBillable((int) $sub->id, 'grade', $speaking->contentHash($sub)) && !$usage->withinQuota('video')) {
            return $this->fail('Đã hết hạn mức lượt AI (VIDEO) của tháng này');
        }
        $speaking->markProcessing($sub);
        HomeworkAiGradeJob::dispatchAfterResponse((int) $sub->id, 'speaking', 'grade', null, (int) Auth::user()->id, $force);
        return $this->ok('AI đang phân tích bài nói (khoảng 30–90 giây)...', ['mode' => 'async', 'ai' => $this->aiState($sub->id)]);
    }

    /**
     * GET submissions/{id}/ai – trạng thái & kết quả AI (FE gọi lặp khi đang chạy nền)
     */
    public function status($id)
    {
        if (!$this->findSubmission((int) $id)) {
            return $this->fail('Không tìm thấy bài nộp');
        }
        return $this->ok('', ['ai' => $this->aiState((int) $id)]);
    }

    private function aiState(int $submissionId): array
    {
        $sub = DB::selectOne('SELECT ai_status, ai_feedback, ai_error, ai_total_score, ai_graded_at FROM hw_submissions WHERE id = ?', [$submissionId]);
        $answers = DB::select('SELECT id, question_id, ai_score, ai_feedback, ai_status, ai_upgrade, ai_graded_at
            FROM hw_answers WHERE submission_id = ?', [$submissionId]);
        foreach ($answers as $a) {
            $a->ai_feedback = $a->ai_feedback ? json_decode($a->ai_feedback, true) : null;
            $a->ai_upgrade = $a->ai_upgrade ? json_decode($a->ai_upgrade, true) : null;
        }
        return [
            'status' => $sub->ai_status,
            'feedback' => $sub->ai_feedback ? json_decode($sub->ai_feedback, true) : null,
            'error' => $sub->ai_error,
            'total' => $sub->ai_total_score,
            'graded_at' => $sub->ai_graded_at,
            'answers' => $answers,
            'votes' => app(AiAccuracyService::class)->votesOf($submissionId, (int) Auth::user()->id),
            'feedback_ready' => app(AiAccuracyService::class)->feedbackReady(),
        ];
    }

    /**
     * POST submissions/{id}/ai-feedback { answer_id, target: error|score, error_index, verdict: 1|-1 }
     * Giáo viên đánh giá ✓/✗ lỗi / điểm AI nêu – dữ liệu để đo & cải tiến prompt
     */
    public function feedback(Request $request, $id, AiAccuracyService $accuracy)
    {
        if (!$accuracy->feedbackReady()) {
            return $this->fail('Chức năng chưa sẵn sàng (chưa chạy migration hw_ai_feedbacks)');
        }
        if (!$this->findSubmission((int) $id)) {
            return $this->fail('Không tìm thấy bài nộp');
        }
        $answer = DB::selectOne('SELECT * FROM hw_answers WHERE id = ? AND submission_id = ?', [(int) $request->answer_id, (int) $id]);
        if (!$answer || !$answer->ai_feedback) {
            return $this->fail('Câu này chưa có gợi ý AI');
        }
        $target = $request->target === 'score' ? 'score' : 'error';
        $accuracy->vote($answer, $target, (int) $request->error_index, (int) $request->verdict, (int) Auth::user()->id);
        return $this->ok('Đã ghi nhận đánh giá', ['votes' => $accuracy->votesOf((int) $id, (int) Auth::user()->id)]);
    }

    /**
     * GET guide/pricing – bảng giá + lượt AI đã dùng tháng này/tháng trước + gói rẻ nhất (admin/CEO)
     */
    public function pricing()
    {
        if (!Auth::user()->hasRole([SystemCode::ROLE_ADMIN, SystemCode::ROLE_CEO_BRANCH])) {
            return $this->fail('Chỉ quản trị viên xem được bảng giá');
        }
        $c = config('homework.ai');
        $months = [];
        foreach ([date('Y-m'), date('Y-m', strtotime('first day of last month'))] as $m) {
            $usage = $this->billableUnits($m);
            $months[] = ['month' => $m] + $usage + ['best' => $this->cheapestPackage($usage['text'], $usage['video'])];
        }
        return $this->ok('', [
            'pricing' => $c['pricing'],
            'over' => ['text' => $c['price_text_vnd'], 'video' => $c['price_video_vnd']],
            'video_minutes_per_unit' => $c['video_minutes_per_unit'],
            'usage' => $months,
        ]);
    }

    private function billableUnits(string $month): array
    {
        $rows = DB::select('SELECT billing_type, SUM(unit_count) AS units FROM hw_ai_usages
            WHERE billable = 1 AND created_at >= ? AND created_at < ? GROUP BY billing_type',
            [$month . '-01 00:00:00', date('Y-m-01 00:00:00', strtotime($month . '-01 +1 month'))]);
        $out = ['text' => 0, 'video' => 0];
        foreach ($rows as $r) {
            $out[$r->billing_type] = (int) $r->units;
        }
        return $out;
    }

    /**
     * Gói có tổng phí AI thấp nhất (giá gói + lượt vượt) cho số lượt đã dùng
     */
    private function cheapestPackage(int $text, int $video): array
    {
        $c = config('homework.ai');
        $best = null;
        foreach ($c['pricing']['packages'] as $p) {
            $cost = $p['price_vnd'] + max(0, $text - $p['text']) * $c['price_text_vnd'] + max(0, $video - $p['video']) * $c['price_video_vnd'];
            if (!$best || $cost < $best['ai_vnd']) {
                $best = ['code' => $p['code'], 'name' => $p['name'], 'ai_vnd' => $cost];
            }
        }
        $best['total_vnd'] = $best['ai_vnd'] + $c['pricing']['storage_vnd'];
        return $best;
    }

    /**
     * GET ai-usages/accuracy?month=YYYY-MM&class_id= – độ khớp điểm AI với GV + phiếu ✓/✗ (admin/CEO)
     */
    public function accuracy(Request $request, AiAccuracyService $accuracy)
    {
        if (!Auth::user()->hasRole([SystemCode::ROLE_ADMIN, SystemCode::ROLE_CEO_BRANCH])) {
            return $this->fail('Chỉ quản trị viên xem được báo cáo độ chính xác AI');
        }
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : date('Y-m');
        $from = $month . '-01 00:00:00';
        $to = date('Y-m-01 00:00:00', strtotime($from . ' +1 month'));
        $classId = $request->class_id ? (int) $request->class_id : null;
        return $this->ok('', ['month' => $month, 'feedback_ready' => $accuracy->feedbackReady()] + $accuracy->report($from, $to, $classId));
    }

    /**
     * GET ai-usages/report?month=YYYY-MM&class_id=&billing_type=
     * Admin/CEO thấy số tiền; người khác chỉ thấy lượt do mình gọi.
     */
    public function report(Request $request)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : date('Y-m');
        $isAdmin = Auth::user()->hasRole([SystemCode::ROLE_ADMIN, SystemCode::ROLE_CEO_BRANCH]);
        $cond = 'u.created_at >= ? AND u.created_at < ?';
        $bind = [$month . '-01 00:00:00', date('Y-m-01 00:00:00', strtotime($month . '-01 +1 month'))];
        if (!$isAdmin) {
            $cond .= ' AND u.triggered_by = ?';
            $bind[] = (int) Auth::user()->id;
        }
        foreach (['class_id', 'billing_type'] as $f) {
            if (!empty($request->$f)) {
                $cond .= " AND u.$f = ?";
                $bind[] = $f === 'class_id' ? (int) $request->$f : (string) $request->$f;
            }
        }
        $select = "u.billing_type, SUM(u.unit_count) AS units, COUNT(*) AS calls,
            SUM(u.status = 'error') AS errors";
        $data = [
            'month' => $month,
            'is_admin' => $isAdmin,
            'prices' => ['text' => config('homework.ai.price_text_vnd'), 'video' => config('homework.ai.price_video_vnd')],
            'quota' => ['text' => config('homework.ai.quota_text_monthly'), 'video' => config('homework.ai.quota_video_monthly')],
            'summary' => DB::select("SELECT $select FROM hw_ai_usages u WHERE $cond GROUP BY u.billing_type", $bind),
            'by_class' => DB::select("SELECT u.class_id, c.cls_name, $select FROM hw_ai_usages u LEFT JOIN classes c ON c.id = u.class_id
                WHERE $cond GROUP BY u.class_id, c.cls_name, u.billing_type ORDER BY units DESC", $bind),
            'by_teacher' => DB::select("SELECT u.triggered_by, us.name AS teacher_name, $select FROM hw_ai_usages u LEFT JOIN users us ON us.id = u.triggered_by
                WHERE $cond GROUP BY u.triggered_by, us.name, u.billing_type ORDER BY units DESC", $bind),
            'by_day' => DB::select("SELECT DATE(u.created_at) AS day, $select FROM hw_ai_usages u WHERE $cond
                GROUP BY DATE(u.created_at), u.billing_type ORDER BY day", $bind),
        ];
        // Không trả chi phí Gemini thực tế ra ngoài; giáo viên không xem đơn giá / số tiền
        if (!$isAdmin) {
            unset($data['prices']);
        }
        return $this->ok('', $data);
    }

    private function findSubmission(int $id)
    {
        $sub = DB::selectOne('SELECT hs.*, a.lesson_id, c.product_id FROM hw_submissions AS hs
            JOIN hw_assignments AS a ON a.id = hs.assignment_id
            JOIN classes AS c ON c.id = hs.class_id WHERE hs.id = ?', [$id]);
        return $sub && $this->classes->findClassForUser((int) $sub->class_id, Auth::user()) ? $sub : null;
    }

    private function ok(string $message, array $data)
    {
        return response()->json((object) ['status' => 1, 'message' => $message, 'data' => $data]);
    }

    private function fail(string $message)
    {
        return response()->json((object) ['status' => 0, 'message' => $message]);
    }
}
