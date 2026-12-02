<?php

namespace App\Services\Zalo;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Lõi tích hợp Zalo OA: cấu hình, token, gọi Open API, liên kết phụ huynh, gửi tin OA / ZNS, phân quyền OA.
 * Mọi hàm public đều an toàn khi CHƯA cấu hình: enabled() = false → không gọi API, không ghi DB.
 */
class ZaloService
{
    const ROLE_ERP_ADMIN = 999999;
    const OA_STAFF = 1;
    const OA_ADMIN = 2;

    const DIR_IN = 1;
    const DIR_OUT = 2;

    const DEFAULT_LESSON_MESSAGE = "📚 BÁO CÁO HỌC TẬP TUẦN {week_no} – LỚP {class_name}\n👦 Học viên: {student_name}\n🗓 {date_range}\n📖 {lesson_title}\n👉 Quý phụ huynh xem nhận xét chi tiết tại: {report_url}";
    const DEFAULT_WELCOME = "Cảm ơn Quý phụ huynh đã quan tâm {oa_name}! Để nhận nhận xét học tập và thông báo của con qua Zalo, vui lòng gửi MÃ LIÊN KẾT do trung tâm cung cấp (ví dụ: LK ABC123).";
    const DEFAULT_LINK_SUCCESS = "✅ Liên kết thành công! Tài khoản Zalo này đã được gắn với phụ huynh {parent_name} (học sinh: {students}). Từ nay trung tâm sẽ gửi nhận xét, thông báo học tập qua kênh này.";

    const CODE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private static $settingsCache = null;
    private static $readyCache = null;

    /* ======================= Cấu hình ======================= */

    /** Đã khai báo key .env (chưa xét bảng/token) */
    public static function configured()
    {
        return (bool)config('zalo.enabled') && config('zalo.app_id') !== '' && config('zalo.app_secret') !== ''
            && config('zalo.app_id') !== null && config('zalo.app_secret') !== null;
    }

    public static function tablesReady()
    {
        if (self::$readyCache === null) {
            try {
                self::$readyCache = Schema::hasTable('zalo_settings') && Schema::hasTable('zalo_followers')
                    && Schema::hasTable('zalo_messages') && Schema::hasTable('zalo_members')
                    && Schema::hasTable('zalo_link_codes') && Schema::hasTable('zalo_handovers');
            } catch (\Throwable $e) {
                self::$readyCache = false;
            }
        }
        return self::$readyCache;
    }

    /** Tính năng Zalo được bật (có key + đã tạo bảng). False → giữ nguyên logic cũ. */
    public static function enabled()
    {
        return self::configured() && self::tablesReady();
    }

    /** Đã liên kết OA (có refresh token) */
    public static function connected()
    {
        return self::enabled() && (bool)self::setting('refresh_token');
    }

    public static function settings()
    {
        if (self::$settingsCache === null) {
            self::$settingsCache = [];
            if (self::tablesReady()) {
                foreach (DB::select("SELECT `key`, `value` FROM zalo_settings") as $r) self::$settingsCache[$r->key] = $r->value;
            }
        }
        return self::$settingsCache;
    }

