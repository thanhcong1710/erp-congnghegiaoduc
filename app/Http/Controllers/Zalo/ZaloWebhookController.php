<?php

namespace App\Http\Controllers\Zalo;

use App\Http\Controllers\Controller;
use App\Services\Zalo\ZaloService as Z;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Webhook Zalo OA (public): POST /api/zalo/webhook
 * - Xác thực chữ ký X-ZEvent-Signature = "mac=" + sha256(app_id + body + timestamp + OA Secret Key)
 * - follow / unfollow, tin nhắn PH gửi (tự liên kết bằng mã), user_submit_info (SĐT chia sẻ), tin OA gửi từ app Zalo
 * Luôn trả 200 để Zalo không gửi lại; chưa cấu hình → bỏ qua.
 */
class ZaloWebhookController extends Controller
{
    public function handle(Request $request)
    {
        if (!Z::enabled()) return response()->json(['status' => 0, 'message' => 'disabled']);
        $raw = $request->getContent();
        $payload = json_decode($raw, true);
        if (!is_array($payload)) return response()->json(['status' => 0, 'message' => 'invalid']);

        $secret = (string)config('zalo.oa_secret_key');
        if ($secret === '') {
            Log::warning('[Zalo webhook] Chưa khai báo ZALO_OA_SECRET_KEY → bỏ qua sự kiện');
            return response()->json(['status' => 0, 'message' => 'not verified']);
        }
        $sig = (string)$request->header('X-ZEvent-Signature', '');
        $expect = 'mac=' . hash('sha256', ($payload['app_id'] ?? config('zalo.app_id')) . $raw . ($payload['timestamp'] ?? '') . $secret);
        if (!hash_equals($expect, $sig)) {
            Log::warning('[Zalo webhook] Sai chữ ký');
            return response()->json(['status' => 0, 'message' => 'invalid signature'], 200);
        }

        try {
            $this->process($payload);
        } catch (\Throwable $e) {
            Log::error('[Zalo webhook] ' . $e->getMessage(), ['event' => $payload['event_name'] ?? null]);
        }
        return response()->json(['status' => 1]);
    }

    /** GET /zalo_verifier<MÃ>.html – xác thực tên miền với Zalo (khi .env có ZALO_SITE_VERIFICATION) */
    public function siteVerification($code)
    {
        $expect = (string)config('zalo.site_verification');
        abort_if($expect === '' || !hash_equals($expect, (string)$code), 404);
        return response('<html><head><meta property="zalo-platform-site-verification" content="' . e($expect) . '" /></head><body>There Is No Limit To What You Can Accomplish Using Zalo!</body></html>')
            ->header('Content-Type', 'text/html; charset=utf-8');
    }

