<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI gợi ý chấm bài (Gemini) + thống kê lượt gọi AI để tính tiền theo bài (TEXT / VIDEO)
 */
class AddAiGradingToHomework extends Migration
{
    public function up()
    {
        // Kết quả AI theo từng câu (Writing)
        Schema::table('hw_answers', function (Blueprint $table) {
            $table->string('ai_status', 20)->nullable()->after('ai_feedback'); // processing | done | error
            $table->char('ai_hash', 64)->nullable()->after('ai_status');
            $table->string('ai_model', 100)->nullable()->after('ai_hash');
            $table->text('ai_upgrade')->nullable()->after('ai_model'); // JSON bài nâng band
            $table->dateTime('ai_graded_at')->nullable()->after('ai_upgrade');
        });

        // Kết quả AI cả bài (Speaking: phân tích video/audio)
        Schema::table('hw_submissions', function (Blueprint $table) {
            $table->string('ai_status', 20)->nullable()->after('final_total_score');
            $table->char('ai_hash', 64)->nullable()->after('ai_status');
            $table->string('ai_model', 100)->nullable()->after('ai_hash');
            $table->longText('ai_feedback')->nullable()->after('ai_model');
            $table->text('ai_error')->nullable()->after('ai_feedback');
            $table->dateTime('ai_graded_at')->nullable()->after('ai_error');
        });

        // Mỗi lần gọi AI = 1 dòng; billable=1 mới tính tiền khách
        Schema::create('hw_ai_usages', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('submission_id')->unsigned()->nullable()->index();
            $table->integer('class_id')->unsigned()->nullable()->index();
            $table->integer('branch_id')->unsigned()->nullable()->index();
            $table->integer('student_id')->unsigned()->nullable()->index();
            $table->integer('lesson_id')->unsigned()->nullable()->index();
            $table->string('billing_type', 10)->index(); // text | video
            $table->string('action', 30); // grade | upgrade_band
            $table->text('question_ids')->nullable(); // JSON
            $table->integer('media_seconds')->unsigned()->nullable();
            $table->integer('input_tokens')->unsigned()->default(0);
            $table->integer('output_tokens')->unsigned()->default(0);
            $table->integer('audio_tokens')->unsigned()->default(0);
            $table->string('provider', 20)->default('gemini');
            $table->string('model', 100)->nullable();
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->tinyInteger('billable')->default(0)->index();
            $table->tinyInteger('unit_count')->unsigned()->default(0);
            $table->char('content_hash', 64)->nullable()->index();
            $table->string('status', 20)->default('ok'); // ok | error
            $table->text('error')->nullable();
            $table->integer('triggered_by')->unsigned()->nullable()->index();
            $table->timestamps();
            $table->index(['billing_type', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('hw_ai_usages');
        Schema::table('hw_submissions', function (Blueprint $table) {
            $table->dropColumn(['ai_status', 'ai_hash', 'ai_model', 'ai_feedback', 'ai_error', 'ai_graded_at']);
        });
        Schema::table('hw_answers', function (Blueprint $table) {
            $table->dropColumn(['ai_status', 'ai_hash', 'ai_model', 'ai_upgrade', 'ai_graded_at']);
        });
    }
}
