<?php

namespace App\Services;

use App\Models\LogStudents;
use App\Providers\UtilityServiceProvider as u;
use Illuminate\Support\Facades\DB;

/**
 * Điểm danh "BL" (attendance_status = 4) = bảo lưu đúng 1 buổi:
 *  - Chọn BL  → tạo 1 bản ghi `reserves` (1 buổi, start = end = ngày học, status 4 đã xử lý, is_reserved 1 giữ chỗ,
 *               meta_data.source = "attendance"), buổi đó schedule_has_student.status = 2 (không tính phí),
 *               contracts.reserved_sessions + 1, tính lại số buổi đã học / còn lại / ngày kết thúc.
 *  - Bỏ BL    → XOÁ bản ghi bảo lưu đã tạo, buổi tính phí lại (status = 1) – trừ khi còn phiếu bảo lưu
 *               theo khoảng ngày (màn Bảo lưu) phủ ngày đó.
 * Điểm danh "Học bù" (attendance_status = 3) = HS nghỉ buổi này nhưng đã học bù vào ngày khác:
 *  - lưu ngày học bù vào make_up_sessions (status 2 = đã học bù), buổi vẫn tính phí như đi học;
 *  - đổi sang trạng thái khác → huỷ bản ghi học bù (make_up_sessions status 3).
 * Dùng chung cho màn Điểm danh và phiếu Nhận xét tuần (cùng API lms/attendances/save).
 */
class AttendanceReserve
{
    const STATUS_BL = 4;
    const STATUS_MAKEUP = 3; // Đã học bù vào ngày... (make_up_sessions status 2), tính như buổi đi học
    const SOURCE = 'attendance';

    /** Bản ghi bảo lưu do điểm danh tạo cho dòng schedule_has_student */
    public static function find($shs)
    {
        return DB::table('reserves')
            ->where('contract_id', (int)$shs->contract_id)->where('student_id', (int)$shs->student_id)
            ->where('start_date', $shs->class_date)->where('end_date', $shs->class_date)
            ->where('session', 1)->where('status', 4)
            ->where('meta_data', 'LIKE', '%"source":"' . self::SOURCE . '"%')
            ->orderByDesc('id')->first();
    }

    /** Buổi đang là BL (đã đánh dấu BL, hoặc dữ liệu import cũ: status 2 mà chưa điểm danh) */
    public static function isBL($shs)
    {
        return (int)$shs->attendance_status === self::STATUS_BL || ((int)$shs->status === 2 && (int)$shs->attendance_status === 0);
    }

    /**
     * Ghi trạng thái điểm danh mới, đồng bộ bản ghi bảo lưu.
     * @return array [ok(bool), message]
     */
    public static function save($shs, $newStatus, $note, $userId, $makeupDate = null)
    {
        $newStatus = (int)$newStatus;
        $wasBL = self::isBL($shs);
        $now = date('Y-m-d H:i:s');

        if ($newStatus === self::STATUS_BL && !(int)$shs->contract_id) {
            return [false, 'Buổi học không gắn hợp đồng, không thể bảo lưu'];
        }

        $message = 'Cập nhật thành công';
        DB::transaction(function () use ($shs, $newStatus, $note, $userId, $now, $wasBL, $makeupDate, &$message) {
            $update = ['attendance_status' => $newStatus, 'note' => $note, 'updated_at' => $now, 'updator_id' => $userId];
            $contractId = (int)$shs->contract_id;

            if ($newStatus === self::STATUS_BL) {
                if (!self::find($shs)) {
                    $contract = DB::table('contracts')->where('id', $contractId)->first();
                    DB::table('reserves')->insert([
                        'student_id' => (int)$shs->student_id, 'type' => 0,
                        'start_date' => $shs->class_date, 'end_date' => $shs->class_date, 'session' => 1,
                        'status' => 4, 'is_reserved' => 1,
                        'creator_id' => $userId, 'created_at' => $now, 'approver_id' => $userId, 'approved_at' => $now,
                        'contract_id' => $contractId,
                        'branch_id' => $contract->branch_id ?? $shs->branch_id,
                        'product_id' => $contract->product_id ?? $shs->product_id,
                        'program_id' => $contract->program_id ?? $shs->program_id,
                        'class_id' => (int)$shs->class_id ?: null,
                        'note' => 'Bảo lưu 1 buổi từ điểm danh (BL)',
                        'meta_data' => json_encode(['source' => self::SOURCE, 'schedule_has_student_id' => (int)$shs->id]),
                    ]);
                    DB::update("UPDATE contracts SET reserved_sessions = IFNULL(reserved_sessions, 0) + 1, updated_at = ?, updator_id = ? WHERE id = ?", [$now, $userId, $contractId]);
                    LogStudents::logAdd((int)$shs->student_id, 'Bảo lưu buổi ' . date('d/m/Y', strtotime($shs->class_date)) . ' (điểm danh BL)', $userId);
                    $message = 'Đã bảo lưu buổi học – buổi này không tính phí';
                }
                $update['status'] = 2;
            } elseif ($wasBL) {
                $reserve = self::find($shs);
                if ($reserve) {
                    DB::table('reserves')->where('id', $reserve->id)->delete();
                    DB::update("UPDATE contracts SET reserved_sessions = GREATEST(IFNULL(reserved_sessions, 0) - 1, 0), updated_at = ?, updator_id = ? WHERE id = ?", [$now, $userId, $contractId]);
                    LogStudents::logAdd((int)$shs->student_id, 'Huỷ bảo lưu buổi ' . date('d/m/Y', strtotime($shs->class_date)) . ' (đổi điểm danh)', $userId);
                    $message = 'Đã huỷ bảo lưu – buổi học tính phí lại';
                }
                // Vẫn còn phiếu bảo lưu theo khoảng ngày phủ buổi này thì giữ không tính phí
                $covered = DB::table('reserves')->where('contract_id', $contractId)->where('student_id', (int)$shs->student_id)
                    ->where('status', 4)->where('is_reserved', 1)
                    ->where('start_date', '<=', $shs->class_date)->where('end_date', '>=', $shs->class_date)->exists();
                $update['status'] = $covered ? 2 : ($shs->class_date <= date('Y-m-d') ? 1 : 0);
            }

            self::syncMakeup($shs, $newStatus, $makeupDate, $userId, $now, $message);

            DB::table('schedule_has_student')->where('id', (int)$shs->id)->update($update);
            if ($contractId && ($newStatus === self::STATUS_BL || $wasBL)) self::recalc($contractId);
        });
        return [true, $message];
    }

