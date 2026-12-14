<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Log đăng nhập + hoạt động hằng ngày (bảng user_login_logs, user_activity_daily – migration 2026_12_14_000001).
 * Chưa migrate thì enabled()=false → bỏ qua, không ảnh hưởng đăng nhập / API.
 */
class UserActivity
{
    private static $enabled = null;

    public static function enabled()
    {
        if (self::$enabled === null) {
            try {
                // chỉ cache khi đã có bảng → migrate xong là ghi log ngay; chưa có bảng thì kiểm tra lại mỗi request
                self::$enabled = (bool)Cache::get('user_activity_tables_ready');
                if (!self::$enabled && Schema::hasTable('user_login_logs') && Schema::hasTable('user_activity_daily')) {
                    Cache::put('user_activity_tables_ready', 1, 86400);
                    self::$enabled = true;
                }
            } catch (\Throwable $e) {
                self::$enabled = false;
            }
        }
        return self::$enabled;
    }

    /** $event: login | login_failed | switch_role | logout */
    public static function logLogin($event, $userId = null, $hrmId = null, $roleId = null)
    {
        if (!self::enabled()) return;
        try {
            $req = request();
            DB::insert(
                "INSERT INTO user_login_logs (user_id, hrm_id, event, role_id, ip, user_agent, created_at) VALUES (?,?,?,?,?,?,?)",
                [
                    $userId ? (int)$userId : null,
                    $hrmId !== null ? mb_substr((string)$hrmId, 0, 100) : null,
                    $event,
                    $roleId ? (int)$roleId : null,
                    $req ? $req->ip() : null,
                    $req ? mb_substr((string)$req->userAgent(), 0, 500) : null,
                    date('Y-m-d H:i:s'),
                ]
            );
            if ($userId && $event !== 'login_failed') self::touch($userId);
        } catch (\Throwable $e) {
            Log::warning('UserActivity::logLogin ' . $e->getMessage());
        }
    }

    /** Ghi nhận user đang hoạt động – tối đa 1 lần ghi DB / user / phút */
    public static function touch($userId)
    {
        $userId = (int)$userId;
        if (!$userId || !self::enabled()) return;
        try {
            $minute = date('YmdHi');
            if (!Cache::add("user_activity:{$userId}:{$minute}", 1, 120)) return;
            $now = date('Y-m-d H:i:s');
            $req = request();
            DB::insert(
                "INSERT INTO user_activity_daily (user_id, activity_date, first_at, last_at, active_minutes, last_ip)
                 VALUES (?,?,?,?,1,?)
                 ON DUPLICATE KEY UPDATE last_at = VALUES(last_at), active_minutes = active_minutes + 1, last_ip = VALUES(last_ip)",
                [$userId, date('Y-m-d'), $now, $now, $req ? $req->ip() : null]
            );
        } catch (\Throwable $e) {
            Log::warning('UserActivity::touch ' . $e->getMessage());
        }
    }
}
