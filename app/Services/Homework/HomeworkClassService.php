<?php

namespace App\Services\Homework;

use App\Enums\SystemCode;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gắn lớp học (product 28/29) với giáo trình bài tập + quản lý link học viên
 */
class HomeworkClassService
{
    /**
     * Điều kiện SQL giới hạn lớp theo quyền user (alias bảng classes = c)
     * - Admin/CEO: tất cả
     * - Giáo viên: chỉ lớp mình là GV chủ nhiệm hoặc có dạy buổi nào đó
     * - Khác: theo chi nhánh được phân
     */
    public function scopeCondition($user): string
    {
        $userId = (int) $user->id;
        if ($user->hasRole([SystemCode::ROLE_ADMIN, SystemCode::ROLE_CEO_BRANCH, SystemCode::ROLE_TEACHER_LEADER])) {
            return '1=1';
        }
        if ($user->hasRole([SystemCode::ROLE_TEACHER])) {
            return "(c.teacher_id = $userId OR EXISTS (SELECT 1 FROM schedules AS sc
                WHERE sc.class_id = c.id AND sc.teacher_id = $userId))";
        }
        return "c.branch_id IN (" . $user->getBranchesHasUser() . ")";
    }

    public function productIds(): array
    {
        return array_values(config('homework.products'));
    }

    /**
     * Lấy lớp nếu user có quyền xem, null nếu không
     */
    public function findClassForUser(int $classId, $user)
    {
        $products = implode(',', $this->productIds());
        return u::first("SELECT c.*, p.name AS product_name, b.name AS branch_name,
                (SELECT name FROM users WHERE id = c.teacher_id) AS teacher_name
            FROM classes AS c
            LEFT JOIN products AS p ON p.id = c.product_id
            LEFT JOIN branches AS b ON b.id = c.branch_id
            WHERE c.id = $classId AND c.product_id IN ($products) AND " . $this->scopeCondition($user));
    }

    public function curriculumForProduct(int $productId)
    {
        return u::first("SELECT * FROM hw_curriculums WHERE product_id = $productId AND status > 0 ORDER BY id LIMIT 1");
    }

    /**
     * Tạo bài giao cho lớp: buổi học thứ N (theo ngày học) ↔ Buổi N của giáo trình.
     * Gọi lại nhiều lần không trùng (unique class_id + lesson_id); chỉ cập nhật ngày mở bài.
     */
    public function ensureAssignments($class, $curriculum, int $userId): void
    {
        $lessons = u::query("SELECT id, lesson_no FROM hw_lessons
            WHERE curriculum_id = {$curriculum->id} AND status > 0 ORDER BY lesson_no");
        $schedules = u::query("SELECT id, class_date FROM schedules
            WHERE class_id = {$class->id} AND status > 0 ORDER BY class_date, id");
        $now = date('Y-m-d H:i:s');

        foreach ($lessons as $lesson) {
            $schedule = $schedules[$lesson->lesson_no - 1] ?? null;
            DB::insert("INSERT INTO hw_assignments (class_id, lesson_id, schedule_id, open_at, status, creator_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, 1, ?, ?, ?)
                ON DUPLICATE KEY UPDATE schedule_id = VALUES(schedule_id), open_at = VALUES(open_at)", [
                $class->id,
                $lesson->id,
                $schedule ? $schedule->id : null,
                $schedule ? $schedule->class_date . ' 00:00:00' : null,
                $userId,
                $now,
                $now,
            ]);
        }
    }

    /**
     * Học viên của lớp: đang học (hợp đồng 1,6) + đã từng có link (để giữ lịch sử)
     */
    public function students(int $classId): array
    {
        return u::query("SELECT s.id, s.name, s.lms_code, s.gud_mobile1, s.gud_name1,
                MAX(ct.enrolment_start_date) AS enrolment_start_date, MAX(ct.enrolment_last_date) AS enrolment_last_date,
                MAX(CASE WHEN ct.status IN (1,6) THEN 1 ELSE 0 END) AS is_active
            FROM students AS s
            LEFT JOIN contracts AS ct ON ct.student_id = s.id AND ct.class_id = $classId
            WHERE s.id IN (
                SELECT student_id FROM contracts WHERE class_id = $classId AND status IN (1,6)
                UNION SELECT student_id FROM hw_student_links WHERE class_id = $classId
            )
            GROUP BY s.id, s.name, s.lms_code, s.gud_mobile1, s.gud_name1
            ORDER BY is_active DESC, s.name");
    }

    /**
     * Đảm bảo mỗi học viên có 1 link (token) cho lớp; trả về map student_id => link row
     */
    public function ensureLinks(int $classId, array $studentIds, int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        foreach ($studentIds as $studentId) {
            DB::insert("INSERT IGNORE INTO hw_student_links (student_id, class_id, token, expired_at, status, creator_id, created_at, updated_at)
                VALUES (?, ?, ?, ?, 1, ?, ?, ?)", [
                (int) $studentId,
                $classId,
                $this->newToken(),
                $this->expiredAt(),
                $userId,
                $now,
                $now,
            ]);
        }
        $rows = u::query("SELECT * FROM hw_student_links WHERE class_id = $classId");
        $map = [];
        foreach ($rows as $row) {
            $map[$row->student_id] = $row;
        }
        return $map;
    }

    /**
     * Tạo lại token (thu hồi link cũ)
     */
    public function regenerateToken(int $linkId): string
    {
        $token = $this->newToken();
        u::updateSimpleRow([
            'token' => $token,
            'expired_at' => $this->expiredAt(),
            'status' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ], ['id' => $linkId], 'hw_student_links');
        return $token;
    }

    private function newToken(): string
    {
        return Str::random(48);
    }

    private function expiredAt(): ?string
    {
        $days = (int) config('homework.student_link_ttl_days');
        return $days > 0 ? date('Y-m-d H:i:s', strtotime("+$days days")) : null;
    }
}
