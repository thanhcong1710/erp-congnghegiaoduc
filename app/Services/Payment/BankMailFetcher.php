<?php

namespace App\Services\Payment;

use App\Providers\UtilityServiceProvider as u;
use App\Services\Payment\Gmail\GmailClient;
use App\Services\Payment\Parsers\MbbankEmailParser;
use Illuminate\Support\Facades\Log;

/**
 * Đọc email MBBank trong Gmail → lưu bank_transactions → tự đối soát
 */
class BankMailFetcher
{
    private $gmail;
    private $parser;
    private $reconcile;

    public function __construct(GmailClient $gmail, MbbankEmailParser $parser, BankReconcileService $reconcile)
    {
        $this->gmail = $gmail;
        $this->parser = $parser;
        $this->reconcile = $reconcile;
    }

    /**
     * @return array thống kê: fetched, stored, matched, review, skipped
     */
    public function run(bool $dryRun = false, ?callable $log = null): array
    {
        $stats = ['fetched' => 0, 'stored' => 0, 'matched' => 0, 'review' => 0, 'skipped' => 0];
        $query = $this->query();
        $ids = $this->gmail->listMessageIds($query, config('payment.gmail.max_messages', 50));

        // Gmail trả mới nhất trước → xử lý theo thứ tự cũ → mới
        foreach (array_reverse($ids) as $messageId) {
            if (u::getObject(['message_id' => $messageId], 'bank_transactions')) {
                continue;
            }
            $stats['fetched']++;
            $mail = $this->gmail->getMessage($messageId);
            $row = $this->buildRow($mail);

            if ($dryRun) {
                $log && $log(json_encode(array_diff_key($row, ['raw' => 1]), JSON_UNESCAPED_UNICODE));
                continue;
            }
            $txnId = $this->reconcile->store($row);
            if (!$txnId) {
                $stats['skipped']++;
                continue;
            }
            $stats['stored']++;
            if ((int) $row['status'] === BankReconcileService::STATUS_NEW) {
                $result = $this->reconcile->autoReconcile($txnId);
                $stats[$result['status'] === 1 ? 'matched' : 'review']++;
                Log::info('[bank-reconcile] txn #' . $txnId . ': ' . $result['message']);
            }
        }

        return $stats;
    }

    private function query(): string
    {
        $senders = implode(' OR ', config('payment.mbbank.senders'));
        return 'from:(' . $senders . ') newer_than:' . config('payment.gmail.lookback_days', 3) . 'd';
    }

    /**
     * Dựng dòng bank_transactions; email bất thường được lưu với trạng thái phù hợp để không đọc lại
     */
    private function buildRow(array $mail): array
    {
        $row = [
            'source' => 'email',
            'message_id' => $mail['id'],
            'amount' => 0,
            'raw' => mb_substr("From: {$mail['from']}\nSubject: {$mail['subject']}\n\n{$mail['text']}", 0, 60000),
            'status' => BankReconcileService::STATUS_NEW,
            'transacted_at' => $mail['internal_date'] ? date('Y-m-d H:i:s', (int) ($mail['internal_date'] / 1000)) : null,
        ];

        if (!$this->parser->isAuthentic($mail)) {
            return array_merge($row, ['status' => BankReconcileService::STATUS_IGNORED,
                'match_note' => 'Email không xác thực được là của MBBank (From/DKIM) – nghi giả mạo, không xử lý.']);
        }
        $data = $this->parser->parse($mail);
        if (!$data) {
            return array_merge($row, ['status' => BankReconcileService::STATUS_REVIEW,
                'match_note' => 'Không đọc được số tiền trong email, cần kiểm tra thủ công.']);
        }

        $row = array_merge($row, [
            'amount' => $data['direction'] * $data['amount'],
            'content' => $data['content'],
            'bank_ref' => $data['bank_ref'],
            'transacted_at' => $data['transacted_at'] ?: $row['transacted_at'],
            'bank_account_id' => $this->matchAccount($data['account_no']),
        ]);
        if ($data['direction'] < 0) {
            return array_merge($row, ['status' => BankReconcileService::STATUS_IGNORED, 'match_note' => 'Giao dịch ghi nợ (tiền ra).']);
        }
        if ($data['account_no'] && !$row['bank_account_id']) {
            return array_merge($row, ['status' => BankReconcileService::STATUS_IGNORED,
                'match_note' => 'Tài khoản ' . $data['account_no'] . ' không phải tài khoản nhận học phí.']);
        }

        return $row;
    }

    /**
     * Khớp số tài khoản (có thể bị che dạng xxxx1234) với bank_accounts
     */
    private function matchAccount(?string $accountNo): ?int
    {
        if (!$accountNo) {
            return null;
        }
        $tail = substr(preg_replace('/\D/', '', $accountNo), -4);
        foreach (u::query('SELECT id, account_no FROM bank_accounts WHERE status = 1') as $acc) {
            if ($tail !== '' && substr($acc->account_no, -4) === $tail) {
                return (int) $acc->id;
            }
        }
        return null;
    }
}
