<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tối ưu AI chấm bài:
 * - hw_ai_usages: token được cache (giảm giá) + chế độ gọi (sync | batch)
 * - hw_ai_batches: lô chấm sẵn ban đêm (Gemini Batch API, rẻ hơn ~50%)
 * - hw_ai_feedbacks: giáo viên đánh giá ✓/✗ từng lỗi / điểm AI để đo & cải tiến
 */
class AddAiOptimizationsToHomework extends Migration
{
    public function up()
    {
        Schema::table('hw_ai_usages', function (Blueprint $table) {
            $table->integer('cached_tokens')->unsigned()->default(0)->after('audio_tokens');
            $table->string('mode', 10)->default('sync')->after('provider'); // sync | batch
        });

        Schema::create('hw_ai_batches', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 191)->nullable()->index(); // batches/xxx do Gemini trả về
            $table->string('model', 100);
            $table->string('status', 20)->default('pending')->index(); // pending | done | failed
            $table->integer('request_count')->unsigned()->default(0);
            $table->longText('key_map'); // JSON: key → {submission_id, answer_ids, type}
            $table->text('error')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hw_ai_feedbacks', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('submission_id')->unsigned()->index();
            $table->integer('answer_id')->unsigned()->index();
            $table->integer('question_id')->unsigned()->nullable()->index();
            $table->string('target', 10)->default('error'); // error | score
            $table->smallInteger('error_index')->default(-1); // -1 = đánh giá điểm
            $table->string('error_type', 20)->nullable(); // grammar | vocab | coherence | content | style | punct
            $table->text('item_text')->nullable(); // lỗi AI nêu (gốc → sửa) để đọc lại
            $table->tinyInteger('verdict'); // 1 = đúng, -1 = sai
            $table->string('prompt_version', 20)->nullable();
            $table->string('model', 100)->nullable();
            $table->integer('user_id')->unsigned()->nullable()->index();
            $table->timestamps();
            $table->unique(['answer_id', 'target', 'error_index', 'user_id'], 'hw_ai_feedbacks_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('hw_ai_feedbacks');
        Schema::dropIfExists('hw_ai_batches');
        Schema::table('hw_ai_usages', function (Blueprint $table) {
            $table->dropColumn(['cached_tokens', 'mode']);
        });
    }
}
