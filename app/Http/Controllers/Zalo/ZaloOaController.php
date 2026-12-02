<?php

namespace App\Http\Controllers\Zalo;

use App\Http\Controllers\Controller;
use App\Services\Zalo\ZaloService as Z;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Zalo OA – cấu hình, liên kết OA, hộp thư, liên kết phụ huynh, phân quyền & bàn giao nhân viên.
 * Quyền: quản trị OA (admin ERP hoặc zalo_members.oa_role = 2) · nhân viên OA (oa_role = 1, chỉ thấy hội thoại mình phụ trách).
 */
class ZaloOaController extends Controller
{
    private function ok($data = null, $message = '')
    {
        return response()->json((object)['status' => 1, 'message' => $message, 'data' => $data]);
    }

    private function fail($message, $data = null)
    {
        return response()->json((object)['status' => 0, 'message' => $message, 'data' => $data]);
    }

    private function uid()
    {
        return (int)Auth::user()->id;
    }

    /** null = được phép; ngược lại response lỗi */
    private function guard($minRole = Z::OA_STAFF)
    {
        if (!Z::configured()) return $this->fail('Chưa cấu hình Zalo OA (khai báo ZALO_APP_ID, ZALO_APP_SECRET trong .env)');
        if (!Z::tablesReady()) return $this->fail('Chưa khởi tạo bảng dữ liệu Zalo (cần chạy migration zalo)');
        if (Z::memberRole($this->uid()) < $minRole) {
            return $this->fail($minRole >= Z::OA_ADMIN ? 'Chỉ quản trị OA được thực hiện thao tác này' : 'Bạn chưa được phân quyền sử dụng Zalo OA');
        }
        return null;
    }

    /** Follower mà user hiện tại được thao tác (quản trị: tất cả, nhân viên: mình phụ trách) */
    private function followerFor($id)
    {
        $f = DB::selectOne("SELECT * FROM zalo_followers WHERE id = ?", [(int)$id]);
        if (!$f) return null;
        if (Z::memberRole($this->uid()) >= Z::OA_ADMIN || (int)$f->owner_user_id === $this->uid()) return $f;
        return null;
    }

    /* ======================= Trạng thái (mọi user đăng nhập) ======================= */
    public function status()
    {
        $enabled = Z::enabled();
        $role = $enabled ? Z::memberRole($this->uid()) : 0;
        return $this->ok([
            'configured' => Z::configured(),
            'enabled' => $enabled,
            'connected' => $enabled && Z::connected(),
            'oa' => $enabled ? Z::oaInfo() : null,
            'role' => $role,
            'can_send' => $enabled && Z::connected() && $role > 0,
            'zns_lesson_report' => $enabled && (bool)Z::setting('zns_lesson_report_template_id'),
        ]);
    }

    /* ======================= Cấu hình (quản trị OA) ======================= */
    public function settings()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $by = Z::setting('connected_by');
        $appId = (string)config('zalo.app_id');
        return $this->ok([
            'env' => [
                'app_id' => strlen($appId) > 6 ? substr($appId, 0, 4) . '…' . substr($appId, -3) : $appId,
                'app_secret' => (bool)config('zalo.app_secret'),
                'oa_secret_key' => (bool)config('zalo.oa_secret_key'),
                'site_verification' => (bool)config('zalo.site_verification'),
            ],
            'connected' => Z::connected(),
            'oa' => Z::oaInfo(),
            'connected_at' => Z::setting('connected_at'),
            'connected_by' => $by ? DB::selectOne("SELECT name FROM users WHERE id = ?", [(int)$by])->name ?? null : null,
            'access_expires_at' => Z::setting('access_expires_at'),
            'refresh_expires_at' => Z::setting('refresh_expires_at'),
            'token_refreshed_at' => Z::setting('token_refreshed_at'),
            'last_token_error' => Z::setting('last_token_error'),
            'callback_url' => Z::callbackUrl(),
            'webhook_url' => Z::webhookUrl(),
            'options' => [
                'auto_link_shared_phone' => Z::setting('auto_link_shared_phone', '1') === '1',
                'welcome_message' => Z::setting('welcome_message', Z::DEFAULT_WELCOME),
                'link_success_message' => Z::setting('link_success_message', Z::DEFAULT_LINK_SUCCESS),
                'lesson_report_message' => Z::setting('lesson_report_message', Z::DEFAULT_LESSON_MESSAGE),
                'zns_lesson_report_template_id' => Z::setting('zns_lesson_report_template_id', ''),
                'zns_lesson_report_params' => Z::setting('zns_lesson_report_params', ''),
            ],
            'stats' => DB::selectOne("SELECT COUNT(*) AS followers, SUM(is_follower = 1) AS following, SUM(parent_id IS NOT NULL) AS linked,
                SUM(owner_user_id IS NULL) AS unassigned FROM zalo_followers"),
        ]);
    }

