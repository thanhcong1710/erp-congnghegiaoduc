<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log đăng nhập + hoạt động theo ngày của người dùng (App\Services\UserActivity).
 * - user_login_logs: mỗi lần đăng nhập (thành công/thất bại), đổi vai trò, đăng xuất.
 * - user_activity_daily: 1 dòng / user / ngày – giờ vào đầu tiên, cuối cùng, số phút có thao tác
 *   (token JWT sống 7 ngày nên chỉ log đăng nhập sẽ thiếu người dùng hằng ngày).
 */
class CreateUserLoginLogsAndActivity extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('user_login_logs')) {
            Schema::create('user_login_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable()->index();
                $table->string('hrm_id', 100)->nullable();
                // login | login_failed | switch_role | logout
                $table->string('event', 20)->index();
                $table->integer('role_id')->nullable();
                $table->string('ip', 64)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->dateTime('created_at')->nullable()->index();
            });
        }
        if (!Schema::hasTable('user_activity_daily')) {
            Schema::create('user_activity_daily', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id');
                $table->date('activity_date')->index();
                $table->dateTime('first_at');
                $table->dateTime('last_at');
                // số phút (khác nhau) có gọi API trong ngày – ghi tối đa 1 lần/phút/user
                $table->integer('active_minutes')->default(1);
                $table->string('last_ip', 64)->nullable();
                $table->unique(['user_id', 'activity_date']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('user_activity_daily');
        Schema::dropIfExists('user_login_logs');
    }
}