    private function process(array $p)
    {
        $event = (string)($p['event_name'] ?? '');
        $oaId = (string)Z::setting('oa_id');
        if ($oaId && !empty($p['oa_id']) && (string)$p['oa_id'] !== $oaId) return; // sự kiện của OA khác

        // OA gửi tin từ app/website Zalo OA → lưu lịch sử (người dùng là recipient)
        if (strpos($event, 'oa_send_') === 0) {
            $uid = $p['recipient']['id'] ?? null;
            $msgId = $p['message']['msg_id'] ?? null;
            if (!$uid || ($msgId && DB::selectOne("SELECT id FROM zalo_messages WHERE zalo_msg_id = ? LIMIT 1", [$msgId]))) return; // tin do ERP gửi đã có log
            $f = Z::upsertFollower($uid);
            if ($f) Z::logMessage(['follower_id' => $f->id, 'direction' => Z::DIR_OUT, 'msg_type' => substr($event, 8), 'content' => $this->content($p, $event) . ' (gửi từ Zalo OA)', 'zalo_msg_id' => $msgId]);
            return;
        }

        $uid = $p['follower']['id'] ?? ($p['sender']['id'] ?? ($p['user_id'] ?? null));
        if (!$uid || ($oaId && (string)$uid === $oaId)) return;

        if ($event === 'unfollow') {
            $f = Z::follower($uid);
            if ($f) {
                DB::table('zalo_followers')->where('id', $f->id)->update(['is_follower' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
                Z::logMessage(['follower_id' => $f->id, 'direction' => Z::DIR_IN, 'msg_type' => 'event', 'content' => '[Bỏ quan tâm OA]']);
            }
            return;
        }

        $f = Z::upsertFollower($uid, ['is_follower' => 1], $event === 'follow');
        if (!$f) return;

        if ($event === 'follow') {
            Z::logMessage(['follower_id' => $f->id, 'direction' => Z::DIR_IN, 'msg_type' => 'event', 'content' => '[Quan tâm OA]']);
            if (!$f->parent_id && !$this->autoLinkByPhone($f)) {
                $welcome = Z::setting('welcome_message', Z::DEFAULT_WELCOME);
                if (trim($welcome) !== '') Z::sendText($f, Z::render($welcome, ['oa_name' => Z::setting('oa_name', 'trung tâm')]));
            }
            return;
        }

        if ($event === 'user_submit_info') {
            $phone = Z::normalizePhone($p['info']['phone'] ?? '');
            Z::logMessage(['follower_id' => $f->id, 'direction' => Z::DIR_IN, 'msg_type' => 'submit_info', 'content' => '[Chia sẻ thông tin] ' . trim(($p['info']['name'] ?? '') . ' · ' . $phone, ' ·')]);
            if ($phone) {
                DB::table('zalo_followers')->where('id', $f->id)->update(['phone' => $phone, 'updated_at' => date('Y-m-d H:i:s')]);
                $f = Z::follower($uid);
                if (!$f->parent_id) $this->autoLinkByPhone($f);
            }
            return;
        }

        if (strpos($event, 'user_send_') === 0 || in_array($event, ['user_reacted_message', 'user_received_message', 'user_seen_message'], true)) {
            if (strpos($event, 'user_send_') !== 0) return; // sự kiện đã nhận/đã xem: không lưu
            $text = $this->content($p, $event);
            Z::logMessage(['follower_id' => $f->id, 'direction' => Z::DIR_IN, 'msg_type' => substr($event, 10), 'content' => $text, 'zalo_msg_id' => $p['message']['msg_id'] ?? null]);
            if ($event === 'user_send_text') $this->handleText($f, (string)($p['message']['text'] ?? ''));
        }
    }

    private function content(array $p, $event)
    {
        $m = $p['message'] ?? [];
        if (!empty($m['text'])) return (string)$m['text'];
        $labels = ['image' => 'Hình ảnh', 'gif' => 'Ảnh GIF', 'link' => 'Liên kết', 'audio' => 'Ghi âm', 'video' => 'Video', 'sticker' => 'Sticker', 'location' => 'Vị trí', 'file' => 'Tệp', 'business_card' => 'Danh thiếp'];
        $type = preg_replace('/^(user|oa)_send_/', '', $event);
        $url = $m['attachments'][0]['payload']['url'] ?? ($m['attachments'][0]['payload']['thumbnail'] ?? '');
        return '[' . ($labels[$type] ?? $type) . ']' . ($url ? ' ' . $url : '');
    }

    /** Tin nhắn văn bản: mã liên kết → liên kết; SĐT → gợi ý chờ nhân viên xác nhận */
    private function handleText($f, $text)
    {
        if ($f->parent_id) return;
        $code = Z::extractCode($text);
        if ($code) {
            $row = DB::selectOne("SELECT parent_id, creator_id FROM zalo_link_codes WHERE code = ?", [$code]);
            if ($row) {
                Z::link($f, $row->parent_id, 'code', null, $row->creator_id);
            } elseif (preg_match('/\bLK/i', $text)) {
                // Chỉ báo sai mã khi PH gõ đúng cú pháp "LK ..." (tránh trả lời nhầm tin nhắn thường)
                Z::sendText($f, 'Mã liên kết "' . $code . '" không đúng. Quý phụ huynh vui lòng kiểm tra lại mã do trung tâm cung cấp.');
            }
            return;
        }
        // PH tự gõ SĐT: KHÔNG tự liên kết (tránh nhập SĐT người khác) → lưu gợi ý để nhân viên xác nhận
        if (preg_match('/(?:\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){8,9}/', $text, $m)) {
            $phone = Z::normalizePhone($m[0]);
            if ($phone && Z::parentIdsByPhone($phone)) {
                DB::table('zalo_followers')->where('id', $f->id)->update(['suggest_phone' => $phone, 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }
    }

    /** SĐT do Zalo cung cấp (chia sẻ thông tin) trùng đúng 1 phụ huynh → tự liên kết (nếu bật) */
    private function autoLinkByPhone($f)
    {
        if (!$f->phone || Z::setting('auto_link_shared_phone', '1') !== '1') return false;
        $ids = Z::parentIdsByPhone($f->phone);
        if (count($ids) === 1) {
            Z::link($f, $ids[0], 'shared_phone');
            return true;
        }
        if (count($ids) > 1) {
            DB::table('zalo_followers')->where('id', $f->id)->update(['suggest_phone' => $f->phone, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        return false;
    }
}