    public function saveSettings(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $o = (array)$request->input('options', []);
        if (array_key_exists('auto_link_shared_phone', $o)) Z::saveSetting('auto_link_shared_phone', $o['auto_link_shared_phone'] ? '1' : '0', $this->uid());
        foreach (['welcome_message' => 1000, 'link_success_message' => 1000, 'lesson_report_message' => 1500] as $k => $max) {
            if (array_key_exists($k, $o)) Z::saveSetting($k, mb_substr((string)$o[$k], 0, $max), $this->uid());
        }
        if (array_key_exists('zns_lesson_report_template_id', $o)) {
            $tid = trim((string)$o['zns_lesson_report_template_id']);
            if ($tid !== '' && !preg_match('/^\d{1,20}$/', $tid)) return $this->fail('Template ID ZNS chỉ gồm chữ số');
            Z::saveSetting('zns_lesson_report_template_id', $tid, $this->uid());
        }
        if (array_key_exists('zns_lesson_report_params', $o)) {
            $json = trim((string)$o['zns_lesson_report_params']);
            if ($json !== '' && !is_array(json_decode($json, true))) return $this->fail('Tham số ZNS phải là JSON dạng {"ten_tham_so": "{placeholder}"}');
            Z::saveSetting('zns_lesson_report_params', $json, $this->uid());
        }
        return $this->ok(null, 'Đã lưu cấu hình Zalo OA');
    }

