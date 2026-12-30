<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHrmHolidaysTable extends Migration
{
    /**
     * Ngày nghỉ lễ / ngày làm online toàn công ty của NHÂN SỰ
     * (khác public_holiday: lịch nghỉ của lớp học).
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('hrm_holidays')) {
            return;
        }
        Schema::create('hrm_holidays', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('type', 10)->default('off')->comment('off: nghỉ lễ, online: làm online toàn công ty');
            $table->string('employee_types', 50)->default('fulltime,ctv')->comment('Loại nhân sự áp dụng, cách nhau dấu phẩy');
            $table->string('note')->nullable();
            $table->tinyInteger('status')->default(1)->comment('1: áp dụng, 0: tạm dừng');
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->unsignedBigInteger('updated_by')->nullable()->index();
            $table->timestamps();
            $table->index(['start_date', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hrm_holidays');
    }
}
