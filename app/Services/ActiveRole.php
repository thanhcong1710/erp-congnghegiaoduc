<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Vai trò đang dùng (tài khoản có nhiều role).
 *
 * - Tài khoản nhiều role KHÔNG còn gộp quyền của tất cả role: người dùng chọn 1 vai trò ở menu tài khoản
 *   (góc phải), quyền/menu/dữ liệu đi theo đúng vai trò đó.
 * - Vai trò đang chọn lưu trong claim JWT `arole` (cấp lại token khi đổi vai trò – AuthController@switchRole).
 * - Chỉ áp dụng cho user ĐANG ĐĂNG NHẬP; tra role của người khác (danh sách Sale, CM...) và cron vẫn đọc đủ role.
 * - Token cũ không có claim → dùng vai trò mặc định theo PRIORITY (role cao nhất).
 */
class ActiveRole
{
    const CLAIM = 'arole';

    /** Thứ tự ưu tiên chọn vai trò mặc định khi đăng nhập */
    const PRIORITY = [999999, 686868, 1000002, 69, 56, 37, 68, 55, 36, 54, 70];

    /** Vai trò gán cứng trong request hiện tại (lúc login/switch – token mới chưa nằm trong request) */
    private static $override = null;
    private static $claimLoaded = false;
    private static $claim = null;
    private static $allCache = [];

    /** Toàn bộ role được gán cho user (bảng role_has_user) */
    public static function allRoleIds($userId)
    {
        $userId = (int)$userId;
        if (!isset(self::$allCache[$userId])) {
            self::$allCache[$userId] = array_map(function ($r) {
                return (int)$r->role_id;
            }, DB::select("SELECT role_id FROM role_has_user WHERE user_id = ?", [$userId]));
        }
        return self::$allCache[$userId];
    }

    /** Vai trò mặc định: ưu tiên $preferred nếu hợp lệ, sau đó theo PRIORITY */
    public static function defaultFor($userId, $preferred = null)
    {
        $all = self::allRoleIds($userId);
        if (!$all) return null;
        if ($preferred && in_array((int)$preferred, $all, true)) return (int)$preferred;
        foreach (self::PRIORITY as $r) {
            if (in_array($r, $all, true)) return $r;
        }
        return $all[0];
    }

    public static function setForRequest($roleId)
    {
        self::$override = $roleId ? (int)$roleId : null;
    }

    private static function currentUserId()
    {
        $user = Auth::user();
        return $user ? (int)$user->id : 0;
    }

    /** Vai trò đang dùng của user đăng nhập (null = user chỉ có ≤1 role hoặc không có token) */
    public static function current()
    {
        $uid = self::currentUserId();
        if (!$uid) return null;
        $all = self::allRoleIds($uid);
        if (count($all) <= 1) return $all ? $all[0] : null;

        if (self::$override && in_array(self::$override, $all, true)) return self::$override;
        if (!self::$claimLoaded) {
            self::$claimLoaded = true;
            try {
                if (JWTAuth::getToken()) {
                    $v = JWTAuth::getPayload()->get(self::CLAIM);
                    self::$claim = $v ? (int)$v : null;
                }
            } catch (\Throwable $e) {
                self::$claim = null;
            }
        }
        if (self::$claim && in_array(self::$claim, $all, true)) return self::$claim;
        return self::defaultFor($uid);
    }

    /** Role dùng để phân quyền: user đăng nhập → chỉ vai trò đang chọn; user khác → đủ role */
    public static function roleIds($userId)
    {
        $userId = (int)$userId;
        $all = self::allRoleIds($userId);
        if ($userId && $userId === self::currentUserId() && count($all) > 1) {
            $active = self::current();
            return $active ? [$active] : $all;
        }
        return $all;
    }

    /** Chuỗi dùng trong SQL `role_id IN (...)` */
    public static function sqlIn($userId)
    {
        $ids = self::roleIds($userId);
        return $ids ? implode(',', array_map('intval', $ids)) : '0';
    }

    public static function has($userId, $roleId)
    {
        return in_array((int)$roleId, self::roleIds($userId), true);
    }

    /** Danh sách vai trò để chọn (menu tài khoản) */
    public static function options($userId)
    {
        $rows = DB::select("SELECT r.id, r.name, r.code, COALESCE(NULLIF(r.description, ''), r.name) AS label
            FROM role_has_user AS ru JOIN roles AS r ON r.id = ru.role_id WHERE ru.user_id = ? ORDER BY r.id", [(int)$userId]);
        $order = array_flip(self::PRIORITY);
        usort($rows, function ($a, $b) use ($order) {
            return ($order[(int)$a->id] ?? 99) <=> ($order[(int)$b->id] ?? 99);
        });
        return array_map(function ($r) {
            return ['id' => (int)$r->id, 'name' => $r->label, 'code' => $r->code !== null && $r->code !== '' ? $r->code : $r->name];
        }, $rows);
    }
}
