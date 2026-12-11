<?php

namespace App\Services\Homework\Ai;

use Illuminate\Support\Facades\DB;

/**
 * Bảng giá Bài tập về nhà: gói trọn gói (đã gồm lưu trữ) + lượt AI vượt gói.
 * Dùng chung cho trang Hướng dẫn (bảng giá) và Thống kê AI (thành tiền tháng).
 */
class HomeworkPricingService
{
    public function packages(): array
    {
        return config('homework.ai.pricing.packages');
    }

    public function package(?string $code): array
    {
        foreach ($this->packages() as $p) {
            if ($p['code'] === $code) {
                return $p;
            }
        }
        return $this->packages()[0];
    }

    public function activePackage(): array
    {
        return $this->package(config('homework.ai.pricing.active_package'));
    }

    /**
     * Thành tiền 1 tháng với 1 gói: giá trọn gói + lượt vượt × đơn giá lẻ
     */
    public function bill(array $package, int $text, int $video): array
    {
        $overText = max(0, $text - $package['text']);
        $overVideo = max(0, $video - $package['video']);
        $overVnd = $overText * (int) config('homework.ai.price_text_vnd') + $overVideo * (int) config('homework.ai.price_video_vnd');
        return [
            'code' => $package['code'], 'name' => $package['name'],
            'included' => ['text' => $package['text'], 'video' => $package['video']],
            'used' => ['text' => $text, 'video' => $video],
            'over' => ['text' => $overText, 'video' => $overVideo, 'vnd' => $overVnd],
            'total_vnd' => $package['total_vnd'] + $overVnd,
        ];
    }

    /**
     * Gói có tổng tiền thấp nhất cho số lượt đã dùng
     */
    public function cheapest(int $text, int $video): array
    {
        $best = null;
        foreach ($this->packages() as $p) {
            $bill = $this->bill($p, $text, $video);
            if (!$best || $bill['total_vnd'] < $best['total_vnd']) {
                $best = $bill;
            }
        }
        return $best;
    }

    /**
     * Lượt AI tính tiền trong tháng (YYYY-MM)
     */
    public function usage(string $month): array
    {
        $rows = DB::select('SELECT billing_type, SUM(unit_count) AS units FROM hw_ai_usages
            WHERE billable = 1 AND created_at >= ? AND created_at < ? GROUP BY billing_type',
            [$month . '-01 00:00:00', date('Y-m-01 00:00:00', strtotime($month . '-01 +1 month'))]);
        $out = ['text' => 0, 'video' => 0];
        foreach ($rows as $r) {
            $out[$r->billing_type] = (int) $r->units;
        }
        return $out;
    }

    /**
     * Số học viên đang học lớp Speaking / Writing (hợp đồng hiệu lực, lớp chưa kết thúc)
     */
    public function students(): array
    {
        $rows = DB::select("SELECT c.product_id, COUNT(DISTINCT ct.student_id) AS n FROM classes c
            JOIN contracts ct ON ct.class_id = c.id AND ct.status IN (1, 6)
            WHERE c.product_id IN (?, ?) AND (c.cls_enddate IS NULL OR c.cls_enddate >= CURDATE())
            GROUP BY c.product_id", [config('homework.products.speaking'), config('homework.products.writing')]);
        $out = ['speaking' => 0, 'writing' => 0];
        foreach ($rows as $r) {
            $out[(int) $r->product_id === (int) config('homework.products.speaking') ? 'speaking' : 'writing'] = (int) $r->n;
        }
        return $out;
    }

    /**
     * Dung lượng video đã lưu (ước tính theo số bài nộp có file × dung lượng TB) và thời gian còn đủ chỗ
     */
    public function storageEstimate(int $speakingStudents): array
    {
        $s = config('homework.ai.pricing.storage');
        $files = (int) DB::selectOne("SELECT COUNT(*) AS n FROM hw_submissions WHERE media_key IS NOT NULL AND media_key <> ''")->n;
        $perMonthGb = round($speakingStudents * 4.33 * $s['avg_video_mb'] / 1024, 1); // 1 video / học viên / tuần
        $usedGb = round($files * $s['avg_video_mb'] / 1024, 1);
        return [
            'files' => $files,
            'used_gb' => $usedGb,
            'per_month_gb' => $perMonthGb,
            'months_left' => $perMonthGb > 0 ? (int) floor(($s['capacity_gb'] - $usedGb) / $perMonthGb) : null,
        ];
    }
}
