<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ghi log lịch học đăng ký: u::addLogContracts() chỉ copy các cột có trong log_contracts
 * → bổ sung cột tương ứng với contracts.registered_schedule (migration 2026_12_02_000002).
 */
class AddRegisteredScheduleToLogContracts extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('log_contracts', 'registered_schedule')) {
            Schema::table('log_contracts', function (Blueprint $table) {
                $table->string('registered_schedule', 255)->nullable()->comment('Lịch học đăng ký: mã ca T2-1,T7-2,...');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('log_contracts', 'registered_schedule')) {
            Schema::table('log_contracts', function (Blueprint $table) {
                $table->dropColumn('registered_schedule');
            });
        }
    }
}