    public static function setting($key, $default = null)
    {
        $all = self::settings();
        if (!array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') return $default;
        if (in_array($key, ['access_token', 'refresh_token'], true)) {
            try {
                return Crypt::decryptString($all[$key]);
            } catch (\Throwable $e) {
                return $default;
            }
        }
        return $all[$key];
    }

    public static function saveSetting($key, $value, $userId = null)
    {
        if (in_array($key, ['access_token', 'refresh_token'], true) && $value !== null && $value !== '') {
            $value = Crypt::encryptString($value);
        }
        DB::insert("INSERT INTO zalo_settings (`key`, `value`, updator_id, updated_at) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updator_id = VALUES(updator_id), updated_at = VALUES(updated_at)",
            [$key, $value, $userId, date('Y-m-d H:i:s')]);
        self::$settingsCache = null;
    }

    public static function callbackUrl()
    {
        return rtrim(request()->getSchemeAndHttpHost(), '/') . '/api/zalo/oauth/callback';
    }

    public static function webhookUrl()
    {
        return rtrim(request()->getSchemeAndHttpHost(), '/') . '/api/zalo/webhook';
    }

    public static function oaInfo()
    {
        return [
            'oa_id' => self::setting('oa_id'),
            'name' => self::setting('oa_name'),
            'avatar' => self::setting('oa_avatar'),
            'link' => self::setting('oa_id') ? 'https://zalo.me/' . self::setting('oa_id') : null,
        ];
    }

    /* ======================= Phân quyền OA ======================= */

    public static function isErpAdmin($userId)
    {
        return (bool)DB::selectOne("SELECT 1 AS ok FROM role_has_user WHERE user_id = ? AND role_id = ?", [(int)$userId, self::ROLE_ERP_ADMIN]);
    }

    /** 0 = không có quyền, 1 = nhân viên OA, 2 = quản trị OA (admin ERP luôn là quản trị OA) */
    public static function memberRole($userId)
    {
        if (!self::enabled() || !$userId) return 0;
        if (self::isErpAdmin($userId)) return self::OA_ADMIN;
        $m = DB::selectOne("SELECT oa_role FROM zalo_members WHERE user_id = ? AND status = 1", [(int)$userId]);
        return $m ? (int)$m->oa_role : 0;
    }

    /** Quyền giả (pseudo-permission) gắn vào userData.permissions lúc đăng nhập để hiện menu */
    public static function loginPermissions($userId)
    {
        try {
            $role = self::memberRole($userId);
        } catch (\Throwable $e) {
            return [];
        }
        if (!$role) return [];
        return $role >= self::OA_ADMIN ? ['zalo_oa', 'zalo_oa_admin'] : ['zalo_oa'];
    }

    /* ======================= Token / OAuth ======================= */

    public static function base64url($bin)
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /** Link cấp quyền OA (PKCE). verifier + state lưu tạm trong zalo_settings */
    public static function authorizeUrl($userId)
    {
        $verifier = Str::random(43);
        $state = Str::random(24);
        self::saveSetting('pkce_verifier', $verifier, $userId);
        self::saveSetting('oauth_state', $state, $userId);
        self::saveSetting('oauth_user_id', (string)$userId, $userId);
        $challenge = self::base64url(hash('sha256', $verifier, true));
        return config('zalo.oauth_url') . '?' . http_build_query([
            'app_id' => config('zalo.app_id'),
            'redirect_uri' => self::callbackUrl(),
            'code_challenge' => $challenge,
            'state' => $state,
        ]);
    }

    private static function tokenRequest(array $form)
    {
        $res = self::http('POST', config('zalo.token_url'), ['secret_key: ' . config('zalo.app_secret')], $form, 'form');
        $j = $res['json'];
        if (!$j || empty($j['access_token'])) {
            $msg = $j['error_description'] ?? ($j['error_name'] ?? ($j['message'] ?? ($res['error'] ?: 'Zalo không trả về token')));
            return ['ok' => false, 'message' => $msg];
        }
        return ['ok' => true, 'data' => $j];
    }

    private static function storeTokens(array $t, $userId = null)
    {
        $now = time();
        self::saveSetting('access_token', $t['access_token'], $userId);
        if (!empty($t['refresh_token'])) {
            self::saveSetting('refresh_token', $t['refresh_token'], $userId);
            self::saveSetting('refresh_expires_at', date('Y-m-d H:i:s', $now + 90 * 86400), $userId); // refresh token sống ~3 tháng
        }
        $exp = (int)($t['expires_in'] ?? 90000);
        self::saveSetting('access_expires_at', date('Y-m-d H:i:s', $now + max(600, $exp)), $userId);
        self::saveSetting('token_refreshed_at', date('Y-m-d H:i:s', $now), $userId);
    }

    /** Đổi code (callback) lấy token */
    public static function exchangeCode($code, $state, $oaId = null)
    {
        if (!$state || !hash_equals((string)self::setting('oauth_state'), (string)$state)) {
            return ['ok' => false, 'message' => 'Phiên liên kết không hợp lệ hoặc đã hết hạn, vui lòng bấm "Liên kết OA" lại.'];
        }
        $userId = (int)self::setting('oauth_user_id') ?: null;
        $r = self::tokenRequest([
            'code' => $code,
            'app_id' => config('zalo.app_id'),
            'grant_type' => 'authorization_code',
            'code_verifier' => self::setting('pkce_verifier'),
        ]);
        self::saveSetting('oauth_state', null, $userId);
        if (!$r['ok']) return $r;
        self::storeTokens($r['data'], $userId);
        if ($oaId) self::saveSetting('oa_id', (string)$oaId, $userId);
        self::saveSetting('connected_at', date('Y-m-d H:i:s'), $userId);
        self::saveSetting('connected_by', (string)$userId, $userId);
        self::refreshOaProfile();
        return ['ok' => true];
    }

    /** Liên kết thủ công bằng refresh token (lấy từ API Explorer) */
    public static function connectWithRefreshToken($refreshToken, $userId)
    {
        $r = self::tokenRequest(['refresh_token' => trim($refreshToken), 'app_id' => config('zalo.app_id'), 'grant_type' => 'refresh_token']);
        if (!$r['ok']) return $r;
        self::storeTokens($r['data'], $userId);
        self::saveSetting('connected_at', date('Y-m-d H:i:s'), $userId);
        self::saveSetting('connected_by', (string)$userId, $userId);
        self::refreshOaProfile();
        return ['ok' => true];
    }

    public static function refreshToken($force = false)
    {
        if (!self::enabled()) return ['ok' => false, 'message' => 'Chưa cấu hình Zalo'];
        $refresh = self::setting('refresh_token');
        if (!$refresh) return ['ok' => false, 'message' => 'Chưa liên kết OA'];
        return DB::transaction(function () use ($refresh, $force) {
            // Khoá dòng để 2 tiến trình không cùng dùng 1 refresh token (Zalo chỉ cho dùng 1 lần)
            DB::select("SELECT `key` FROM zalo_settings WHERE `key` = 'refresh_token' FOR UPDATE");
            self::$settingsCache = null;
            $current = self::setting('refresh_token');
            $exp = strtotime((string)self::setting('access_expires_at'));
            if (!$force && $current !== $refresh && $exp > time() + 300) return ['ok' => true]; // tiến trình khác vừa làm mới
            $r = self::tokenRequest(['refresh_token' => $current, 'app_id' => config('zalo.app_id'), 'grant_type' => 'refresh_token']);
            if (!$r['ok']) {
                self::saveSetting('last_token_error', date('Y-m-d H:i:s') . ' – ' . $r['message']);
                Log::warning('[Zalo] refresh token lỗi: ' . $r['message']);
                return $r;
            }
            self::storeTokens($r['data']);
            self::saveSetting('last_token_error', null);
            return ['ok' => true];
        });
    }

    public static function accessToken()
    {
        if (!self::connected()) return null;
        $exp = strtotime((string)self::setting('access_expires_at'));
        if (!$exp || $exp < time() + 300) {
            $r = self::refreshToken();
            if (!$r['ok']) return null;
        }
        return self::setting('access_token');
    }

    public static function disconnect($userId)
    {
        foreach (['access_token', 'refresh_token', 'access_expires_at', 'refresh_expires_at', 'connected_at', 'connected_by', 'pkce_verifier', 'oauth_state'] as $k) {
            self::saveSetting($k, null, $userId);
        }
    }

    public static function refreshOaProfile()
    {
        $r = self::api('GET', '/v2.0/oa/getoa');
        if ($r['ok'] && !empty($r['data'])) {
            $d = $r['data'];
            if (!empty($d['oa_id'])) self::saveSetting('oa_id', (string)$d['oa_id']);
            if (!empty($d['name'])) self::saveSetting('oa_name', $d['name']);
            if (!empty($d['avatar'])) self::saveSetting('oa_avatar', $d['avatar']);
        }
        return $r;
    }

    /* ======================= HTTP ======================= */

    /**
     * @param string $type json | form
     * @return array ['code' => http, 'json' => array|null, 'error' => string]
     */
    public static function http($method, $url, array $headers = [], $body = null, $type = 'json')
    {
        $ch = curl_init();
        $h = $headers;
        $opts = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int)config('zalo.timeout', 20),
            CURLOPT_CUSTOMREQUEST => $method,
        ];
        if ($body !== null && $method !== 'GET') {
            if ($type === 'form') {
                $h[] = 'Content-Type: application/x-www-form-urlencoded';
                $opts[CURLOPT_POSTFIELDS] = http_build_query($body);
            } else {
                $h[] = 'Content-Type: application/json';
                $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
            }
        }
        $opts[CURLOPT_HTTPHEADER] = $h;
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        return ['code' => $code, 'json' => is_array($json) ? $json : null, 'error' => $err, 'raw' => $raw];
    }

    /** Gọi Open API OA (tự gắn access_token). Trả ['ok','data','message','error_code'] */
    public static function api($method, $path, $body = null, $query = null, $baseUrl = null)
    {
        $token = self::accessToken();
        if (!$token) return ['ok' => false, 'message' => 'Chưa liên kết OA hoặc token đã hết hạn', 'error_code' => -1];
        $url = ($baseUrl ?: config('zalo.openapi_url')) . $path;
        if ($query) $url .= '?' . http_build_query($query);
        $res = self::http($method, $url, ['access_token: ' . $token], $body);
        $j = $res['json'];
        if (!$j) return ['ok' => false, 'message' => $res['error'] ?: ('Zalo phản hồi lỗi HTTP ' . $res['code']), 'error_code' => -2];
        $code = (int)($j['error'] ?? 0);
        if ($code !== 0) return ['ok' => false, 'message' => self::errorText($code, $j['message'] ?? ''), 'error_code' => $code, 'data' => $j['data'] ?? null];
        return ['ok' => true, 'data' => $j['data'] ?? $j, 'error_code' => 0];
    }

    public static function errorText($code, $msg)
    {
        $map = [
            -216 => 'Access token không hợp lệ – vui lòng liên kết lại OA',
            -213 => 'Người dùng chưa quan tâm OA hoặc đã bỏ quan tâm',
            -201 => 'Tham số không hợp lệ',
            -224 => 'OA chưa được cấp quyền / gói dịch vụ không hỗ trợ',
            -230 => 'Người dùng không tương tác với OA trong 7 ngày – không gửi được tin tư vấn',
            -232 => 'Đã vượt quá số tin tư vấn được phép gửi trong khung tương tác',
            -124 => 'Access token không hợp lệ',
            -1124 => 'Template ZNS không hợp lệ hoặc chưa được duyệt',
            -1130 => 'Thiếu tham số bắt buộc của template ZNS',
            -1137 => 'Số điện thoại không hợp lệ cho ZNS',
            -1150 => 'Tài khoản ZBA không đủ số dư gửi ZNS',
        ];
        return ($map[$code] ?? ($msg ?: 'Lỗi Zalo')) . " (mã $code)";
    }

    /* ======================= Số điện thoại ======================= */

    /** Chuẩn hoá về 0xxxxxxxxx; trả '' nếu không hợp lệ */
    public static function normalizePhone($phone)
    {
        $p = preg_replace('/\D+/', '', (string)$phone);
        if ($p === '') return '';
        if (strpos($p, '84') === 0 && strlen($p) >= 11) $p = '0' . substr($p, 2);
        if (strlen($p) === 9 && $p[0] !== '0') $p = '0' . $p;
        return preg_match('/^0\d{9,10}$/', $p) ? $p : '';
    }

    public static function toZnsPhone($phone)
    {
        $p = self::normalizePhone($phone);
        return $p ? '84' . substr($p, 1) : '';
    }

    public static function maskPhone($phone)
    {
        $p = (string)$phone;
        return strlen($p) >= 7 ? substr($p, 0, 3) . '****' . substr($p, -3) : $p;
    }

    /** Tìm phụ huynh theo SĐT (crm_parents.mobile_1/2) → mảng id */
    public static function parentIdsByPhone($phone)
    {
        $p = self::normalizePhone($phone);
        if (!$p) return [];
        $variants = [$p, '84' . substr($p, 1), '+84' . substr($p, 1)];
        $in = implode(',', array_fill(0, count($variants), '?'));
        return array_map(function ($r) {
            return (int)$r->id;
        }, DB::select("SELECT id FROM crm_parents WHERE REPLACE(REPLACE(mobile_1,' ',''),'.','') IN ($in) OR REPLACE(REPLACE(mobile_2,' ',''),'.','') IN ($in)", array_merge($variants, $variants)));
    }

    /* ======================= Follower ======================= */

    public static function follower($zaloUserId)
    {
        return DB::selectOne("SELECT * FROM zalo_followers WHERE zalo_user_id = ?", [(string)$zaloUserId]);
    }

    /** Tạo/cập nhật follower; $fetch = true → gọi API lấy tên, avatar, SĐT chia sẻ */
    public static function upsertFollower($zaloUserId, array $data = [], $fetch = false)
    {
        $zaloUserId = (string)$zaloUserId;
        if ($zaloUserId === '') return null;
        $now = date('Y-m-d H:i:s');
        $f = self::follower($zaloUserId);
        if (!$f) {
            DB::insert("INSERT INTO zalo_followers (zalo_user_id, is_follower, created_at, updated_at) VALUES (?, 1, ?, ?) ON DUPLICATE KEY UPDATE id = id", [$zaloUserId, $now, $now]);
            $f = self::follower($zaloUserId);
            $fetch = true;
        }
        if ($fetch) {
            $r = self::api('GET', '/v3.0/oa/user/detail', null, ['data' => json_encode(['user_id' => $zaloUserId])]);
            if ($r['ok'] && is_array($r['data'])) {
                $d = $r['data'];
                if (!empty($d['display_name'])) $data['display_name'] = mb_substr($d['display_name'], 0, 255);
                $avatar = $d['avatar'] ?? ($d['avatars']['240'] ?? ($d['avatars']['120'] ?? null));
                if ($avatar) $data['avatar'] = mb_substr($avatar, 0, 500);
                if (isset($d['user_is_follower'])) $data['is_follower'] = $d['user_is_follower'] ? 1 : 0;
                $shared = self::normalizePhone($d['shared_info']['phone'] ?? '');
                if ($shared) $data['phone'] = $shared;
            }
        }
        if ($data) {
            $data['updated_at'] = $now;
            DB::table('zalo_followers')->where('id', $f->id)->update($data);
            $f = self::follower($zaloUserId);
        }
        return $f;
    }

    public static function logMessage(array $row)
    {
        $row += ['created_at' => date('Y-m-d H:i:s'), 'status' => 1, 'direction' => self::DIR_OUT, 'channel' => 'oa'];
        if (isset($row['content'])) $row['content'] = mb_substr((string)$row['content'], 0, 4000);
        if (isset($row['error'])) $row['error'] = mb_substr((string)$row['error'], 0, 500);
        $id = DB::table('zalo_messages')->insertGetId($row);
        if (!empty($row['follower_id']) && $row['channel'] === 'oa' && (int)$row['status'] !== 2) {
            $upd = [
                'last_message' => mb_substr(preg_replace('/\s+/', ' ', (string)($row['content'] ?? '')), 0, 250),
                'last_message_at' => $row['created_at'],
                'updated_at' => $row['created_at'],
            ];
            $q = DB::table('zalo_followers')->where('id', $row['follower_id']);
            if ((int)$row['direction'] === self::DIR_IN) {
                $upd['last_user_message_at'] = $row['created_at'];
                $q->update($upd);
                DB::update("UPDATE zalo_followers SET unread = unread + 1 WHERE id = ?", [$row['follower_id']]);
            } else {
                $q->update($upd);
            }
        }
        return $id;
    }

    /* ======================= Gửi tin ======================= */

    /** Gửi tin tư vấn (text) tới 1 follower + ghi log */
    public static function sendText($follower, $text, array $meta = [])
    {
        $r = self::api('POST', '/v3.0/oa/message/cs', [
            'recipient' => ['user_id' => $follower->zalo_user_id],
            'message' => ['text' => mb_substr($text, 0, 2000)],
        ]);
        self::logMessage($meta + [
            'follower_id' => $follower->id, 'direction' => self::DIR_OUT, 'channel' => 'oa', 'msg_type' => 'text',
            'content' => $text, 'status' => $r['ok'] ? 1 : 2, 'error' => $r['ok'] ? null : $r['message'],
            'zalo_msg_id' => $r['ok'] ? ($r['data']['message_id'] ?? null) : null,
        ]);
        return $r;
    }

    /** Gửi mẫu "Yêu cầu chia sẻ thông tin" (PH bấm → OA nhận SĐT → tự liên kết) */
    public static function sendRequestInfo($follower, $userId = null)
    {
        $logo = rtrim(request()->getSchemeAndHttpHost(), '/') . '/static/logo.png';
        $oaName = self::setting('oa_name', 'trung tâm');
        $r = self::api('POST', '/v3.0/oa/message/cs', [
            'recipient' => ['user_id' => $follower->zalo_user_id],
            'message' => ['attachment' => ['type' => 'template', 'payload' => [
                'template_type' => 'request_user_info',
                'elements' => [[
                    'title' => 'Liên kết tài khoản với ' . $oaName,
                    'subtitle' => 'Quý phụ huynh vui lòng chia sẻ số điện thoại đã đăng ký với trung tâm để nhận nhận xét học tập của con.',
                    'image_url' => self::setting('request_info_image', $logo),
                ]],
            ]]],
        ]);
        self::logMessage([
            'follower_id' => $follower->id, 'direction' => self::DIR_OUT, 'msg_type' => 'request_info',
            'content' => '[Yêu cầu chia sẻ số điện thoại]', 'status' => $r['ok'] ? 1 : 2,
            'error' => $r['ok'] ? null : $r['message'], 'sent_by' => $userId, 'ref_type' => 'link',
        ]);
        return $r;
    }

    /** Gửi ZNS theo SĐT */
    public static function sendZns($phone, $templateId, array $params, array $meta = [])
    {
        $zp = self::toZnsPhone($phone);
        if (!$zp) return ['ok' => false, 'message' => 'Số điện thoại không hợp lệ'];
        $r = self::api('POST', '', [
            'phone' => $zp,
            'template_id' => (string)$templateId,
            'template_data' => (object)$params,
            'tracking_id' => Str::random(20),
        ], null, config('zalo.zns_url'));
        self::logMessage($meta + [
            'direction' => self::DIR_OUT, 'channel' => 'zns', 'msg_type' => 'zns', 'phone' => self::normalizePhone($phone),
            'template_id' => (string)$templateId, 'content' => json_encode($params, JSON_UNESCAPED_UNICODE),
            'status' => $r['ok'] ? 1 : 2, 'error' => $r['ok'] ? null : $r['message'],
            'zalo_msg_id' => $r['ok'] ? ($r['data']['msg_id'] ?? null) : null,
        ]);
        return $r;
    }

    /** Thay {placeholder} trong mẫu tin */
    public static function render($tpl, array $vars)
    {
        $out = preg_replace_callback('/\{(\w+)\}/', function ($m) use ($vars) {
            return array_key_exists($m[1], $vars) ? (string)$vars[$m[1]] : $m[0];
        }, (string)$tpl);
        // Bỏ dòng chỉ còn biểu tượng (biến rỗng) cho gọn
        $lines = array_filter(explode("\n", $out), function ($l) {
            return trim(preg_replace('/[\p{So}\p{Sk}\x{FE0F}\x{200D}:–\-\s]/u', '', $l)) !== '';
        });
        return implode("\n", $lines);
    }

    /** Tham số ZNS từ cấu hình JSON {"ten_param": "{placeholder}"} */
    public static function znsParams($json, array $vars)
    {
        $map = json_decode((string)$json, true);
        if (!is_array($map)) return [];
        $out = [];
        foreach ($map as $k => $v) $out[$k] = mb_substr(self::render((string)$v, $vars), 0, 200);
        return $out;
    }

    /* ======================= Liên kết phụ huynh ======================= */

    public static function linkCode($parentId, $creatorId = null, $regenerate = false)
    {
        $parentId = (int)$parentId;
        $row = DB::selectOne("SELECT code FROM zalo_link_codes WHERE parent_id = ?", [$parentId]);
        if ($row && !$regenerate) return $row->code;
        for ($i = 0; $i < 10; $i++) {
            $code = '';
            for ($j = 0; $j < 6; $j++) $code .= self::CODE_CHARS[random_int(0, strlen(self::CODE_CHARS) - 1)];
            if (DB::selectOne("SELECT 1 AS x FROM zalo_link_codes WHERE code = ?", [$code])) continue;
            DB::insert("INSERT INTO zalo_link_codes (parent_id, code, creator_id, created_at) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE code = VALUES(code), creator_id = VALUES(creator_id), created_at = VALUES(created_at)",
                [$parentId, $code, $creatorId, date('Y-m-d H:i:s')]);
            return $code;
        }
        return null;
    }

    /** Tìm mã liên kết trong tin nhắn: "LK ABC123", "lk-abc123" hoặc chỉ "ABC123" */
    public static function extractCode($text)
    {
        $t = strtoupper(trim((string)$text));
        if (preg_match('/\bLK[\s\-_:#]*([A-Z0-9]{6})\b/', $t, $m)) return $m[1];
        if (preg_match('/^#?([A-Z0-9]{6})$/', $t, $m) && preg_match('/\d/', $m[1]) && preg_match('/[A-Z]/', $m[1])) return $m[1];
        return null;
    }

    public static function parentSummary($parentId)
    {
        $p = DB::selectOne("SELECT id, name, mobile_1 FROM crm_parents WHERE id = ?", [(int)$parentId]);
        if (!$p) return null;
        $st = DB::select("SELECT COALESCE(s.name, cs.name) AS name FROM crm_students AS cs LEFT JOIN students AS s ON s.id = cs.lms_id WHERE cs.parent_id = ? ORDER BY cs.id", [(int)$parentId]);
        $p->students = implode(', ', array_filter(array_map(function ($r) {
            return $r->name;
        }, $st)));
        return $p;
    }

    /**
     * Gắn follower với phụ huynh.
     * Người phụ trách: giữ nguyên nếu đã có; chưa có → $ownerId (người tạo mã / người liên kết thủ công) nếu là thành viên OA.
     */
    public static function link($follower, $parentId, $method, $byUserId = null, $ownerId = null, $notify = true)
    {
        $parent = self::parentSummary($parentId);
        if (!$parent) return ['ok' => false, 'message' => 'Không tìm thấy phụ huynh'];
        $upd = [
            'parent_id' => (int)$parentId, 'link_method' => $method, 'linked_at' => date('Y-m-d H:i:s'),
            'linked_by' => $byUserId, 'suggest_phone' => null, 'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (!$follower->owner_user_id && $ownerId && self::memberRole($ownerId)) $upd['owner_user_id'] = (int)$ownerId;
        DB::table('zalo_followers')->where('id', $follower->id)->update($upd);
        self::logMessage([
            'follower_id' => $follower->id, 'direction' => self::DIR_OUT, 'msg_type' => 'event', 'ref_type' => 'link', 'ref_id' => (int)$parentId,
            'content' => '[Liên kết với phụ huynh ' . $parent->name . ' – ' . self::methodText($method) . ']', 'sent_by' => $byUserId,
        ]);
        if ($notify) {
            $msg = self::render(self::setting('link_success_message', self::DEFAULT_LINK_SUCCESS), [
                'parent_name' => $parent->name, 'students' => $parent->students ?: '—', 'oa_name' => self::setting('oa_name', ''),
            ]);
            self::sendText(DB::selectOne("SELECT * FROM zalo_followers WHERE id = ?", [$follower->id]), $msg, ['sent_by' => $byUserId, 'ref_type' => 'link']);
        }
        return ['ok' => true, 'parent' => $parent];
    }

    public static function methodText($m)
    {
        return ['code' => 'mã liên kết', 'shared_phone' => 'SĐT chia sẻ', 'manual' => 'thủ công'][$m] ?? (string)$m;
    }

    /** Follower đã liên kết với phụ huynh của học sinh (qua crm_students hoặc SĐT người giám hộ) */
    public static function followersOfStudent($studentId)
    {
        $st = DB::selectOne("SELECT id, gud_mobile1, gud_mobile2 FROM students WHERE id = ?", [(int)$studentId]);
        if (!$st) return [];
        $parentIds = array_map(function ($r) {
            return (int)$r->parent_id;
        }, DB::select("SELECT DISTINCT parent_id FROM crm_students WHERE lms_id = ? AND parent_id > 0", [(int)$studentId]));
        foreach ([$st->gud_mobile1, $st->gud_mobile2] as $ph) {
            foreach (self::parentIdsByPhone($ph) as $pid) $parentIds[] = $pid;
        }
        $parentIds = array_values(array_unique(array_filter($parentIds)));
        if (!$parentIds) return [];
        return DB::select("SELECT * FROM zalo_followers WHERE is_follower = 1 AND parent_id IN (" . implode(',', $parentIds) . ") ORDER BY id");
    }

    /** Phụ huynh chính + SĐT nhận ZNS của học sinh */
    public static function studentParent($studentId)
    {
        $row = DB::selectOne("SELECT p.id, p.name, p.mobile_1, s.gud_mobile1
            FROM students AS s
            LEFT JOIN crm_students AS cs ON cs.lms_id = s.id
            LEFT JOIN crm_parents AS p ON p.id = cs.parent_id
            WHERE s.id = ? ORDER BY cs.id LIMIT 1", [(int)$studentId]);
        if (!$row) return null;
        $parentId = $row->id ? (int)$row->id : null;
        $name = $row->name;
        if (!$parentId && $row->gud_mobile1) {
            // HS chưa gắn hồ sơ CRM → tìm phụ huynh theo SĐT người giám hộ (chỉ khi khớp đúng 1)
            $ids = self::parentIdsByPhone($row->gud_mobile1);
            if (count($ids) === 1) {
                $parentId = $ids[0];
                $name = DB::selectOne("SELECT name FROM crm_parents WHERE id = ?", [$parentId])->name ?? null;
            }
        }
        return (object)[
            'parent_id' => $parentId,
            'parent_name' => $name,
            'phone' => self::normalizePhone($row->mobile_1 ?: $row->gud_mobile1),
        ];
    }
}
