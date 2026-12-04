<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chăm sóc học sinh SAU khi nhập học (LMS Học sinh – tác vụ của Sale).
 * Tách riêng khỏi crm_customer_care (chăm sóc trước khi mua) để theo dõi tần suất Sale chăm sóc KH đã đăng ký.
 * Lịch hẹn chăm sóc của học sinh = next_care_date của bản ghi mới nhất.
 */
class CreateLmsStudentCaresTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('lms_student_cares')) {
            return;
        }
        Schema::create('lms_student_cares', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('student_id')->index();
            $table->integer('contract_id')->nullable()->index()->comment('Hợp đồng hiện tại lúc chăm sóc');
            $table->integer('parent_id')->nullable()->comment('crm_parents.id liên kết (tham khảo)');
            $table->integer('branch_id')->nullable()->index();
            $table->dateTime('care_date')->index();
            $table->integer('method_id')->nullable()->comment('crm_contact_methods.id');
            $table->text('note')->nullable();
            $table->dateTime('next_care_date')->nullable()->comment('Lịch hẹn chăm sóc lần sau');
            $table->integer('creator_id')->nullable()->index();
            $table->tinyInteger('status')->default(1)->comment('1 = hiệu lực, 0 = đã xoá');
            $table->timestamps();
            $table->index(['student_id', 'status', 'care_date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('lms_student_cares');
    }
}
