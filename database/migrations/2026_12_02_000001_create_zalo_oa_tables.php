<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tích hợp Zalo OA (chỉ hoạt động khi .env có ZALO_APP_ID + ZALO_APP_SECRET).
 * - zalo_settings     : key-value (token OA mã hoá, thông tin OA, mẫu tin, ZNS...)
 * - zalo_followers    : người dùng Zalo quan tâm/nhắn OA ↔ phụ huynh (crm_parents) + nhân viên phụ trách
 * - zalo_link_codes   : mã liên kết của phụ huynh (PH gửi mã vào OA để tự liên kết)
 * - zalo_messages     : nhật ký tin nhắn vào/ra (OA, ZNS) – lịch sử hội thoại thuộc về trung tâm
 * - zalo_members      : phân quyền OA cho người dùng (1 = nhân viên OA, 2 = quản trị OA)
 * - zalo_handovers    : lịch sử bàn giao hội thoại/phụ huynh khi nhân viên nghỉ
 */
class CreateZaloOaTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('zalo_settings')) {
            Schema::create('zalo_settings', function (Blueprint $t) {
                $t->string('key', 64)->primary();
                $t->text('value')->nullable();
                $t->unsignedInteger('updator_id')->nullable();
                $t->dateTime('updated_at')->nullable();
            });
        }

        if (!Schema::hasTable('zalo_followers')) {
            Schema::create('zalo_followers', function (Blueprint $t) {
                $t->increments('id');
                $t->string('zalo_user_id', 64)->unique();
                $t->string('display_name', 255)->nullable();
                $t->string('avatar', 500)->nullable();
                $t->string('phone', 20)->nullable()->comment('SĐT phụ huynh chia sẻ cho OA (đã chuẩn hoá 0xxxxxxxxx)');
                $t->tinyInteger('is_follower')->default(1);
                $t->unsignedInteger('parent_id')->nullable()->index()->comment('crm_parents.id đã liên kết');
                $t->string('link_method', 20)->nullable()->comment('code | shared_phone | manual');
                $t->dateTime('linked_at')->nullable();
                $t->unsignedInteger('linked_by')->nullable();
                $t->string('suggest_phone', 20)->nullable()->comment('SĐT PH tự nhập trong tin nhắn – chờ nhân viên xác nhận');
                $t->unsignedInteger('owner_user_id')->nullable()->index()->comment('Nhân viên phụ trách hội thoại');
                $t->unsignedInteger('unread')->default(0);
                $t->string('last_message', 500)->nullable();
                $t->dateTime('last_message_at')->nullable();
                $t->dateTime('last_user_message_at')->nullable()->comment('Lần cuối PH nhắn/tương tác → khung gửi tin tư vấn');
                $t->dateTime('created_at')->nullable();
                $t->dateTime('updated_at')->nullable();
            });
        }

        if (!Schema::hasTable('zalo_link_codes')) {
            Schema::create('zalo_link_codes', function (Blueprint $t) {
                $t->unsignedInteger('parent_id')->primary();
                $t->string('code', 12)->unique();
                $t->unsignedInteger('creator_id')->nullable();
                $t->dateTime('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('zalo_messages')) {
            Schema::create('zalo_messages', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('follower_id')->nullable()->index();
                $t->tinyInteger('direction')->default(2)->comment('1 = PH gửi vào OA, 2 = OA gửi ra');
                $t->string('channel', 10)->default('oa')->comment('oa | zns');
                $t->string('msg_type', 30)->nullable()->comment('text, image, link, sticker, file, request_info, event...');
                $t->text('content')->nullable();
                $t->string('phone', 20)->nullable();
                $t->string('template_id', 30)->nullable();
                $t->string('ref_type', 30)->nullable()->comment('lesson_report, link, ...');
                $t->unsignedInteger('ref_id')->nullable();
                $t->unsignedInteger('student_id')->nullable();
                $t->string('zalo_msg_id', 100)->nullable();
                $t->tinyInteger('status')->default(1)->comment('0 chờ, 1 thành công, 2 lỗi');
                $t->string('error', 500)->nullable();
                $t->unsignedInteger('sent_by')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->index(['ref_type', 'ref_id']);
            });
        }

        if (!Schema::hasTable('zalo_members')) {
            Schema::create('zalo_members', function (Blueprint $t) {
                $t->unsignedInteger('user_id')->primary();
                $t->tinyInteger('oa_role')->default(1)->comment('1 = nhân viên OA, 2 = quản trị OA');
                $t->tinyInteger('status')->default(1);
                $t->unsignedInteger('granted_by')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->dateTime('updated_at')->nullable();
            });
        }

        if (!Schema::hasTable('zalo_handovers')) {
            Schema::create('zalo_handovers', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('from_user_id');
                $t->unsignedInteger('to_user_id');
                $t->unsignedInteger('follower_count')->default(0);
                $t->tinyInteger('revoked_from')->default(0);
                $t->string('note', 500)->nullable();
                $t->unsignedInteger('creator_id')->nullable();
                $t->dateTime('created_at')->nullable();
            });
        }
    }

    public function down()
    {
        foreach (['zalo_handovers', 'zalo_members', 'zalo_messages', 'zalo_link_codes', 'zalo_followers', 'zalo_settings'] as $tb) {
            Schema::dropIfExists($tb);
        }
    }
}
