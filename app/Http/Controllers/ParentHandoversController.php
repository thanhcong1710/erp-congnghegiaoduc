<?php

namespace App\Http\Controllers;

use App\Models\LogParents;
use App\Services\ActiveRole;
use App\Services\ContractScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * QL bàn giao data (CRM): người tạo data (Marketing / Trưởng nhóm Sale / GĐTT / Admin – theo vai trò đang chọn)
 * thống kê data MÌNH TẠO đã bàn giao cho Sale nào, bao nhiêu; data mới chưa bàn giao (người phụ trách = mình
 * hoặc trống) được gợi ý chia cho Sale sao cho số data nhận trong ngày đều nhau (thuật toán ở FE, BE kiểm tra lại khi lưu).
 */
class ParentHandoversController extends Controller
{
    const ALLOWED_ROLES = [999999, 686868, 69, 70];
    const SALE_ROLES = [68, 69];

    private function denied()
    {
        return response()->json((object)['status' => 0, 'message' => 'Chức năng chỉ dành cho Marketing, Trưởng nhóm Sale, Giám đốc trung tâm', 'data' => null]);
    }

    private function roles()
    {
        return ActiveRole::roleIds(Auth::user()->id);
    }

    private function allowed()
    {
        return (bool)array_intersect($this->roles(), self::ALLOWED_ROLES);
    }

