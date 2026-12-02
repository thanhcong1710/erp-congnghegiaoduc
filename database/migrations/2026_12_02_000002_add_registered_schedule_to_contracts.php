<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lịch học đăng ký của hợp đồng (chọn khi nhập học), lưu chuỗi mã ca "T2-1,T7-2,CN-1"
 * (danh sách ca: resources/js/src/until/registeredSchedule.js).
 */
class AddRegisteredScheduleToContracts extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('contracts', 'registered_schedule')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->string('registered_schedule', 255)->nullable()->comment('Lịch học đăng ký: mã ca T2-1,T7-2,...');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('contracts', 'registered_schedule')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->dropColumn('registered_schedule');
            });
        }
    }
}
