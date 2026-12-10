<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Bảng "Sales Live" trình chiếu TV – không cần đăng nhập, bảo vệ bằng key (SALES_LIVE_KEY).
 *
 * Định nghĩa dữ liệu:
 *  - Xếp hạng  = THỰC THU trong kỳ: SUM(payments.amount) theo charge_date (gồm cả tiền thu của thỏa thuận cũ).
 *  - Đơn       = agreements tạo trong kỳ (status > 0, loại đơn giảm >= 30% như Report 23) – chỉ hiển thị, không tính rank.
 *  - Team      = học viên nguồn Page (source_id = 6) → "Team Page" (1 team độc lập, team_id = 0);
 *                còn lại theo ec_leader_id. Đơn không có leader → loại khỏi bảng.
 *  - Tài khoản vận hành (SALES_LIVE_EXCLUDE_IDS) bị loại cả vai trò sale lẫn team.
 *  - Bảng tin = phiếu thu tạm (tmp_payments) mới nhất theo lúc sale đẩy lên (không chờ kế toán duyệt).
 */
class SalesLiveController extends Controller
{
    private const PAGE_TEAM_ID = 0;
    private const PAGE_SOURCE_ID = 6;
    private const ROLE_EC = 68;
    private const PERIODS = ['day', 'week', 'month'];
    private const MAX_SALES = 200;
    private const FEED_SIZE = 12;

    public function show(Request $request, $key)
    {
        $secret = (string) config('services.sales_live.key');
        if ($secret === '' || !hash_equals($secret, (string) $key)) {
            return response()->json((object) ['status' => 0, 'message' => 'Link không hợp lệ'], 404);
        }

        return $this->boardResponse($request);
    }

    /**
     * Bản nhúng trong Dashboard (cần đăng nhập, mọi role đều xem được) – dùng chung dữ liệu/cache với bản TV.
     */
    public function dashboard(Request $request)
    {
        return $this->boardResponse($request);
    }

    private function boardResponse(Request $request)
    {
        $period = in_array($request->period, self::PERIODS, true) ? $request->period : 'month';

        // Cache ngắn để nhiều TV/người dùng cùng mở không dồn query vào DB
        $data = Cache::remember("sales_live:$period", 15, function () use ($period) {
            return $this->buildBoard($period);
        });

        return response()->json((object) ['status' => 1, 'message' => 'OK', 'data' => $data]);
    }

    private function buildBoard(string $period): array
    {
        [$from, $label] = $this->periodStart($period);
        $sales = $this->saleStats($from->toDateString(), Carbon::today()->toDateString());
        $teams = $this->aggregateTeams($sales);
        $people = $this->rankSales($sales);

        return [
            'period' => $period,
            'period_label' => $label,
            'from' => $from->toDateString(),
            'updated_at' => Carbon::now()->toDateTimeString(),
            'summary' => $this->summary($teams, count($people)),
            'teams' => $teams,
            'sales' => array_slice($people, 0, self::MAX_SALES),
            'feed' => $this->latestOrders(),
        ];
    }

    private function periodStart(string $period): array
    {
        if ($period === 'day') {
            return [Carbon::today(), 'Hôm nay'];
        }
        if ($period === 'week') {
            return [Carbon::now()->startOfWeek(), 'Tuần này'];
        }
        return [Carbon::now()->startOfMonth(), 'Tháng ' . Carbon::now()->format('m/Y')];
    }

    // Danh sách ID tài khoản bị loại (đã ép kiểu int, an toàn để nối SQL)
    private function excludedIds(): string
    {
        $ids = array_filter(array_map('intval', explode(',', (string) config('services.sales_live.exclude_user_ids'))));
        return $ids ? implode(',', $ids) : '-1';
    }

    // Biểu thức xác định team của 1 thỏa thuận (NULL = không có leader → loại)
    private function teamExpr(): string
    {
        return "CASE WHEN s.source_id = " . self::PAGE_SOURCE_ID . " THEN " . self::PAGE_TEAM_ID . "
                     WHEN a.ec_leader_id > 0 THEN a.ec_leader_id
                     ELSE NULL END";
    }