    /** Sale được nhận data: Sale/Trưởng nhóm Sale đang hoạt động cùng cơ sở; Trưởng nhóm Sale (không kiêm GĐTT/MKT) → chỉ team mình */
    private function salePool()
    {
        $me = (int)Auth::user()->id;
        $roles = $this->roles();
        $saleIn = implode(',', self::SALE_ROLES);
        $cond = "u.status = 1 AND u.deleted_at IS NULL AND u.id <> $me
            AND EXISTS (SELECT 1 FROM role_has_user AS ru WHERE ru.user_id = u.id AND ru.role_id IN ($saleIn))";
        if (!in_array(999999, $roles, true)) {
            $branchIds = implode(',', array_filter(array_map('intval', explode(',', (string)Auth::user()->getBranchesHasUser())))) ?: '0';
            $cond .= " AND EXISTS (SELECT 1 FROM branch_has_user AS bu WHERE bu.user_id = u.id AND bu.branch_id IN ($branchIds))";
        }
        if (in_array(69, $roles, true) && !array_intersect($roles, [999999, 686868, 70])) {
            $team = implode(',', array_filter(array_map('intval', explode(',', (string)Auth::user()->getStaffHasUser())))) ?: '0';
            $cond .= " AND u.id IN ($team)";
        }
        $rows = DB::select("SELECT u.id, u.name, u.hrm_id,
                (SELECT GROUP_CONCAT(bu.branch_id) FROM branch_has_user AS bu WHERE bu.user_id = u.id) AS branch_ids,
                EXISTS (SELECT 1 FROM role_has_user AS ru WHERE ru.user_id = u.id AND ru.role_id = 69) AS is_leader
            FROM users AS u WHERE $cond ORDER BY u.name");
        return array_map(function ($r) {
            return [
                'id' => (int)$r->id,
                'name' => $r->name,
                'hrm_id' => $r->hrm_id,
                'is_leader' => (int)$r->is_leader,
                'branch_ids' => array_values(array_filter(array_map('intval', explode(',', (string)$r->branch_ids)))),
            ];
        }, $rows);
    }

    private function dateRange(Request $request)
    {
        $from = date('Y-m-d', strtotime($request->from_date ?: date('Y-m-01')));
        $to = date('Y-m-d', strtotime($request->to_date ?: date('Y-m-d')));
        if ($from > $to) list($from, $to) = [$to, $from];
        return [$from, $to];
    }

    /** Thống kê + danh sách chưa bàn giao */
    public function data(Request $request)
    {
        if (!$this->allowed()) return $this->denied();
        $me = (int)Auth::user()->id;
        list($from, $to) = $this->dateRange($request);
        $range = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $sales = $this->salePool();
        $saleIds = array_column($sales, 'id');
        $saleIn = $saleIds ? implode(',', $saleIds) : '0';

        // Data mình tạo trong khoảng, theo người phụ trách hiện tại
        $byOwner = DB::select("SELECT p.owner_id, COUNT(*) AS total,
                SUM(" . ContractScope::bought('p') . ") AS bought
            FROM crm_parents AS p
            WHERE p.creator_id = ? AND p.created_at BETWEEN ? AND ?
            GROUP BY p.owner_id", [$me, $range[0], $range[1]]);

        // Data mỗi Sale đã nhận HÔM NAY (mọi nguồn): log đổi người phụ trách + KH người khác tạo hôm nay giao thẳng cho Sale
        $today = [];
        if ($saleIds) {
            $rows = DB::select("SELECT x.owner_id, COUNT(DISTINCT x.parent_id) AS total FROM (
                    SELECT u.id AS owner_id, l.parent_id
                    FROM crm_parent_logs AS l JOIN users AS u ON u.id IN ($saleIn)
                        AND l.content LIKE CONCAT('%người phụ trách%thành `', u.name, ' (', u.hrm_id, ')`%')
                    WHERE l.created_at >= CURDATE() AND l.status = 1
                    UNION
                    SELECT p.owner_id, p.id FROM crm_parents AS p
                    WHERE p.created_at >= CURDATE() AND p.owner_id IN ($saleIn) AND p.creator_id <> p.owner_id
                ) AS x GROUP BY x.owner_id");
            foreach ($rows as $r) $today[(int)$r->owner_id] = (int)$r->total;
        }

        $ownerMap = [];
        $summary = ['created' => 0, 'assigned' => 0, 'pending' => 0, 'bought' => 0];
        foreach ($byOwner as $r) {
            $oid = (int)$r->owner_id;
            $summary['created'] += (int)$r->total;
            $summary['bought'] += (int)$r->bought;
            if (!$oid || $oid === $me) {
                $summary['pending'] += (int)$r->total;
                continue;
            }
            $summary['assigned'] += (int)$r->total;
            $ownerMap[$oid] = ['total' => (int)$r->total, 'bought' => (int)$r->bought];
        }

        // Người đang phụ trách data mình tạo nhưng không còn trong danh sách Sale (nghỉ việc / khác cơ sở) → vẫn hiện thống kê
        $others = array_diff(array_keys($ownerMap), $saleIds);
        $otherUsers = $others ? DB::select("SELECT id, name, hrm_id FROM users WHERE id IN (" . implode(',', $others) . ")") : [];

        $stats = [];
        foreach ($sales as $s) {
            $stats[] = $s + [
                'in_pool' => 1,
                'range_total' => $ownerMap[$s['id']]['total'] ?? 0,
                'range_bought' => $ownerMap[$s['id']]['bought'] ?? 0,
                'today_total' => $today[$s['id']] ?? 0,
            ];
        }
        foreach ($otherUsers as $u) {
            $stats[] = ['id' => (int)$u->id, 'name' => $u->name, 'hrm_id' => $u->hrm_id, 'is_leader' => 0, 'branch_ids' => [],
                'in_pool' => 0, 'range_total' => $ownerMap[(int)$u->id]['total'], 'range_bought' => $ownerMap[(int)$u->id]['bought'], 'today_total' => 0];
        }

        // Data mình tạo chưa bàn giao (người phụ trách = mình hoặc trống) – không giới hạn khoảng thời gian để không sót data cũ
        $pending = DB::select("SELECT p.id, p.name, p.mobile_1, p.branch_id, p.created_at, p.status, p.note,
                (SELECT name FROM sources WHERE id = p.source_id) AS source_name,
                (SELECT name FROM source_detail WHERE id = p.source_detail_id) AS source_detail_name,
                (SELECT name FROM branches WHERE id = p.branch_id) AS branch_name,
                (SELECT GROUP_CONCAT(s.name SEPARATOR ', ') FROM crm_students AS s WHERE s.parent_id = p.id) AS student_names
            FROM crm_parents AS p
            WHERE p.creator_id = ? AND (p.owner_id IS NULL OR p.owner_id = ?)
              AND NOT EXISTS (SELECT 1 FROM crm_students AS cs JOIN contracts AS ct ON ct.student_id = cs.lms_id WHERE cs.parent_id = p.id AND ct.type > 0)
            ORDER BY p.created_at ASC LIMIT 500", [$me, $me]);

        return response()->json((object)['status' => 1, 'message' => '', 'data' => [
            'from_date' => $from,
            'to_date' => $to,
            'summary' => $summary,
            'stats' => $stats,
            'pending' => $pending,
        ]]);
    }

    /** Bàn giao: items = [{parent_id, owner_id}] */
    public function assign(Request $request)
    {
        if (!$this->allowed()) return $this->denied();
        $me = (int)Auth::user()->id;
        $saleIds = array_column($this->salePool(), 'id');
        $items = (array)$request->items;
        if (!$items) return response()->json((object)['status' => 0, 'message' => 'Chưa chọn data cần bàn giao', 'data' => null]);

        $done = 0;
        $skipped = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($items as $it) {
            $pid = (int)data_get($it, 'parent_id');
            $oid = (int)data_get($it, 'owner_id');
            if (!$pid || !in_array($oid, $saleIds, true)) { $skipped++; continue; }
            $p = DB::selectOne("SELECT id, owner_id FROM crm_parents WHERE id = ? AND creator_id = ? AND (owner_id IS NULL OR owner_id = ?)", [$pid, $me, $me]);
            if (!$p) { $skipped++; continue; }
            DB::update("UPDATE crm_parents SET owner_id = ?, last_assign_date = ?, is_lock = 1, updated_at = ?, updator_id = ? WHERE id = ?",
                [$oid, $now, $now, $me, $pid]);
            LogParents::logAssign($pid, $p->owner_id, $oid, $me);
            $done++;
        }
        $msg = "Đã bàn giao $done data" . ($skipped ? ", bỏ qua $skipped data (đã được bàn giao hoặc Sale không hợp lệ)" : '');
        return response()->json((object)['status' => $done ? 1 : 0, 'message' => $msg, 'data' => ['done' => $done, 'skipped' => $skipped]]);
    }
}
