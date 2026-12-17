<?php

namespace App\Services\Payment\Parsers;

/**
 * Tách thông tin giao dịch từ email báo biến động số dư MBBank.
 * Nhận nhiều kiểu nhãn (VI/EN) vì mẫu email có thể thay đổi; không đọc được → đưa vào đối soát.
 */
class MbbankEmailParser
{
    const LABEL_AMOUNT = '(?:Số tiền(?: giao dịch| thay đổi| phát sinh| GD)?|Phát sinh|Giá trị giao dịch|Amount|Transaction amount|(?<!Mã )(?<!Số )\\bGD\\b)';
    const LABEL_CONTENT = '(?:Nội dung(?: giao dịch| chuyển khoản)?|Mô tả|Diễn giải|Description|Remark|Details|\\bND\\b)';
    const LABEL_REF = '(?:Mã giao dịch|Số tham chiếu|Mã tham chiếu|Số GD|Mã GD|Reference(?: number| no\.?)?|Ref\.?|Transaction (?:ID|No\.?))';
    const LABEL_ACCOUNT = '(?:Tài khoản(?: thanh toán| nhận)?|Số tài khoản|TK|Account(?: number| no\.?)?)';

    /**
     * Email có thật sự do MBBank gửi không (From + DKIM do Gmail xác thực)
     */
    public function isAuthentic(array $mail): bool
    {
        $from = strtolower($mail['from'] ?? '');
        $senderOk = false;
        foreach (config('payment.mbbank.senders') as $sender) {
            $senderOk = $senderOk || strpos($from, strtolower(trim($sender))) !== false;
        }

        $auth = strtolower($mail['headers']['authentication-results'] ?? '');
        $dkimOk = false;
        foreach (config('payment.mbbank.dkim_domains') as $domain) {
            $domain = preg_quote(strtolower(trim($domain)), '/');
            $dkimOk = $dkimOk || preg_match('/dkim=pass[^;]*header\.(?:i=@?|d=)(?:[a-z0-9-]+\.)*' . $domain . '/', $auth);
        }

        return $senderOk && $dkimOk;
    }

    /**
     * @return array{direction:int, amount:int, content:?string, bank_ref:?string, account_no:?string, transacted_at:?string}|null
     */
    public function parse(array $mail): ?array
    {
        $text = $this->normalize(($mail['subject'] ?? '') . "\n" . ($mail['text'] ?? ''));
        [$direction, $amount] = $this->parseAmount($text);
        if ($amount <= 0) {
            return null;
        }

        return [
            'direction' => $direction,
            'amount' => $amount,
            'content' => $this->matchLine(self::LABEL_CONTENT, $text),
            'bank_ref' => $this->parseRef($text),
            'account_no' => $this->parseAccount($text),
            'transacted_at' => $this->parseTime($text, (int) ($mail['internal_date'] ?? 0)),
        ];
    }

    private function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\xC2\xA0"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+/u', ' ', $text);

        return preg_replace('/\n\s*\n+/u', "\n", $text);
    }

    /**
     * Số tiền + chiều giao dịch (+1 ghi có / -1 ghi nợ)
     */
    private function parseAmount(string $text): array
    {
        if (!preg_match('/' . self::LABEL_AMOUNT . '\s*[:：]?\s*([+\-])?\s*([\d][\d.,\s]*\d|\d)\s*(?:VND|VNĐ|đ|d)?/iu', $text, $m)) {
            return [0, 0];
        }
        $sign = $m[1] ?? '';
        if ($sign === '') {
            // Không có dấu → dựa vào từ khoá ghi có / ghi nợ
            $isDebit = preg_match('/(ghi nợ|giảm|trừ tiền|debit|withdraw)/iu', $text)
                && !preg_match('/(ghi có|tăng|nhận tiền|credit)/iu', $text);
            $sign = $isDebit ? '-' : '+';
        }
        $raw = preg_replace('/[.,]00$/', '', preg_replace('/\s/', '', $m[2]));

        return [$sign === '-' ? -1 : 1, (int) preg_replace('/\D/', '', $raw)];
    }

    private function parseRef(string $text): ?string
    {
        if (preg_match('/' . self::LABEL_REF . '\s*[:：]?\s*([A-Za-z0-9\-\/\.]{4,})/iu', $text, $m)) {
            return strtoupper($m[1]);
        }
        return null;
    }

    private function parseAccount(string $text): ?string
    {
        if (preg_match('/' . self::LABEL_ACCOUNT . '\s*[:：]?\s*([0-9xX\*]{4,})/u', $text, $m)) {
            return $m[1];
        }
        return null;
    }

    private function parseTime(string $text, int $internalDateMs): ?string
    {
        if (preg_match('/(\d{1,2})\/(\d{1,2})\/(\d{4}|\d{2})[ ,]+(\d{1,2}):(\d{2})(?::(\d{2}))?/', $text, $m)
            || preg_match('/(\d{1,2}):(\d{2})(?::(\d{2}))?[ ,]+(\d{1,2})\/(\d{1,2})\/(\d{4}|\d{2})/', $text, $n)) {
            if (!empty($m)) {
                return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $this->year($m[3]), $m[2], $m[1], $m[4], $m[5], $m[6] ?? 0);
            }
            return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $this->year($n[6]), $n[5], $n[4], $n[1], $n[2], $n[3] ?: 0);
        }
        // Không có trong nội dung → dùng thời điểm Gmail nhận email
        return $internalDateMs > 0 ? date('Y-m-d H:i:s', (int) ($internalDateMs / 1000)) : null;
    }

    private function year(string $y): int
    {
        return strlen($y) === 2 ? 2000 + (int) $y : (int) $y;
    }

    private function matchLine(string $label, string $text): ?string
    {
        if (preg_match('/' . $label . '\s*[:：]\s*(.+)/iu', $text, $m)) {
            return mb_substr(trim(explode('|', $m[1])[0]), 0, 500);
        }
        return null;
    }
}
