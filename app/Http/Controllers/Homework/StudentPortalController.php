<?php

namespace App\Http\Controllers\Homework;

use App\Http\Controllers\Controller;
use App\Providers\UtilityServiceProvider as u;
use App\Services\Homework\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Trang bài tập của học viên – truy cập bằng link riêng (token), không cần đăng nhập
 */
class StudentPortalController extends Controller
{
    /**
     * Thông tin học viên + danh sách buổi + bài đã nộp + nhận xét (đã duyệt)
     */
    public function show($token, MediaStorageService $storage)
    {
        $link = $this->resolveLink($token);
        if (!$link) {
            return $this->fail('Link không hợp lệ hoặc đã hết hạn, vui lòng liên hệ giáo viên');
        }
        u::updateSimpleRow(['last_accessed_at' => date('Y-m-d H:i:s')], ['id' => $link->id], 'hw_student_links');

        $class = u::first("SELECT c.id, c.cls_name, c.product_id, p.name AS product_name,
                (SELECT name FROM users WHERE id = c.teacher_id) AS teacher_name
            FROM classes AS c LEFT JOIN products AS p ON p.id = c.product_id WHERE c.id = {$link->class_id}");
        $curriculum = u::first("SELECT id, title, skill, instruction FROM hw_curriculums
            WHERE product_id = {$class->product_id} AND status > 0 ORDER BY id LIMIT 1");

        return response()->json((object) ['status' => 1, 'data' => [
            'student' => u::first("SELECT id, name, lms_code FROM students WHERE id = {$link->student_id}"),
            'class' => $class,
            'curriculum' => $curriculum,
            'lessons' => $this->lessons($link, $storage),
        ]]);
    }

    /**
     * Ghi nhận học viên đã mở video TEST / SAMPLE (Speaking: SAMPLE chỉ mở sau khi làm thử TEST)
     */
    public function markViewed(Request $request, $token)
    {
        $link = $this->resolveLink($token);
        $assignment = $link ? $this->openAssignment($link, (int) $request->assignment_id) : null;
        if (!$assignment) {
            return $this->fail('Bài tập không hợp lệ');
        }
        $column = $request->type === 'sample' ? 'viewed_sample_at' : 'viewed_test_at';
        $sub = $this->upsertSubmission($link, $assignment, 'pending');
        if (empty($sub->$column)) {
            u::updateSimpleRow([$column => date('Y-m-d H:i:s')], ['id' => $sub->id], 'hw_submissions');
        }
        return response()->json((object) ['status' => 1]);
    }

    /**
     * Nộp bài Writing: câu trả lời theo từng câu hỏi (hoặc 1 bài viết chung)
     */
    public function submitWriting(Request $request, $token)
    {
        $link = $this->resolveLink($token);
        $assignment = $link ? $this->openAssignment($link, (int) $request->assignment_id) : null;
        if (!$assignment) {
            return $this->fail('Bài tập không hợp lệ');
        }
        $answers = is_array($request->answers) ? $request->answers : [];
        $text = trim((string) $request->text_content);
        if ($text === '' && !array_filter(array_column($answers, 'answer_text'))) {
            return $this->fail('Em chưa nhập bài làm');
        }
        $sub = $this->upsertSubmission($link, $assignment, 'submitted');
        if ($sub->status === 'reviewed') {
            return $this->fail('Bài đã được giáo viên chấm, không thể nộp lại');
        }

        DB::transaction(function () use ($sub, $answers, $text, $assignment) {
            u::updateSimpleRow(['text_content' => $text ?: null, 'status' => 'submitted',
                'submitted_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')], ['id' => $sub->id], 'hw_submissions');
            $this->replaceAnswers($sub->id, (int) $assignment->lesson_id, $answers);
        });
        return response()->json((object) ['status' => 1, 'message' => 'Nộp bài thành công!']);
    }

    /**
     * Cấp presigned URL để trình duyệt upload video/audio thẳng lên R2
     */
    public function presignUpload(Request $request, $token, MediaStorageService $storage)
    {
        $link = $this->resolveLink($token);
        $assignment = $link ? $this->openAssignment($link, (int) $request->assignment_id) : null;
        $mime = (string) $request->mime;
        if (!$assignment) {
            return $this->fail('Bài tập không hợp lệ');
        }
        if (!$storage->isAllowedMime($mime)) {
            return $this->fail('Định dạng file không được hỗ trợ (chỉ nhận video/audio)');
        }
        if ((int) $request->size > config('homework.max_upload_mb') * 1024 * 1024) {
            return $this->fail('File vượt quá ' . config('homework.max_upload_mb') . 'MB');
        }
        if (!$this->withinDailyLimit($link->id)) {
            return $this->fail('Em đã upload quá số lần cho phép hôm nay');
        }
        $key = $storage->makeSubmissionKey((int) $link->class_id, (int) $assignment->id, (int) $link->student_id, $mime);
        return response()->json((object) ['status' => 1, 'data' => ['key' => $key, 'upload_url' => $storage->presignUpload($key, $mime)]]);
    }

    /**
     * Xác nhận đã upload xong → lưu bài nộp Speaking
     */
    public function submitMedia(Request $request, $token, MediaStorageService $storage)
    {
        $link = $this->resolveLink($token);
        $assignment = $link ? $this->openAssignment($link, (int) $request->assignment_id) : null;
        if (!$assignment) {
            return $this->fail('Bài tập không hợp lệ');
        }
        $key = (string) $request->key;
        $prefix = "classes/{$link->class_id}/submissions/{$assignment->id}/{$link->student_id}/";
        if (strpos($key, $prefix) !== 0 || strpos($key, '..') !== false) {
            return $this->fail('Bài nộp không hợp lệ');
        }
        $meta = $storage->head($key);
        if (!$meta || $meta['size'] > config('homework.max_upload_mb') * 1024 * 1024) {
            return $this->fail('Không tìm thấy file hoặc file quá lớn, em upload lại nhé');
        }
        $sub = $this->upsertSubmission($link, $assignment, 'submitted');
        if ($sub->status === 'reviewed') {
            return $this->fail('Bài đã được giáo viên chấm, không thể nộp lại');
        }
        if ($sub->media_key && $sub->media_key !== $key) {
            $storage->delete($sub->media_key); // Xóa file cũ khi nộp lại
        }
        u::updateSimpleRow(['media_key' => $key, 'media_mime' => $meta['mime'], 'media_size' => $meta['size'],
            'status' => 'submitted', 'submitted_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')],
            ['id' => $sub->id], 'hw_submissions');
        return response()->json((object) ['status' => 1, 'message' => 'Nộp bài thành công!']);
    }

