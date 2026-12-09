<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thứ tự hiển thị các mục trong đề (section/picture/email/essay) khi làm bài trên web
 */
class AddSortOrderToHwQuestionsTable extends Migration
{
    public function up()
    {
        Schema::table('hw_questions', function (Blueprint $table) {
            $table->integer('sort_order')->unsigned()->default(0)->after('lesson_id');
            $table->index(['lesson_id', 'sort_order']);
        });
    }

    public function down()
    {
        Schema::table('hw_questions', function (Blueprint $table) {
            $table->dropIndex(['lesson_id', 'sort_order']);
            $table->dropColumn('sort_order');
        });
    }
}