    public function oauthUrl()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        return $this->ok(['url' => Z::authorizeUrl($this->uid())]);
    }

    /** Public – Zalo chuyển hướng về sau khi admin OA cấp quyền */
    public function oauthCallback(Request $request)
    {
        if (!Z::enabled()) return $this->callbackHtml(false, 'Hệ thống chưa cấu hình Zalo OA.');
        $code = (string)$request->query('code', '');
        if ($code === '') return $this->callbackHtml(false, 'Zalo không trả về mã cấp quyền. Vui lòng thử lại.');
        $r = Z::exchangeCode($code, (string)$request->query('state', ''), $request->query('oa_id'));
        return $this->callbackHtml($r['ok'], $r['ok'] ? 'Đã liên kết Zalo OA "' . Z::setting('oa_name', '') . '" thành công.' : $r['message']);
    }

    private function callbackHtml($ok, $msg)
    {
        $color = $ok ? '#16a34a' : '#dc2626';
        $icon = $ok ? '✔' : '✖';
        $msg = e($msg);
        $html = "<!doctype html><html lang='vi'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Liên kết Zalo OA</title></head>
<body style='font-family:Inter,Arial,sans-serif;background:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0'>
<div style='background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:32px 36px;max-width:440px;text-align:center;box-shadow:0 10px 30px rgba(15,23,42,.08)'>
<div style='font-size:44px;color:$color'>$icon</div><h2 style='font-size:20px;color:#0f172a;margin:10px 0'>" . ($ok ? 'Liên kết thành công' : 'Liên kết thất bại') . "</h2>
<p style='font-size:15px;color:#475569;line-height:1.6'>$msg</p><p style='font-size:14px;color:#64748b'>Bạn có thể đóng cửa sổ này và quay lại màn hình Cấu hình Zalo OA.</p></div>
<script>try{window.opener&&window.opener.postMessage({type:'zalo-oauth',ok:" . ($ok ? 'true' : 'false') . "},'*')}catch(e){}</script></body></html>";
        return response($html)->header('Content-Type', 'text/html; charset=utf-8');
    }

    public function manualToken(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $token = trim((string)$request->input('refresh_token'));
        if (strlen($token) < 20) return $this->fail('Refresh token không hợp lệ');
        $r = Z::connectWithRefreshToken($token, $this->uid());
        return $r['ok'] ? $this->ok(null, 'Đã liên kết OA "' . Z::setting('oa_name', '') . '"') : $this->fail($r['message']);
    }

    public function refreshNow()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $r = Z::refreshToken(true);
        if ($r['ok']) Z::refreshOaProfile();
        return $r['ok'] ? $this->ok(null, 'Đã làm mới token') : $this->fail($r['message']);
    }

    public function disconnect()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        Z::disconnect($this->uid());
        return $this->ok(null, 'Đã ngắt liên kết OA. Hệ thống quay về gửi link thủ công.');
    }

    public function testZns(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $tid = Z::setting('zns_lesson_report_template_id');
        if (!$tid) return $this->fail('Chưa nhập Template ID ZNS');
        $phone = Z::normalizePhone($request->input('phone'));
        if (!$phone) return $this->fail('Số điện thoại không hợp lệ');
        $vars = [
            'student_name' => 'Nguyễn Văn A', 'parent_name' => 'Phụ huynh', 'class_name' => 'LỚP MẪU', 'week_no' => 1,
            'date_range' => date('d/m') . ' – ' . date('d/m/Y', strtotime('+6 days')), 'lesson_title' => 'Bài học mẫu',
            'report_url' => rtrim($request->getSchemeAndHttpHost(), '/') . '/pages/lesson-report/demo', 'report_token' => 'demo',
            'branch_name' => 'Trung tâm', 'oa_name' => Z::setting('oa_name', ''),
        ];
        $r = Z::sendZns($phone, $tid, Z::znsParams(Z::setting('zns_lesson_report_params'), $vars), ['sent_by' => $this->uid(), 'ref_type' => 'test']);
        return $r['ok'] ? $this->ok(null, 'Đã gửi ZNS thử tới ' . $phone) : $this->fail($r['message']);
    }

    /* ======================= Hộp thư / follower ======================= */
    public function followers(Request $request)
    {
        if ($err = $this->guard()) return $err;
        $uid = $this->uid();
        $isAdmin = Z::memberRole($uid) >= Z::OA_ADMIN;
        $tab = (string)$request->input('tab', 'mine');
        $where = ['1 = 1'];
        $bind = [];
        if (!$isAdmin || $tab === 'mine') {
            $where[] = 'f.owner_user_id = ?';
            $bind[] = $uid;
        } elseif ($tab === 'unassigned') {
            $where[] = 'f.owner_user_id IS NULL';
        } elseif ($tab === 'unlinked') {
            $where[] = 'f.parent_id IS NULL';
        }
        $ownerFilter = (int)$request->input('owner_id');
        if ($isAdmin && $ownerFilter) {
            $where[] = 'f.owner_user_id = ?';
            $bind[] = $ownerFilter;
        }
        $kw = trim((string)$request->input('keyword'));
        if ($kw !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $kw) . '%';
            $where[] = '(f.display_name LIKE ? OR f.phone LIKE ? OR p.name LIKE ? OR p.mobile_1 LIKE ?)';
            array_push($bind, $like, $like, $like, $like);
        }
        $limit = 30;
        $page = max(1, (int)$request->input('page', 1));
        $offset = ($page - 1) * $limit;
        $w = implode(' AND ', $where);
        $total = DB::selectOne("SELECT COUNT(*) AS n FROM zalo_followers AS f LEFT JOIN crm_parents AS p ON p.id = f.parent_id WHERE $w", $bind)->n;
        $rows = DB::select("SELECT f.id, f.zalo_user_id, f.display_name, f.avatar, f.phone, f.is_follower, f.parent_id, f.link_method, f.linked_at,
                f.suggest_phone, f.owner_user_id, f.unread, f.last_message, f.last_message_at, f.last_user_message_at,
                p.name AS parent_name, p.mobile_1 AS parent_phone, u.name AS owner_name
            FROM zalo_followers AS f
            LEFT JOIN crm_parents AS p ON p.id = f.parent_id
            LEFT JOIN users AS u ON u.id = f.owner_user_id
            WHERE $w ORDER BY f.last_message_at IS NULL, f.last_message_at DESC, f.id DESC LIMIT $limit OFFSET $offset", $bind);
        $counts = DB::selectOne("SELECT SUM(owner_user_id = ?) AS mine, SUM(owner_user_id IS NULL) AS unassigned, SUM(parent_id IS NULL) AS unlinked,
                COUNT(*) AS total, SUM(CASE WHEN owner_user_id = ? THEN unread ELSE 0 END) AS mine_unread FROM zalo_followers", [$uid, $uid]);
        return $this->ok(['rows' => $rows, 'total' => (int)$total, 'page' => $page, 'limit' => $limit, 'is_admin' => $isAdmin, 'counts' => $counts]);
    }

    public function messages(Request $request, $id)
    {
        if ($err = $this->guard()) return $err;
        $f = $this->followerFor($id);
        if (!$f) return $this->fail('Không tìm thấy hội thoại hoặc bạn không phụ trách hội thoại này');
        $rows = DB::select("SELECT m.id, m.direction, m.channel, m.msg_type, m.content, m.status, m.error, m.created_at, m.ref_type, u.name AS sent_by_name
            FROM zalo_messages AS m LEFT JOIN users AS u ON u.id = m.sent_by
            WHERE m.follower_id = ? ORDER BY m.id DESC LIMIT 200", [$f->id]);
        if ((int)$f->unread > 0 && ((int)$f->owner_user_id === $this->uid() || !$f->owner_user_id)) {
            DB::update("UPDATE zalo_followers SET unread = 0 WHERE id = ?", [$f->id]);
        }
        $parent = $f->parent_id ? Z::parentSummary($f->parent_id) : null;
        $suggest = [];
        if (!$f->parent_id && ($f->suggest_phone || $f->phone)) {
            $ids = Z::parentIdsByPhone($f->suggest_phone ?: $f->phone);
            foreach (array_slice($ids, 0, 5) as $pid) $suggest[] = Z::parentSummary($pid);
        }
        // Khung tin tư vấn: PH tương tác trong 7 ngày gần nhất (theo chính sách Zalo)
        $window = $f->last_user_message_at && strtotime($f->last_user_message_at) > time() - 7 * 86400;
        return $this->ok([
            'follower' => $f, 'parent' => $parent, 'suggest' => array_values(array_filter($suggest)),
            'messages' => array_reverse($rows), 'in_window' => $window,
        ]);
    }

    public function reply(Request $request)
    {
        if ($err = $this->guard()) return $err;
        if (!Z::connected()) return $this->fail('Chưa liên kết OA');
        $f = $this->followerFor($request->input('follower_id'));
        if (!$f) return $this->fail('Không tìm thấy hội thoại hoặc bạn không phụ trách hội thoại này');
        $text = trim((string)$request->input('text'));
        if ($text === '') return $this->fail('Nội dung trống');
        $r = Z::sendText($f, $text, ['sent_by' => $this->uid()]);
        if (!$f->owner_user_id) DB::update("UPDATE zalo_followers SET owner_user_id = ? WHERE id = ? AND owner_user_id IS NULL", [$this->uid(), $f->id]);
        return $r['ok'] ? $this->ok(null, 'Đã gửi') : $this->fail($r['message']);
    }

    public function requestInfo(Request $request)
    {
        if ($err = $this->guard()) return $err;
        $f = $this->followerFor($request->input('follower_id'));
        if (!$f) return $this->fail('Không tìm thấy hội thoại hoặc bạn không phụ trách hội thoại này');
        $r = Z::sendRequestInfo($f, $this->uid());
        return $r['ok'] ? $this->ok(null, 'Đã gửi yêu cầu chia sẻ số điện thoại') : $this->fail($r['message']);
    }

    public function link(Request $request)
    {
        if ($err = $this->guard()) return $err;
        $f = $this->followerFor($request->input('follower_id'));
        if (!$f) return $this->fail('Không tìm thấy hội thoại hoặc bạn không phụ trách hội thoại này');
        $pid = (int)$request->input('parent_id');
        if (!$pid) return $this->fail('Vui lòng chọn phụ huynh');
        $r = Z::link($f, $pid, 'manual', $this->uid(), $this->uid(), (bool)$request->input('notify', true) && Z::connected());
        return $r['ok'] ? $this->ok(['parent' => $r['parent']], 'Đã liên kết với phụ huynh ' . $r['parent']->name) : $this->fail($r['message']);
    }

    public function unlink(Request $request)
    {
        if ($err = $this->guard()) return $err;
        $f = $this->followerFor($request->input('follower_id'));
        if (!$f) return $this->fail('Không tìm thấy hội thoại hoặc bạn không phụ trách hội thoại này');
        DB::table('zalo_followers')->where('id', $f->id)->update(['parent_id' => null, 'link_method' => null, 'linked_at' => null, 'linked_by' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        Z::logMessage(['follower_id' => $f->id, 'msg_type' => 'event', 'ref_type' => 'link', 'content' => '[Huỷ liên kết phụ huynh]', 'sent_by' => $this->uid()]);
        return $this->ok(null, 'Đã huỷ liên kết');
    }

    public function assign(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $ids = array_values(array_filter(array_map('intval', (array)$request->input('follower_ids', []))));
        if (!$ids) return $this->fail('Chưa chọn hội thoại');
        $to = (int)$request->input('user_id');
        if ($to && !Z::memberRole($to)) return $this->fail('Người nhận chưa được phân quyền Zalo OA');
        DB::table('zalo_followers')->whereIn('id', $ids)->update(['owner_user_id' => $to ?: null, 'updated_at' => date('Y-m-d H:i:s')]);
        return $this->ok(null, $to ? 'Đã giao ' . count($ids) . ' hội thoại' : 'Đã bỏ người phụ trách');
    }

    public function sync()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        if (!Z::connected()) return $this->fail('Chưa liên kết OA');
        $offset = 0;
        $new = 0;
        $seen = 0;
        $linked = 0;
        do {
            $r = Z::api('GET', '/v3.0/oa/user/getlist', null, ['data' => json_encode(['offset' => $offset, 'count' => 50, 'is_follower' => true])]);
            if (!$r['ok']) return $seen ? $this->ok(null, "Đã đồng bộ $seen người (dừng do lỗi: {$r['message']})") : $this->fail($r['message']);
            $users = $r['data']['users'] ?? [];
            foreach ($users as $usr) {
                $uidZ = (string)($usr['user_id'] ?? '');
                if ($uidZ === '') continue;
                $seen++;
                $exists = Z::follower($uidZ);
                $f = Z::upsertFollower($uidZ, ['is_follower' => 1], !$exists);
                if (!$exists) $new++;
                if ($f && !$f->parent_id && $f->phone && Z::setting('auto_link_shared_phone', '1') === '1') {
                    $pids = Z::parentIdsByPhone($f->phone);
                    if (count($pids) === 1) {
                        Z::link($f, $pids[0], 'shared_phone', $this->uid(), null, false);
                        $linked++;
                    }
                }
            }
            $offset += 50;
            $total = (int)($r['data']['total'] ?? 0);
        } while ($users && $offset < $total && $offset < 5000);
        return $this->ok(null, "Đã đồng bộ $seen người quan tâm ($new mới, tự liên kết $linked theo SĐT chia sẻ)");
    }

    /* ======================= Phụ huynh: mã liên kết / trạng thái ======================= */
    public function searchParents(Request $request)
    {
        if ($err = $this->guard()) return $err;
        $kw = trim((string)$request->input('keyword'));
        if (mb_strlen($kw) < 2) return $this->ok([]);
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $kw) . '%';
        $phone = Z::normalizePhone($kw);
        $rows = DB::select("SELECT p.id, p.name, p.mobile_1,
                (SELECT GROUP_CONCAT(COALESCE(s.name, cs.name) SEPARATOR ', ') FROM crm_students AS cs LEFT JOIN students AS s ON s.id = cs.lms_id WHERE cs.parent_id = p.id) AS students
            FROM crm_parents AS p
            WHERE p.name LIKE ? OR p.mobile_1 LIKE ? OR p.mobile_2 LIKE ? " . ($phone ? " OR p.mobile_1 = ? OR p.mobile_2 = ?" : "") . "
            ORDER BY p.id DESC LIMIT 20", $phone ? [$like, $like, $like, $phone, $phone] : [$like, $like, $like]);
        foreach ($rows as $r) $r->mobile_1 = Z::maskPhone($r->mobile_1);
        return $this->ok($rows);
    }

    /** Thẻ Zalo của phụ huynh (màn CRM / nhận xét tuần): follower đã liên kết + mã liên kết */
    public function parentCard(Request $request, $parentId)
    {
        if (!Z::enabled()) return $this->fail('disabled');
        $parentId = (int)$parentId;
        $parent = Z::parentSummary($parentId);
        if (!$parent) return $this->fail('Không tìm thấy phụ huynh');
        $followers = DB::select("SELECT f.id, f.display_name, f.avatar, f.is_follower, f.link_method, f.linked_at, u.name AS owner_name
            FROM zalo_followers AS f LEFT JOIN users AS u ON u.id = f.owner_user_id WHERE f.parent_id = ? ORDER BY f.id", [$parentId]);
        $code = DB::selectOne("SELECT code FROM zalo_link_codes WHERE parent_id = ?", [$parentId]);
        return $this->ok([
            'connected' => Z::connected(), 'oa' => Z::oaInfo(), 'followers' => $followers,
            'code' => $code ? $code->code : null, 'can_manage' => Z::memberRole($this->uid()) > 0,
        ]);
    }

    /** Mọi người dùng xem được hồ sơ PH / phiếu nhận xét đều tạo được mã (Sale, CSKH, GV) – người tạo là thành viên OA sẽ thành người phụ trách */
    public function parentCode(Request $request)
    {
        if (!Z::enabled()) return $this->fail('Chưa cấu hình Zalo OA');
        $pid = (int)$request->input('parent_id');
        if (!$pid && $request->input('student_id')) {
            $sp = Z::studentParent((int)$request->input('student_id'));
            $pid = $sp && $sp->parent_id ? $sp->parent_id : 0;
        }
        if (!$pid || !DB::selectOne("SELECT id FROM crm_parents WHERE id = ?", [$pid])) return $this->fail('Học sinh chưa gắn hồ sơ phụ huynh trên CRM');
        $code = Z::linkCode($pid, $this->uid(), (bool)$request->input('regenerate'));
        $oa = Z::oaInfo();
        $msg = "Kính gửi Quý phụ huynh,\nĐể nhận nhận xét học tập và thông báo của con qua Zalo, Quý phụ huynh vui lòng:\n"
            . "1️⃣ Mở link và bấm \"Quan tâm\" Zalo OA " . ($oa['name'] ?: 'của trung tâm') . ": " . ($oa['link'] ?: '') . "\n"
            . "2️⃣ Gửi tin nhắn: LK $code";
        return $this->ok(['parent_id' => $pid, 'code' => $code, 'oa' => $oa, 'message' => $msg]);
    }

    /* ======================= Phân quyền OA & bàn giao ======================= */
    public function members()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $rows = DB::select("SELECT m.user_id, m.oa_role, m.status, m.created_at, m.updated_at, u.name, u.email, u.hrm_id, u.status AS user_status,
                g.name AS granted_by_name,
                (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') FROM role_has_user AS ru JOIN roles AS r ON r.id = ru.role_id WHERE ru.user_id = m.user_id) AS roles,
                (SELECT COUNT(*) FROM zalo_followers AS f WHERE f.owner_user_id = m.user_id) AS followers,
                (SELECT COALESCE(SUM(f.unread), 0) FROM zalo_followers AS f WHERE f.owner_user_id = m.user_id) AS unread
            FROM zalo_members AS m JOIN users AS u ON u.id = m.user_id LEFT JOIN users AS g ON g.id = m.granted_by
            ORDER BY m.status DESC, m.oa_role DESC, u.name");
        // Người đang phụ trách hội thoại nhưng không còn quyền (bị thu hồi / tài khoản nghỉ) → cần bàn giao
        $orphans = DB::select("SELECT f.owner_user_id AS user_id, u.name, u.status AS user_status, COUNT(*) AS followers
            FROM zalo_followers AS f LEFT JOIN users AS u ON u.id = f.owner_user_id
            LEFT JOIN zalo_members AS m ON m.user_id = f.owner_user_id AND m.status = 1
            WHERE f.owner_user_id IS NOT NULL AND m.user_id IS NULL
              AND NOT EXISTS (SELECT 1 FROM role_has_user AS ru WHERE ru.user_id = f.owner_user_id AND ru.role_id = " . Z::ROLE_ERP_ADMIN . ")
            GROUP BY f.owner_user_id, u.name, u.status");
        return $this->ok(['rows' => $rows, 'orphans' => $orphans]);
    }

    public function searchUsers(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $kw = trim((string)$request->input('keyword'));
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $kw) . '%';
        $rows = DB::select("SELECT u.id, u.name, u.email, u.hrm_id,
                (SELECT GROUP_CONCAT(r.name SEPARATOR ', ') FROM role_has_user AS ru JOIN roles AS r ON r.id = ru.role_id WHERE ru.user_id = u.id) AS roles
            FROM users AS u WHERE u.status = 1 AND u.deleted_at IS NULL AND (u.name LIKE ? OR u.email LIKE ? OR u.hrm_id LIKE ?)
            ORDER BY u.name LIMIT 20", [$like, $like, $like]);
        return $this->ok($rows);
    }

    public function saveMember(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $userId = (int)$request->input('user_id');
        $role = (int)$request->input('oa_role') === Z::OA_ADMIN ? Z::OA_ADMIN : Z::OA_STAFF;
        $u = DB::selectOne("SELECT id, name, status FROM users WHERE id = ?", [$userId]);
        if (!$u) return $this->fail('Không tìm thấy người dùng');
        if ((int)$u->status !== 1) return $this->fail('Tài khoản đang ngừng hoạt động');
        $now = date('Y-m-d H:i:s');
        DB::insert("INSERT INTO zalo_members (user_id, oa_role, status, granted_by, created_at, updated_at) VALUES (?, ?, 1, ?, ?, ?)
            ON DUPLICATE KEY UPDATE oa_role = VALUES(oa_role), status = 1, granted_by = VALUES(granted_by), updated_at = VALUES(updated_at)",
            [$userId, $role, $this->uid(), $now, $now]);
        return $this->ok(null, 'Đã phân quyền ' . ($role === Z::OA_ADMIN ? 'quản trị OA' : 'nhân viên OA') . ' cho ' . $u->name . ' (người dùng cần đăng nhập lại để thấy menu)');
    }

    public function revokeMember(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $userId = (int)$request->input('user_id');
        if ($userId === $this->uid()) return $this->fail('Không thể tự thu hồi quyền của chính mình');
        DB::update("UPDATE zalo_members SET status = 0, updated_at = ? WHERE user_id = ?", [date('Y-m-d H:i:s'), $userId]);
        $left = DB::selectOne("SELECT COUNT(*) AS n FROM zalo_followers WHERE owner_user_id = ?", [$userId])->n;
        return $this->ok(['followers' => (int)$left], 'Đã thu hồi quyền' . ($left ? ". Còn $left hội thoại cần bàn giao cho nhân viên khác" : ''));
    }

    /** Bàn giao toàn bộ hội thoại/phụ huynh của nhân viên A cho nhân viên B */
    public function handover(Request $request)
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        $from = (int)$request->input('from_user_id');
        $to = (int)$request->input('to_user_id');
        $revoke = (bool)$request->input('revoke_from');
        if (!$from || !$to) return $this->fail('Vui lòng chọn người bàn giao và người nhận');
        if ($from === $to) return $this->fail('Người nhận phải khác người bàn giao');
        $toUser = DB::selectOne("SELECT id, name, status FROM users WHERE id = ?", [$to]);
        if (!$toUser || (int)$toUser->status !== 1) return $this->fail('Người nhận không tồn tại hoặc đã ngừng hoạt động');
        $fromUser = DB::selectOne("SELECT id, name FROM users WHERE id = ?", [$from]);
        $now = date('Y-m-d H:i:s');

        $count = DB::transaction(function () use ($from, $to, $revoke, $now, $request) {
            // Người nhận chưa có quyền → tự cấp quyền nhân viên OA
            if (!Z::memberRole($to)) {
                DB::insert("INSERT INTO zalo_members (user_id, oa_role, status, granted_by, created_at, updated_at) VALUES (?, 1, 1, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE status = 1, granted_by = VALUES(granted_by), updated_at = VALUES(updated_at)", [$to, $this->uid(), $now, $now]);
            }
            $n = DB::update("UPDATE zalo_followers SET owner_user_id = ?, updated_at = ? WHERE owner_user_id = ?", [$to, $now, $from]);
            // Mã liên kết do người cũ tạo → người mới (PH dùng mã sau này sẽ về người mới)
            DB::update("UPDATE zalo_link_codes SET creator_id = ? WHERE creator_id = ?", [$to, $from]);
            if ($revoke) DB::update("UPDATE zalo_members SET status = 0, updated_at = ? WHERE user_id = ?", [$now, $from]);
            DB::table('zalo_handovers')->insert([
                'from_user_id' => $from, 'to_user_id' => $to, 'follower_count' => $n, 'revoked_from' => $revoke ? 1 : 0,
                'note' => mb_substr(trim((string)$request->input('note')), 0, 500) ?: null, 'creator_id' => $this->uid(), 'created_at' => $now,
            ]);
            return $n;
        });
        return $this->ok(['count' => $count], "Đã bàn giao $count hội thoại từ " . ($fromUser->name ?? '#' . $from) . " sang {$toUser->name}" . ($revoke ? ' và thu hồi quyền người cũ' : ''));
    }

    public function handovers()
    {
        if ($err = $this->guard(Z::OA_ADMIN)) return $err;
        return $this->ok(DB::select("SELECT h.*, a.name AS from_name, b.name AS to_name, c.name AS creator_name
            FROM zalo_handovers AS h LEFT JOIN users AS a ON a.id = h.from_user_id LEFT JOIN users AS b ON b.id = h.to_user_id LEFT JOIN users AS c ON c.id = h.creator_id
            ORDER BY h.id DESC LIMIT 100"));
    }
}
