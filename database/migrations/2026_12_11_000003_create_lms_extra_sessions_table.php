<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLmsExtraSessionsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('lms_extra_sessions')) {
            Schema::create('lms_extra_sessions', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('branch_id')->index();
                $table->integer('student_id')->index();
                $table->integer('teacher_id')->nullable()->index();
                $table->date('session_date')->index();
                // 1: Đi học, 2: Nghỉ
                $table->tinyInteger('attendance_status')->default(1);
                $table->string('note', 500)->nullable();
                $table->integer('creator_id');
                $table->integer('updator_id')->nullable();
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('lms_extra_sessions');
    }
}
