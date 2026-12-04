<?php

namespace App\Console\Commands;

use App\Services\LessonReportMedia;
use Illuminate\Console\Command;

/** Nén video buổi học (gọi nền sau khi tải lên xong) */
class ProcessLessonReportVideo extends Command
{
    protected $signature = 'lessonReports:processVideo {id : lesson_report_images.id}';

    protected $description = 'Nén video buổi học bằng ffmpeg (H.264 ≤ 1280px) và tạo ảnh bìa';

    public function handle()
    {
        $this->info(LessonReportMedia::processVideo((int)$this->argument('id')));
        return 0;
    }
}