    // Điều kiện chung: có sale, sale và team không thuộc danh sách loại trừ
    private function validSaleCond(): string
    {
        $ex = $this->excludedIds();
        return "a.ec_id > 0 AND a.ec_id NOT IN ($ex)
                AND (" . $this->teamExpr() . ") IS NOT NULL
                AND (" . $this->teamExpr() . ") NOT IN ($ex)";
    }

    private function realOrderCond(): string
    {
        return "a.status > 0 AND NOT (a.must_charge > 0 AND COALESCE(a.discount_amount, 0) >= 0.3 * a.must_charge)";
    }

    /**
     * Số liệu theo từng cặp (team, sale): thực thu + đơn phát sinh, kèm phần "hôm nay".
     */
    private function saleStats(string $from, string $today): array
    {
        $rows = [];
        foreach ($this->cashRows($from, $today) as $r) {
            $this->mergeSaleRow($rows, $r, ['collected', 'today_collected']);
        }
        foreach ($this->orderRows($from, $today) as $r) {
            $this->mergeSaleRow($rows, $r, ['orders', 'new_orders', 'today_orders']);
        }
        $this->attachNames($rows);

        return array_values($rows);
    }

    private function cashRows(string $from, string $today): array
    {
        return DB::select("
            SELECT " . $this->teamExpr() . " AS team_id, a.ec_id,
                   SUM(p.amount) AS collected,
                   SUM(IF(p.charge_date >= ?, p.amount, 0)) AS today_collected
            FROM payments p
            JOIN agreements a ON a.id = p.agreement_id AND a.status > 0
            JOIN students s ON s.id = a.student_id
            WHERE p.charge_date BETWEEN ? AND ? AND " . $this->validSaleCond() . "
            GROUP BY team_id, a.ec_id", [$today, $from, $today]);
    }

    private function orderRows(string $from, string $today): array
    {
        return DB::select("
            SELECT " . $this->teamExpr() . " AS team_id, a.ec_id,
                   COUNT(*) AS orders,
                   SUM(a.count_recharge = 0) AS new_orders,
                   SUM(a.created_at >= ?) AS today_orders
            FROM agreements a
            JOIN students s ON s.id = a.student_id
            WHERE a.created_at BETWEEN ? AND ?
              AND " . $this->realOrderCond() . " AND " . $this->validSaleCond() . "
            GROUP BY team_id, a.ec_id", [$today . ' 00:00:00', $from . ' 00:00:00', $today . ' 23:59:59']);
    }

    private function mergeSaleRow(array &$rows, $r, array $fields): void
    {
        $key = $r->team_id . '_' . $r->ec_id;
        if (!isset($rows[$key])) {
            $rows[$key] = [
                'team_id' => (int) $r->team_id, 'ec_id' => (int) $r->ec_id,
                'collected' => 0.0, 'today_collected' => 0.0,
                'orders' => 0, 'new_orders' => 0, 'today_orders' => 0,
            ];
        }
        foreach ($fields as $f) {
            $rows[$key][$f] += in_array($f, ['collected', 'today_collected'], true) ? (float) $r->$f : (int) $r->$f;
        }
    }

    // Lấy tên/ảnh của danh sách user id
    private function usersByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_unique(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $users = [];
        foreach (DB::select("SELECT id, name, avatar_url FROM users WHERE id IN (" . implode(',', $ids) . ")") as $u) {
            $users[$u->id] = $u;
        }
        return $users;
    }

    private function teamName(int $teamId, array $users): string
    {
        if ($teamId === self::PAGE_TEAM_ID) {
            return 'Team Page';
        }
        return $users[$teamId]->name ?? ('Team #' . $teamId);
    }

    // Gắn tên/ảnh sale và tên team (leader)
    private function attachNames(array &$rows): void
    {
        $users = $this->usersByIds(array_merge(array_column($rows, 'ec_id'), array_column($rows, 'team_id')));
        foreach ($rows as &$r) {
            $r['name'] = $users[$r['ec_id']]->name ?? ('Sale #' . $r['ec_id']);
            $r['avatar_url'] = ($users[$r['ec_id']]->avatar_url ?? null) ?: null;
            $r['team_name'] = $this->teamName($r['team_id'], $users);
        }
    }

    // Cộng dồn theo team, xếp hạng theo thực thu
    private function aggregateTeams(array $sales): array
    {
        $sum = ['collected', 'today_collected', 'orders', 'new_orders', 'today_orders'];
        $teams = [];
        foreach ($sales as $s) {
            $t = &$teams[$s['team_id']];
            if (!$t) {
                $t = ['team_id' => $s['team_id'], 'team_name' => $s['team_name'], 'members' => 0] + array_fill_keys($sum, 0);
            }
            foreach ($sum as $f) {
                $t[$f] += $s[$f];
            }
            $t['members']++;
            unset($t);
        }
        usort($teams, function ($a, $b) {
            return $b['collected'] <=> $a['collected'] ?: $b['orders'] <=> $a['orders'];
        });

        return $teams;
    }

    // Xếp hạng cá nhân toàn công ty: gộp theo người (1 sale có thể vừa có đơn Page vừa có đơn team)
    private function rankSales(array $sales): array
    {
        $people = [];
        foreach ($sales as $s) {
            $p = &$people[$s['ec_id']];
            if (!$p) {
                $p = $s + ['main_collected' => -1];
            } else {
                foreach (['collected', 'today_collected', 'orders', 'new_orders', 'today_orders'] as $f) {
                    $p[$f] += $s[$f];
                }
            }
            // Team hiển thị = team mà người đó thu nhiều nhất
            if ($s['collected'] > $p['main_collected']) {
                $p['team_name'] = $s['team_name'];
                $p['main_collected'] = $s['collected'];
            }
            unset($p);
        }
        usort($people, function ($a, $b) {
            return $b['collected'] <=> $a['collected'] ?: $b['orders'] <=> $a['orders'];
        });

        return array_map(function ($p) {
            unset($p['main_collected'], $p['team_id']);
            return $p;
        }, $people);
    }

    /**
     * Bảng tin "doanh số mới": phiếu thu tạm (tmp_payments) sale vừa đẩy lên, theo thời điểm nhập (created_at),
     * không chờ kế toán duyệt. Bỏ phiếu bị từ chối (status 2); chỉ lấy thu phí thỏa thuận (type 1).
     */
    private function latestOrders(): array
    {
        $rows = DB::select("
            SELECT tp.id, tp.created_at, tp.charge_amount AS amount, a.ec_id, " . $this->teamExpr() . " AS team_id
            FROM tmp_payments tp
            JOIN agreements a ON a.id = tp.agreement_id AND a.status > 0
            JOIN students s ON s.id = a.student_id
            WHERE tp.type = 1 AND tp.status IN (0, 1) AND tp.charge_amount > 0
              AND " . $this->validSaleCond() . "
            ORDER BY tp.created_at DESC, tp.id DESC
            LIMIT " . self::FEED_SIZE);

        $users = $this->usersByIds(array_merge(array_column($rows, 'ec_id'), array_column($rows, 'team_id')));

        return array_map(function ($r) use ($users) {
            return [
                'id' => (int) $r->id,
                'created_at' => $r->created_at,
                'name' => $users[$r->ec_id]->name ?? ('Sale #' . $r->ec_id),
                'team_name' => $this->teamName((int) $r->team_id, $users),
                'amount' => (float) $r->amount,
            ];
        }, $rows);
    }

    private function summary(array $teams, int $activeSales): array
    {
        $total = ['collected' => 0, 'today_collected' => 0, 'orders' => 0, 'today_orders' => 0, 'active_sales' => $activeSales];
        foreach ($teams as $t) {
            foreach (['collected', 'today_collected', 'orders', 'today_orders'] as $f) {
                $total[$f] += $t[$f];
            }
        }
        $total['teams'] = count($teams);
        $total['total_sales'] = (int) DB::selectOne("
            SELECT COUNT(DISTINCT u.id) AS c FROM users u
            JOIN role_has_user r ON r.user_id = u.id AND r.role_id = ?
            WHERE u.status > 0 AND u.id NOT IN (" . $this->excludedIds() . ")", [self::ROLE_EC])->c;

        return $total;
    }
}
