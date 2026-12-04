<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ảnh buổi học gắn vào phiếu nhận xét tuần (lesson_reports) → hiển thị cùng link nhận xét gửi phụ huynh.
 * File lưu ở public/static/upload/lesson-reports/{Ym}/ (đã nén phía trình duyệt + nén lại phía server nếu GD hỗ trợ).
 */
class CreateLessonReportImagesTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('lesson_report_images')) {
            return;
        }
        Schema::create('lesson_report_images', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('lesson_report_id')->index();
            $table->integer('schedule_id')->nullable()->comment('Buổi học trong tuần mà ảnh thuộc về');
            $table->string('path', 255);
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->integer('size')->nullable()->comment('bytes');
            $table->integer('sort')->default(0);
            $table->integer('creator_id')->nullable();
            $table->tinyInteger('status')->default(1)->comment('1 = hiện, 0 = đã xoá');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('lesson_report_images');
    }
}
