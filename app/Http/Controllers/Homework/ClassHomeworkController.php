<?php

namespace App\Http\Controllers\Homework;

use App\Http\Controllers\Controller;
use App\Providers\UtilityServiceProvider as u;
use App\Services\Homework\HomeworkClassService;
use App\Services\Homework\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Bài tập theo lớp (phía giáo viên/trợ giảng): danh sách lớp, link học viên, ma trận bài nộp, chấm bài
 */
class ClassHomeworkController extends Controller
{
    private $service;

    public function __construct(HomeworkClassService $service)
    {
        $this->service = $service;
    }

    /**
     * Danh sách lớp Speaking/Writing user được xem, kèm thống kê bài nộp
     */
    public function list(Request $request)
    {
        $bindings = [];
        $cond = "c.product_id IN (" . implode(',', $this->service->productIds()) . ") AND "
            . $this->service->scopeCondition(Auth::user());
        $cond .= (int) $request->status === 2 ? " AND c.cls_enddate < CURDATE()" : " AND c.status = 1 AND (c.cls_enddate IS NULL OR c.cls_enddate >= CURDATE())";
        if (!empty($request->product_id)) {
            $cond .= " AND c.product_id = ?";
            $bindings[] = (int) $request->product_id;
        }
        if (!empty($request->keyword)) {
            $cond .= " AND c.cls_name LIKE ?";
            $bindings[] = '%' . $request->keyword . '%';
        }

        $list = DB::select("SELECT c.id, c.cls_name, c.product_id, c.cls_startdate, c.cls_enddate,
                p.name AS product_name, b.name AS branch_name,
                (SELECT name FROM users WHERE id = c.teacher_id) AS teacher_name,
                (SELECT COUNT(DISTINCT student_id) FROM contracts WHERE class_id = c.id AND status IN (1,6)) AS total_students,
                (SELECT COUNT(*) FROM schedules WHERE class_id = c.id AND status > 0 AND class_date <= CURDATE()) AS lessons_done,
                (SELECT COUNT(*) FROM schedules WHERE class_id = c.id AND status > 0) AS total_lessons,
                (SELECT COUNT(*) FROM hw_submissions WHERE class_id = c.id AND status <> 'pending') AS total_submissions,
                (SELECT COUNT(*) FROM hw_submissions WHERE class_id = c.id AND status NOT IN ('pending','reviewed')) AS pending_review
            FROM classes AS c
            LEFT JOIN products AS p ON p.id = c.product_id
            LEFT JOIN branches AS b ON b.id = c.branch_id
            WHERE $cond
            ORDER BY c.cls_startdate DESC, c.id DESC", $bindings);

        return response()->json((object) ['status' => 1, 'data' => $list]);
    }

    /**
     * Chi tiết lớp: bài giao theo buổi, học viên + link, ma trận trạng thái nộp bài
     */
    public function show($classId)
    {
        $class = $this->service->findClassForUser((int) $classId, Auth::user());
        if (!$class) {
            return $this->fail('Không tìm thấy lớp hoặc bạn không có quyền xem lớp này');
        }
        $curriculum = $this->service->curriculumForProduct((int) $class->product_id);
        if (!$curriculum) {
            return $this->fail('Sản phẩm của lớp chưa có giáo trình bài tập');
        }

        $this->service->ensureAssignments($class, $curriculum, Auth::user()->id);
        $students = $this->service->students($class->id);
        $links = $this->service->ensureLinks($class->id, array_column($students, 'id'), Auth::user()->id);
        foreach ($students as $s) {
            $s->link_id = $links[$s->id]->id ?? null;
            $s->token = $links[$s->id]->token ?? null;
            $s->last_accessed_at = $links[$s->id]->last_accessed_at ?? null;
        }

        return response()->json((object) ['status' => 1, 'data' => [
            'class' => $class,
            'curriculum' => $curriculum,
            'assignments' => $this->assignments($class->id),
            'students' => $students,
            'submissions' => u::query("SELECT id, assignment_id, student_id, status, submitted_at, final_total_score
                FROM hw_submissions WHERE class_id = {$class->id}"),
        ]]);
    }

    /**
     * Thu hồi link cũ và tạo link mới cho học viên
     */
    public function regenerateLink($linkId)
    {
        $link = u::first("SELECT * FROM hw_student_links WHERE id = " . (int) $linkId);
        if (!$link || !$this->service->findClassForUser((int) $link->class_id, Auth::user())) {
            return $this->fail('Không có quyền với link này');
        }
        $token = $this->service->regenerateToken((int) $link->id);
        return response()->json((object) ['status' => 1, 'message' => 'Đã tạo link mới, link cũ không còn dùng được', 'data' => ['token' => $token]]);
    }

    /**
     * Cập nhật hạn nộp của 1 buổi
     */
    public function updateAssignment(Request $request, $id)
    {
        $assignment = u::first("SELECT * FROM hw_assignments WHERE id = " . (int) $id);
        if (!$assignment || !$this->service->findClassForUser((int) $assignment->class_id, Auth::user())) {
            return $this->fail('Không có quyền với bài tập này');
        }
        u::updateSimpleRow([
            'deadline_at' => $request->deadline_at ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::user()->id,
        ], ['id' => $assignment->id], 'hw_assignments');
        return response()->json((object) ['status' => 1, 'message' => 'Đã cập nhật hạn nộp']);
    }

    /**
     * Chi tiết bài nộp để chấm (kèm đề, câu trả lời, link media)
     */
    public function submission($id, MediaStorageService $storage)
    {
        $sub = u::first("SELECT hs.*, s.name AS student_name, s.lms_code, a.lesson_id, a.deadline_at,
                l.lesson_no, l.title AS lesson_title, l.material_url, l.playlist_url, l.test_video_url, l.sample_video_url,
                c.cls_name, c.product_id, (SELECT name FROM users WHERE id = hs.reviewer_id) AS reviewer_name
            FROM hw_submissions AS hs
            JOIN students AS s ON s.id = hs.student_id
            JOIN hw_assignments AS a ON a.id = hs.assignment_id
            JOIN hw_lessons AS l ON l.id = a.lesson_id
            JOIN classes AS c ON c.id = hs.class_id
            WHERE hs.id = " . (int) $id);
        if (!$sub || !$this->service->findClassForUser((int) $sub->class_id, Auth::user())) {
            return $this->fail('Không tìm thấy bài nộp');
        }
        $sub->media_url = $sub->media_key ? $storage->presignDownload($sub->media_key) : null;
        $sub->questions = $storage->decorateQuestions(u::query("SELECT * FROM hw_questions
            WHERE lesson_id = {$sub->lesson_id} ORDER BY sort_order, part_no, question_no, id"));
        $sub->answers = u::query("SELECT * FROM hw_answers WHERE submission_id = {$sub->id} ORDER BY part_no, question_no, id");
        $sub->nav = $this->navigation($sub);

        return response()->json((object) ['status' => 1, 'data' => $sub]);
    }

    /**
     * Điều hướng chấm liên tục trong lớp: bài trước / bài sau (theo buổi, tên HV) + bài chờ chấm kế tiếp
     */
    private function navigation($sub): array
    {
        $rows = u::query("SELECT hs.id, hs.status
            FROM hw_submissions AS hs
            JOIN hw_assignments AS a ON a.id = hs.assignment_id
            JOIN hw_lessons AS l ON l.id = a.lesson_id
            JOIN students AS s ON s.id = hs.student_id
            WHERE hs.class_id = {$sub->class_id} AND hs.status <> 'pending'
            ORDER BY l.lesson_no, s.name, hs.id");
        $ids = array_map('intval', array_column($rows, 'id'));
        $pos = array_search((int) $sub->id, $ids, true);
        $nextPending = null;
        // Bài chờ chấm kế tiếp: ưu tiên sau vị trí hiện tại, nếu hết thì quay lại từ đầu
        $ordered = $pos === false ? $rows : array_merge(array_slice($rows, $pos + 1), array_slice($rows, 0, $pos));
        foreach ($ordered as $r) {
            if ($r->status !== 'reviewed') {
                $nextPending = (int) $r->id;
                break;
            }
        }
        return [
            'prev' => $pos !== false && $pos > 0 ? $ids[$pos - 1] : null,
            'next' => $pos !== false && $pos < count($ids) - 1 ? $ids[$pos + 1] : null,
            'next_pending' => $nextPending,
            'position' => $pos === false ? 0 : $pos + 1,
            'total' => count($ids),
            'pending' => count(array_filter($rows, function ($r) {
                return $r->status !== 'reviewed';
            })),
        ];
    }

    /**
     * Lưu chấm bài của giáo viên → học viên thấy nhận xét trên link
     */
    public function review(Request $request, $id)
    {
        $sub = u::first("SELECT * FROM hw_submissions WHERE id = " . (int) $id);
        if (!$sub || !$this->service->findClassForUser((int) $sub->class_id, Auth::user())) {
            return $this->fail('Không tìm thấy bài nộp');
        }
        DB::transaction(function () use ($request, $sub) {
            $this->saveAnswerReviews($sub->id, is_array($request->answers) ? $request->answers : []);
            u::updateSimpleRow([
                'teacher_comment' => $request->teacher_comment,
                'final_total_score' => $request->final_total_score !== '' ? $request->final_total_score : null,
                'status' => 'reviewed',
                'reviewer_id' => Auth::user()->id,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['id' => $sub->id], 'hw_submissions');
        });
        return response()->json((object) ['status' => 1, 'message' => 'Đã lưu nhận xét, học viên có thể xem trên link']);
    }

    private function saveAnswerReviews(int $submissionId, array $answers): void
    {
        foreach ($answers as $a) {
            $a = (object) $a;
            if (empty($a->id)) {
                continue;
            }
            u::updateSimpleRow([
                'teacher_comment' => $a->teacher_comment ?? null,
                'teacher_score' => isset($a->teacher_score) && $a->teacher_score !== '' ? $a->teacher_score : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ], ['id' => (int) $a->id, 'submission_id' => $submissionId], 'hw_answers');
        }
    }

    private function assignments(int $classId): array
    {
        return u::query("SELECT a.id, a.lesson_id, a.open_at, a.deadline_at, l.lesson_no, l.title, l.parts,
                l.material_url, l.playlist_url,
                (SELECT COUNT(*) FROM hw_submissions WHERE assignment_id = a.id AND status <> 'pending') AS total_submitted,
                (SELECT COUNT(*) FROM hw_submissions WHERE assignment_id = a.id AND status = 'reviewed') AS total_reviewed
            FROM hw_assignments AS a
            JOIN hw_lessons AS l ON l.id = a.lesson_id AND l.status > 0
            WHERE a.class_id = $classId AND a.status > 0
            ORDER BY l.lesson_no");
    }

    private function fail(string $message)
    {
        return response()->json((object) ['status' => 0, 'message' => $message]);
    }
}
