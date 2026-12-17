<?php

namespace App\Console\Commands;

use App\Services\Payment\BankMailFetcher;
use Illuminate\Console\Command;

/**
 * Đọc email biến động số dư MBBank (Gmail) → đối soát → tạo/duyệt phiếu thu
 */
class BankFetchTransactions extends Command
{
    protected $signature = 'bank:fetch-transactions {--dry-run : Chỉ đọc và in kết quả tách email, không ghi DB}';

    protected $description = 'Đọc email MBBank, khớp mã thanh toán và tự động tạo/duyệt phiếu thu';

    public function handle(BankMailFetcher $fetcher)
    {
        $stats = $fetcher->run((bool) $this->option('dry-run'), function ($line) {
            $this->line($line);
        });
        $this->info(json_encode($stats));

        return 0;
    }
}
