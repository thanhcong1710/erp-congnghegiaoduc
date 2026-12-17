<?php

namespace App\Services\Payment\Gmail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Gmail API (REST) – chỉ đọc email báo biến động số dư. Không cần extension php-imap.
 */
class GmailClient
{
    const SCOPE = 'https://www.googleapis.com/auth/gmail.readonly';
    const API = 'https://gmail.googleapis.com/gmail/v1/users/me';

    /**
     * Danh sách id email theo câu truy vấn Gmail (vd: from:mbbank.com.vn newer_than:3d)
     */
    public function listMessageIds(string $query, int $max = 50): array
    {
        // Phân trang (mỗi trang tối đa 100) để không sót email khi nhiều giao dịch
        $ids = [];
        $pageToken = null;
        do {
            $params = ['q' => $query, 'maxResults' => min(100, $max - count($ids))];
            if ($pageToken) {
                $params['pageToken'] = $pageToken;
            }
            $res = Http::withToken($this->accessToken())->timeout(20)->get(self::API . '/messages', $params);
            $this->ensureOk($res, 'list messages');
            $ids = array_merge($ids, array_column($res->json('messages') ?: [], 'id'));
            $pageToken = $res->json('nextPageToken');
        } while ($pageToken && count($ids) < $max);

        return $ids;
    }

    /**
     * Email đã giải mã: headers (lowercase key), subject, from, date, text
     */
    public function getMessage(string $id): array
    {
        $res = Http::withToken($this->accessToken())->timeout(20)
            ->get(self::API . '/messages/' . $id, ['format' => 'full']);
        $this->ensureOk($res, 'get message');
        $payload = $res->json('payload') ?: [];

        $headers = [];
        foreach ($payload['headers'] ?? [] as $h) {
            // Header có thể lặp (Authentication-Results) → nối lại
            $key = strtolower($h['name']);
            $headers[$key] = isset($headers[$key]) ? $headers[$key] . "\n" . $h['value'] : $h['value'];
        }

        return [
            'id' => $id,
            'headers' => $headers,
            'subject' => $headers['subject'] ?? '',
            'from' => $headers['from'] ?? '',
            'internal_date' => (int) ($res->json('internalDate') ?? 0),
            'text' => $this->extractText($payload),
        ];
    }

    public function authUrl(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('payment.gmail.client_id'),
            'redirect_uri' => config('payment.gmail.redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
        ]);
    }

    /**
     * Đổi authorization code lấy refresh token (chạy 1 lần khi cài đặt)
     */
    public function exchangeCode(string $code): array
    {
        $res = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('payment.gmail.client_id'),
            'client_secret' => config('payment.gmail.client_secret'),
            'redirect_uri' => config('payment.gmail.redirect_uri'),
            'grant_type' => 'authorization_code',
        ]);
        $this->ensureOk($res, 'exchange code');

        return $res->json();
    }

    private function accessToken(): string
    {
        return Cache::remember('payment_gmail_access_token', 3000, function () {
            $res = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'client_id' => config('payment.gmail.client_id'),
                'client_secret' => config('payment.gmail.client_secret'),
                'refresh_token' => config('payment.gmail.refresh_token'),
                'grant_type' => 'refresh_token',
            ]);
            $this->ensureOk($res, 'refresh token');

            return $res->json('access_token');
        });
    }

    /**
     * Ưu tiên text/plain, không có thì lấy text/html rồi bỏ thẻ
     */
    private function extractText(array $payload): string
    {
        $parts = ['text/plain' => '', 'text/html' => ''];
        $this->collectParts($payload, $parts);
        if (trim($parts['text/plain']) !== '') {
            return $parts['text/plain'];
        }
        $html = preg_replace('/<(br|\/p|\/tr|\/div|\/li)[^>]*>/i', "\n", $parts['text/html']);
        $html = preg_replace('/<\/td>/i', ' ', $html);

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function collectParts(array $part, array &$parts): void
    {
        $mime = $part['mimeType'] ?? '';
        if (isset($parts[$mime]) && !empty($part['body']['data'])) {
            $parts[$mime] .= base64_decode(strtr($part['body']['data'], '-_', '+/'));
        }
        foreach ($part['parts'] ?? [] as $child) {
            $this->collectParts($child, $parts);
        }
    }

    private function ensureOk($res, string $action): void
    {
        if (!$res->successful()) {
            if ($res->status() === 401) {
                Cache::forget('payment_gmail_access_token');
            }
            throw new RuntimeException("Gmail API {$action} lỗi HTTP {$res->status()}: " . mb_substr($res->body(), 0, 300));
        }
    }
}
