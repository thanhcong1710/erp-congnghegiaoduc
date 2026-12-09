<?php

namespace App\Jobs;

use App\Services\Homework\Ai\SpeakingAiGrader;
use App\Services\Homework\Ai\WritingAiGrader;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Chấm AI chạy nền. Dispatch bằng dispatchAfterResponse() → chạy sau khi đã trả response,
 * không cần queue worker (QUEUE_CONNECTION=sync). Sau này có worker chỉ cần đổi sang dispatch().
 */
class HomeworkAiGradeJob
{
    use Dispatchable, Queueable;

    public $timeout = 600;

    private $submissionId;
    private $kind;
    private $action;
    private $questionIds;
    private $userId;
    private $force;

    public function __construct(int $submissionId, string $kind, string $action, ?array $questionIds, int $userId, bool $force = false)
    {
        $this->submissionId = $submissionId;
        $this->kind = $kind;
        $this->action = $action;
        $this->questionIds = $questionIds;
        $this->userId = $userId;
        $this->force = $force;
    }

    public function handle(WritingAiGrader $writing, SpeakingAiGrader $speaking)
    {
        set_time_limit($this->timeout);
        ignore_user_abort(true);
        $sub = DB::selectOne('SELECT hs.*, a.lesson_id FROM hw_submissions AS hs
            JOIN hw_assignments AS a ON a.id = hs.assignment_id WHERE hs.id = ?', [$this->submissionId]);
        if (!$sub) {
            return;
        }
        try {
            if ($this->kind === 'speaking') {
                $speaking->analyze($sub, $this->userId);
                return;
            }
            $items = $writing->pendingItems($sub, $this->questionIds, $this->force, $this->action);
            // Chia nhỏ để mỗi lần gọi AI không quá dài
            foreach (array_chunk($items, 15) as $chunk) {
                $this->action === 'upgrade_band'
                    ? $writing->upgrade($sub, $chunk, $this->userId)
                    : $writing->grade($sub, $chunk, $this->userId);
            }
        } catch (\Exception $e) {
            Log::error('HomeworkAiGradeJob: ' . $e->getMessage(), ['submission' => $this->submissionId]);
        }
    }
}
