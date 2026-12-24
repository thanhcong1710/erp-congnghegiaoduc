<?php

namespace App\Http\Controllers;

use App\Providers\UtilityServiceProvider as u;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Đội Sale (CRM): Trưởng nhóm Kinh doanh (theo vai trò đang chọn) tạo tài khoản Sale cho team mình
 * và bật/khoá tài khoản Sale cấp dưới (cây users.manager_id).
 * - Tài khoản tạo ra luôn là Nhân viên kinh doanh, người quản lý = trưởng nhóm; role/quản lý không nhận từ request.
 * - Mã nhân viên do hệ thống tự sinh: S + số lớn nhất hiện có + 1 (S001, S002...).
 */
class SaleTeamController extends Controller
{
    const ROLE_LEADER = 69;
    const ROLE_SALE = 68;
    /** Tài khoản kiêm các vai trò này (Admin, GĐTT, Kế toán) thì trưởng nhóm không được khoá/mở */
    const PROTECTED_ROLES = [999999, 686868, 1000002];
    const CODE_LOCK = 'users_hrm_id_seq';

    private function allowed()
    {
        return Auth::user()->checkRole(self::ROLE_LEADER);
    }

    private function fail($message)
    {
        return response()->json((object)['status' => 0, 'message' => $message, 'data' => null]);
    }

    private function denied()
    {
        return $this->fail('Chức năng chỉ dành cho Trưởng nhóm Kinh doanh');
    }

    /** ID cấp dưới mọi tầng, gồm cả tài khoản đã khoá (User::getStaffHasUser chỉ lấy tài khoản đang hoạt động) */
    private function teamIds()
    {
        $children = [];
        foreach (DB::select("SELECT id, manager_id FROM users WHERE manager_id > 0 AND deleted_at IS NULL") as $r) {
            $children[(int)$r->manager_id][] = (int)$r->id;
        }
        $me = (int)Auth::user()->id;
        $seen = [$me => true];
        $queue = [$me];
        while ($queue) {
            foreach ($children[array_shift($queue)] ?? [] as $id) {
                if (isset($seen[$id])) continue;
                $seen[$id] = true;
                $queue[] = $id;
            }
        }
        unset($seen[$me]);
        return array_keys($seen);
    }