    private function lessons($link, MediaStorageService $storage): array
    {
        $lessons = u::query("SELECT a.id AS assignment_id, a.open_at, a.deadline_at,
                l.id AS lesson_id, l.lesson_no, l.title, l.parts, l.content, l.material_url,
                l.playlist_url, l.test_video_url, l.sample_video_url,
                hs.id AS submission_id, hs.status, hs.submitted_at, hs.text_content, hs.media_key,
                hs.viewed_test_at, hs.viewed_sample_at, hs.teacher_comment, hs.final_total_score, hs.reviewed_at
            FROM hw_assignments AS a
            JOIN hw_lessons AS l ON l.id = a.lesson_id AND l.status > 0
            LEFT JOIN hw_submissions AS hs ON hs.assignment_id = a.id AND hs.student_id = {$link->student_id}
            WHERE a.class_id = {$link->class_id} AND a.status > 0
            ORDER BY l.lesson_no");

        foreach ($lessons as $l) {
            $l->is_open = !$l->open_at || strtotime($l->open_at) <= time();
            $l->questions = $l->is_open
                ? $storage->decorateQuestions(u::query("SELECT id, sort_order, part_no, question_no, question_type,
                        prompt_text, keywords, image_key, max_score, rubric_json
                    FROM hw_questions WHERE lesson_id = {$l->lesson_id} ORDER BY sort_order, part_no, question_no, id"))
                : [];
            $l->answers = $l->submission_id ? $this->answersForStudent($l) : [];
            $l->media_url = $l->media_key ? $storage->presignDownload($l->media_key) : null;
            unset($l->media_key);
            if ($l->status !== 'reviewed') {
                $l->teacher_comment = null; // Chỉ hiện nhận xét khi giáo viên đã duyệt
                $l->final_total_score = null;
            }
        }
        return $lessons;
    }

    private function answersForStudent($lesson): array
    {
        $cols = $lesson->status === 'reviewed' ? 'question_id, answer_text, teacher_comment, teacher_score' : 'question_id, answer_text';
        return u::query("SELECT $cols FROM hw_answers WHERE submission_id = {$lesson->submission_id} ORDER BY part_no, question_no, id");
    }

    private function replaceAnswers(int $submissionId, int $lessonId, array $answers): void
    {
        DB::delete("DELETE FROM hw_answers WHERE submission_id = ?", [$submissionId]);
        $now = date('Y-m-d H:i:s');
        foreach ($answers as $a) {
            $a = (object) $a;
            // Chỉ nhận câu hỏi thuộc đúng buổi, bỏ qua mục tiêu đề (section)
            $question = !empty($a->question_id) ? u::first("SELECT id, part_no, question_no FROM hw_questions
                WHERE id = " . (int) $a->question_id . " AND lesson_id = $lessonId AND question_type <> 'section'") : null;
            if (!$question || trim((string) ($a->answer_text ?? '')) === '') {
                continue;
            }
            u::insertSimpleRow(['submission_id' => $submissionId, 'question_id' => $question->id,
                'part_no' => $question->part_no, 'question_no' => $question->question_no,
                'answer_text' => $a->answer_text, 'created_at' => $now, 'updated_at' => $now], 'hw_answers');
        }
    }

    /**
     * Lấy/tạo bản ghi bài nộp của học viên cho buổi
     */
    private function upsertSubmission($link, $assignment, string $initialStatus)
    {
        $now = date('Y-m-d H:i:s');
        DB::insert("INSERT IGNORE INTO hw_submissions (assignment_id, student_id, class_id, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?)", [$assignment->id, $link->student_id, $link->class_id, $initialStatus, $now, $now]);
        return DB::selectOne("SELECT * FROM hw_submissions WHERE assignment_id = ? AND student_id = ?", [$assignment->id, $link->student_id]);
    }

    private function resolveLink($token)
    {
        if (!is_string($token) || !preg_match('/^[A-Za-z0-9]{20,64}$/', $token)) {
            return null;
        }
        return DB::selectOne("SELECT * FROM hw_student_links WHERE token = ? AND status = 1
            AND (expired_at IS NULL OR expired_at > NOW())", [$token]);
    }

    private function openAssignment($link, int $assignmentId)
    {
        $a = DB::selectOne("SELECT * FROM hw_assignments WHERE id = ? AND class_id = ? AND status > 0", [$assignmentId, $link->class_id]);
        return $a && (!$a->open_at || strtotime($a->open_at) <= time()) ? $a : null;
    }

    private function withinDailyLimit(int $linkId): bool
    {
        $key = "hw_upload_{$linkId}_" . date('Ymd');
        $count = (int) Cache::get($key, 0);
        if ($count >= config('homework.max_uploads_per_day')) {
            return false;
        }
        Cache::put($key, $count + 1, now()->endOfDay());
        return true;
    }

    private function fail(string $message)
    {
        return response()->json((object) ['status' => 0, 'message' => $message]);
    }
}
