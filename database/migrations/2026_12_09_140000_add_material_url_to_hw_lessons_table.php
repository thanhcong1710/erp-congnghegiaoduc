<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link tài liệu đề bài của buổi (Writing: Google Docs/Drive đề bài)
 */
class AddMaterialUrlToHwLessonsTable extends Migration
{
    public function up()
    {
        Schema::table('hw_lessons', function (Blueprint $table) {
            $table->string('material_url', 500)->nullable()->after('sample_video_url');
        });
    }

    public function down()
    {
        Schema::table('hw_lessons', function (Blueprint $table) {
            $table->dropColumn('material_url');
        });
    }
}