    /** Sale / Trưởng nhóm Sale trong team; $id > 0 → chỉ lấy đúng người đó */
    private function teamSales($id = 0)
    {
        $ids = $this->teamIds();
        if ($id) $ids = array_intersect($ids, [$id]);
        if (!$ids) return [];
        $in = implode(',', $ids);
        $saleIn = self::ROLE_SALE . ',' . self::ROLE_LEADER;
        $protectedIn = implode(',', self::PROTECTED_ROLES);
        return DB::select("SELECT u.id, u.hrm_id, u.name, u.phone, u.email, u.role_name, u.branch_name, u.status, u.created_at,
                m.name AS manager_name,
                (SELECT COUNT(*) FROM crm_parents AS p WHERE p.owner_id = u.id) AS total_parents,
                NOT EXISTS (SELECT 1 FROM role_has_user AS rp WHERE rp.user_id = u.id AND rp.role_id IN ($protectedIn)) AS can_change
            FROM users AS u LEFT JOIN users AS m ON m.id = u.manager_id
            WHERE u.id IN ($in)
                AND EXISTS (SELECT 1 FROM role_has_user AS ru WHERE ru.user_id = u.id AND ru.role_id IN ($saleIn))
            ORDER BY u.status DESC, u.hrm_id");
    }

    /** Trung tâm trưởng nhóm được gán → phạm vi gán cho Sale mới */
    private function myBranches()
    {
        return DB::select("SELECT b.id, b.name FROM branch_has_user AS bu JOIN branches AS b ON b.id = bu.branch_id
            WHERE bu.user_id = ? AND b.status = 1 ORDER BY b.id", [(int)Auth::user()->id]);
    }

    /** Mã kế tiếp dạng Sxxx (tính cả tài khoản đã xoá để không cấp lại mã cũ) */
    private function nextCode()
    {
        $row = u::first("SELECT MAX(CAST(SUBSTRING(hrm_id, 2) AS UNSIGNED)) AS max_no FROM users WHERE hrm_id REGEXP '^S[0-9]{3,}$'");
        return 'S' . str_pad((int)data_get($row, 'max_no') + 1, 3, '0', STR_PAD_LEFT);
    }

    public function list()
    {
        if (!$this->allowed()) return $this->denied();
        return response()->json((object)['status' => 1, 'message' => '', 'data' => [
            'list' => $this->teamSales(),
            'branches' => $this->myBranches(),
            'next_code' => $this->nextCode(),
        ]]);
    }

    public function add(Request $request)
    {
        if (!$this->allowed()) return $this->denied();
        $name = trim((string)$request->name);
        $phone = trim((string)$request->phone);
        $email = trim((string)$request->email);
        $password = (string)$request->password;
        if ($name === '' || mb_strlen($name) > 255) return $this->fail('Vui lòng nhập họ tên (tối đa 255 ký tự)');
        if ($phone !== '' && !preg_match('/^0[0-9]{9}$/', $phone)) return $this->fail('Số điện thoại không đúng định dạng');
        if ($email !== '' && (mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL))) return $this->fail('Email không đúng định dạng');
        if (mb_strlen($password) < 8) return $this->fail('Mật khẩu tối thiểu 8 ký tự');

        $picked = array_map('intval', (array)$request->branch_ids);
        $branches = array_values(array_filter($this->myBranches(), function ($b) use ($picked) {
            return in_array((int)$b->id, $picked, true);
        }));
        if (!$branches) return $this->fail('Vui lòng chọn ít nhất 1 trung tâm');

        $role = u::first("SELECT description FROM roles WHERE id = " . self::ROLE_SALE);
        $me = Auth::user();

        // hrm_id không có unique index → khoá để 2 người tạo cùng lúc không trùng mã
        if ((int)DB::selectOne("SELECT GET_LOCK(?, 5) AS ok", [self::CODE_LOCK])->ok !== 1) {
            return $this->fail('Hệ thống đang bận, vui lòng thử lại');
        }
        try {
            $code = DB::transaction(function () use ($name, $phone, $email, $password, $branches, $role, $me) {
                $code = $this->nextCode();
                $user_id = (int)u::insertSimpleRow([
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email,
                    'hrm_id' => $code,
                    'password' => Hash::make($password),
                    'menuroles' => 'user',
                    'status' => 1,
                    'manager_hrm_id' => $me->hrm_id,
                    'manager_id' => $me->id,
                    'role_name' => data_get($role, 'description'),
                    'branch_id' => $branches[0]->id,
                    'branch_name' => implode(', ', array_column($branches, 'name')),
                    'created_at' => date('Y-m-d H:i:s'),
                    'creator_id' => $me->id,
                ], 'users');
                if (!$user_id) throw new \RuntimeException('Không tạo được tài khoản Sale');
                u::insertSimpleRow(['role_id' => self::ROLE_SALE, 'user_id' => $user_id], 'role_has_user');
                foreach ($branches as $b) {
                    u::insertSimpleRow(['branch_id' => $b->id, 'user_id' => $user_id], 'branch_has_user');
                }
                return $code;
            });
        } finally {
            DB::selectOne("SELECT RELEASE_LOCK(?) AS ok", [self::CODE_LOCK]);
        }

        return response()->json((object)['status' => 1, 'message' => "Đã tạo tài khoản $code - $name", 'data' => ['hrm_id' => $code]]);
    }

    public function updateStatus(Request $request)
    {
        if (!$this->allowed()) return $this->denied();
        $id = (int)$request->user_id;
        if (!in_array((string)$request->status, ['0', '1'], true)) return $this->fail('Trạng thái không hợp lệ');
        $status = (int)$request->status;
        $rows = $id > 0 ? $this->teamSales($id) : [];
        if (!$rows) return $this->fail('Nhân viên không thuộc team của bạn');
        $sale = $rows[0];
        if (!(int)$sale->can_change) return $this->fail('Tài khoản kiêm vai trò quản lý, vui lòng liên hệ quản trị hệ thống');

        u::updateSimpleRow([
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
            'updator_id' => Auth::user()->id,
        ], ['id' => $id], 'users');

        if (!$status) $this->revokeToken($id);

        return response()->json((object)[
            'status' => 1,
            'message' => ($status ? 'Đã kích hoạt tài khoản ' : 'Đã khoá tài khoản ') . $sale->hrm_id . ' - ' . $sale->name,
            'data' => null,
        ]);
    }

    /** Khoá tài khoản → huỷ phiên đăng nhập gần nhất (token hết hạn/không hợp lệ thì bỏ qua) */
    private function revokeToken($userId)
    {
        $row = DB::selectOne("SELECT api_token FROM users WHERE id = ?", [$userId]);
        if (!$row || !$row->api_token) return;
        try {
            JWTAuth::manager()->invalidate(new \Tymon\JWTAuth\Token($row->api_token));
        } catch (\Throwable $e) {
        }
    }
}
