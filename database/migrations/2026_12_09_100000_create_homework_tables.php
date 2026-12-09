<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Module Bài tập về nhà (Homework) + chấm AI cho TOEIC Speaking (product 28) / Writing (product 29).
 * File media lưu trên Cloudflare R2 (disk `r2`), DB chỉ giữ object key.
 */
class CreateHomeworkTables extends Migration
{
    public function up()
    {
        // Giáo trình bài tập theo sản phẩm (VD: HOMEWORK SPEAKING – 19 buổi)
        Schema::create('hw_curriculums', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('product_id')->unsigned()->index();
            $table->string('skill', 20)->index(); // speaking | writing
            $table->string('title', 255);
            $table->longText('instruction')->nullable(); // Hướng dẫn làm bài chung (markdown/html)
            $table->tinyInteger('status')->default(1);
            $table->integer('creator_id')->unsigned()->nullable();
            $table->integer('updator_id')->unsigned()->nullable();
            $table->timestamps();
        });

        // Từng buổi trong giáo trình (Buổi 1..N)
        Schema::create('hw_lessons', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('curriculum_id')->unsigned()->index();
            $table->integer('lesson_no')->unsigned();
            $table->string('title', 255)->nullable();
            $table->string('parts', 100)->nullable(); // VD: "Part 4", "Q1-Q5"
            $table->longText('content')->nullable(); // Ghi chú/hướng dẫn riêng của buổi
            $table->string('playlist_url', 500)->nullable();
            $table->string('test_video_url', 500)->nullable();
            $table->string('sample_video_url', 500)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->integer('creator_id')->unsigned()->nullable();
            $table->integer('updator_id')->unsigned()->nullable();
            $table->timestamps();
            $table->unique(['curriculum_id', 'lesson_no']);
        });

        // Câu hỏi của buổi (nhập tay hoặc AI trích từ video TEST/SAMPLE)
        Schema::create('hw_questions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('lesson_id')->unsigned()->index();
            $table->tinyInteger('part_no')->unsigned()->nullable();
            $table->tinyInteger('question_no')->unsigned()->nullable();
            $table->string('question_type', 50)->nullable();
            $table->text('prompt_text')->nullable();
            $table->string('image_key', 500)->nullable(); // R2 key ảnh đề (Writing)
            $table->string('keywords', 255)->nullable();
            $table->text('sample_answer')->nullable();
            $table->integer('video_offset')->unsigned()->nullable(); // giây trong video TEST
            $table->smallInteger('prep_seconds')->unsigned()->nullable();
            $table->smallInteger('response_seconds')->unsigned()->nullable();
            $table->tinyInteger('max_score')->unsigned()->default(3);
            $table->text('rubric_json')->nullable();
            $table->string('source', 20)->default('manual'); // manual | ai
            $table->timestamps();
        });

        // Giao bài: buổi N của giáo trình cho 1 lớp
        Schema::create('hw_assignments', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('class_id')->unsigned()->index();
            $table->integer('lesson_id')->unsigned()->index();
            $table->integer('schedule_id')->unsigned()->nullable()->index();
            $table->string('title', 255)->nullable();
            $table->dateTime('open_at')->nullable();
            $table->dateTime('deadline_at')->nullable(); // Tạm thời nhập tay
            $table->tinyInteger('status')->default(1);
            $table->integer('creator_id')->unsigned()->nullable();
            $table->integer('updator_id')->unsigned()->nullable();
            $table->timestamps();
            $table->unique(['class_id', 'lesson_id']);
        });

        // Link riêng của học viên (không cần đăng nhập): xem các buổi, nộp bài, xem nhận xét
        Schema::create('hw_student_links', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('student_id')->unsigned()->index();
            $table->integer('class_id')->unsigned()->index();
            $table->char('token', 64)->unique();
            $table->dateTime('expired_at')->nullable();
            $table->dateTime('last_accessed_at')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->integer('creator_id')->unsigned()->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'class_id']);
        });

        // Bài nộp (1 học viên / 1 bài giao; nộp lại được khi chưa duyệt)
        Schema::create('hw_submissions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('assignment_id')->unsigned()->index();
            $table->integer('student_id')->unsigned()->index();
            $table->integer('class_id')->unsigned()->index();
            // submitted | ai_grading | ai_done | ai_failed | reviewed
            $table->string('status', 20)->default('submitted')->index();
            $table->string('media_key', 500)->nullable();
            $table->string('media_mime', 100)->nullable();
            $table->bigInteger('media_size')->unsigned()->nullable();
            $table->integer('media_duration')->unsigned()->nullable();
            $table->longText('text_content')->nullable(); // Bài Writing
            $table->dateTime('viewed_test_at')->nullable();
            $table->dateTime('viewed_sample_at')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->decimal('ai_total_score', 6, 2)->nullable();
            $table->decimal('final_total_score', 6, 2)->nullable();
            $table->text('teacher_comment')->nullable();
            $table->integer('reviewer_id')->unsigned()->nullable()->index();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id']);
        });

        // Nhận xét theo từng câu (AI nháp + giáo viên sửa)
        Schema::create('hw_answers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('submission_id')->unsigned()->index();
            $table->integer('question_id')->unsigned()->nullable()->index();
            $table->tinyInteger('part_no')->unsigned()->nullable();
            $table->tinyInteger('question_no')->unsigned()->nullable();
            $table->text('answer_text')->nullable(); // transcript / câu trả lời
            $table->integer('media_offset_start')->unsigned()->nullable();
            $table->integer('media_offset_end')->unsigned()->nullable();
            $table->decimal('ai_score', 4, 1)->nullable();
            $table->text('ai_feedback')->nullable(); // JSON
            $table->decimal('teacher_score', 4, 1)->nullable();
            $table->text('teacher_comment')->nullable();
            $table->timestamps();
        });

        // Log gọi AI (chấm bài / trích đề) để theo dõi chi phí & lỗi
        Schema::create('hw_ai_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('submission_id')->unsigned()->nullable()->index();
            $table->integer('lesson_id')->unsigned()->nullable()->index();
            $table->string('task', 30); // grade | extract_questions
            $table->string('model', 100)->nullable();
            $table->integer('prompt_tokens')->unsigned()->nullable();
            $table->integer('output_tokens')->unsigned()->nullable();
            $table->integer('duration_ms')->unsigned()->nullable();
            $table->tinyInteger('status')->default(1); // 1 ok, 0 lỗi
            $table->text('error')->nullable();
            $table->longText('raw_response')->nullable();
            $table->integer('creator_id')->unsigned()->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('hw_ai_logs');
        Schema::dropIfExists('hw_answers');
        Schema::dropIfExists('hw_submissions');
        Schema::dropIfExists('hw_student_links');
        Schema::dropIfExists('hw_assignments');
        Schema::dropIfExists('hw_questions');
        Schema::dropIfExists('hw_lessons');
        Schema::dropIfExists('hw_curriculums');
    }
}