    /** Học bù: ghi/huỷ bản ghi make_up_sessions gắn với buổi (schedule_student_id) */
    private static function syncMakeup($shs, $newStatus, $makeupDate, $userId, $now, &$message)
    {
        $active = DB::table('make_up_sessions')->where('schedule_student_id', (int)$shs->id)->whereIn('status', [1, 2])->orderByDesc('id')->first();
        $day = date('d/m/Y', strtotime($shs->class_date));
        if ($newStatus === self::STATUS_MAKEUP) {
            $row = ['to_class_date' => $makeupDate, 'status' => 2, 'updated_at' => $now, 'updator_id' => $userId];
            if ($active) {
                DB::table('make_up_sessions')->where('id', $active->id)->update($row);
            } else {
                DB::table('make_up_sessions')->insert($row + [
                    'student_id' => (int)$shs->student_id, 'schedule_student_id' => (int)$shs->id,
                    'from_class_id' => (int)$shs->class_id ?: null, 'from_class_date' => $shs->class_date,
                    'created_at' => $now, 'creator_id' => $userId,
                ]);
            }
            LogStudents::logAdd((int)$shs->student_id, 'Buổi ' . $day . ': đã học bù vào ngày ' . date('d/m/Y', strtotime($makeupDate)), $userId);
            $message = 'Đã ghi nhận học bù ngày ' . date('d/m/Y', strtotime($makeupDate));
        } elseif ($active && (int)$shs->attendance_status === self::STATUS_MAKEUP) {
            DB::table('make_up_sessions')->where('schedule_student_id', (int)$shs->id)->whereIn('status', [1, 2])
                ->update(['status' => 3, 'updated_at' => $now, 'updator_id' => $userId]);
            LogStudents::logAdd((int)$shs->student_id, 'Buổi ' . $day . ': huỷ ghi nhận học bù (đổi điểm danh)', $userId);
        }
    }

    /** Tính lại buổi đã học / còn lại / ngày kết thúc (u::updateDoneSessions cần HĐ đang học có lớp) */
    private static function recalc($contractId)
    {
        $c = DB::table('contracts')->where('id', $contractId)->first(['id', 'status', 'class_id']);
        if (!$c) return;
        if ((int)$c->status !== 6 || (int)$c->class_id) {
            u::updateDoneSessions($contractId);
        } else {
            DB::update("UPDATE contracts SET done_sessions = (SELECT count(id) FROM schedule_has_student WHERE contract_id = ? AND status = 1),
                left_sessions = summary_sessions - (SELECT count(id) FROM schedule_has_student WHERE contract_id = ? AND status = 1) WHERE id = ?",
                [$contractId, $contractId, $contractId]);
        }
        u::addLogContracts($contractId);
    }
}
