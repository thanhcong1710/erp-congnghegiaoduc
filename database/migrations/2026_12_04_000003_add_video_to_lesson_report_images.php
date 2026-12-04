<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ảnh buổi học hỗ trợ thêm VIDEO: media_type image|video, ảnh bìa (poster), trạng thái đang nén (processing), thời lượng.
 * Video tải lên theo từng phần (chunk), server nén bằng ffmpeg (H.264 ≤ 1280px) ở tiến trình nền: php artisan lessonReports:processVideo {id}.
 */
class AddVideoToLessonReportImages extends Migration
{
    public function up()
    {
        Schema::table('lesson_report_images', function (Blueprint $table) {
            if (!Schema::hasColumn('lesson_report_images', 'media_type')) {
                $table->string('media_type', 10)->default('image')->after('schedule_id')->comment('image | video');
            }
            if (!Schema::hasColumn('lesson_report_images', 'poster')) {
                $table->string('poster', 255)->nullable()->after('path')->comment('Ảnh bìa video');
            }
            if (!Schema::hasColumn('lesson_report_images', 'duration')) {
                $table->integer('duration')->nullable()->after('height')->comment('Thời lượng video (giây)');
            }
            if (!Schema::hasColumn('lesson_report_images', 'processing')) {
                $table->tinyInteger('processing')->default(0)->after('size')->comment('1 = video đang nén');
            }
        });
    }

    public function down()
    {
        Schema::table('lesson_report_images', function (Blueprint $table) {
            foreach (['media_type', 'poster', 'duration', 'processing'] as $col) {
                if (Schema::hasColumn('lesson_report_images', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
}
