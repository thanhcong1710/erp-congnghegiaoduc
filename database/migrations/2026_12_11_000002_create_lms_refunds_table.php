<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateLmsRefundsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('lms_refunds')) {
            Schema::create('lms_refunds', function (Blueprint $table) {
                $table->increments('id');
                $table->string('code', 30)->nullable()->index();
                $table->integer('branch_id')->index();
                $table->integer('student_id')->index();
                $table->integer('contract_id')->index();
                $table->integer('product_id')->nullable();
                $table->integer('class_id')->nullable();
                // 1: Nghỉ học không hoàn phí, 2: Nghỉ học & hoàn phí
                $table->tinyInteger('type')->default(2);
                $table->date('withdraw_date');
                $table->bigInteger('refund_amount')->default(0);
                $table->text('reason')->nullable();
                $table->integer('done_sessions')->default(0);
                $table->integer('left_sessions')->default(0);
                $table->bigInteger('total_charged')->default(0);
                // 1: Chờ duyệt, 2: Đã duyệt, 3: Từ chối
                $table->tinyInteger('status')->default(1)->index();
                $table->integer('creator_id');
                $table->integer('approver_id')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->string('approve_note', 500)->nullable();
                $table->dateTime('created_at')->nullable();
                $table->dateTime('updated_at')->nullable();
                $table->integer('updator_id')->nullable();
            });
        }

        // Quyền menu & tạo đề xuất Hoàn phí / Nghỉ học (nhóm LMS = 2)
        $permView = DB::table('permissions')->where('name', 'lms_refunds')->first();
        if ($permView) {
            DB::table('permissions')->where('id', $permView->id)->update([
                'description' => 'Hoàn phí / Nghỉ học',
                'group_id' => 2,
                'status' => 1,
            ]);
            $permViewId = $permView->id;
        } else {
            $permViewId = DB::table('permissions')->insertGetId([
                'name' => 'lms_refunds',
                'description' => 'Hoàn phí / Nghỉ học',
                'group_id' => 2,
                'display_order' => 16,
                'status' => 1,
            ]);
        }

        // Quyền phê duyệt Hoàn phí / Nghỉ học (nhóm Approve = 8)
        $permApprove = DB::table('permissions')->where('name', 'approve_refund')->first();
        if ($permApprove) {
            DB::table('permissions')->where('id', $permApprove->id)->update([
                'description' => 'Phê duyệt hoàn phí / nghỉ học',
                'group_id' => 8,
                'status' => 1,
            ]);
            $permApproveId = $permApprove->id;
        } else {
            $permApproveId = DB::table('permissions')->insertGetId([
                'name' => 'approve_refund',
                'description' => 'Phê duyệt hoàn phí / nghỉ học',
                'group_id' => 8,
                'display_order' => 3,
                'status' => 1,
            ]);
        }

        // Cấp quyền xem & tạo đề xuất: Admin (999999), GĐTT (686868), Kế toán (1000002), CSKH (55), Trưởng nhóm CSKH (56)
        foreach ([999999, 686868, 1000002, 55, 56] as $roleId) {
            if (!DB::table('permission_has_role')->where('role_id', $roleId)->where('permission_id', $permViewId)->exists()) {
                DB::table('permission_has_role')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permViewId,
                ]);
            }
        }

        // Cấp quyền phê duyệt: Admin (999999), GĐTT (686868), Kế toán (1000002)
        foreach ([999999, 686868, 1000002] as $roleId) {
            if (!DB::table('permission_has_role')->where('role_id', $roleId)->where('permission_id', $permApproveId)->exists()) {
                DB::table('permission_has_role')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permApproveId,
                ]);
            }
        }
    }

    public function down()
    {
        $permIds = DB::table('permissions')->whereIn('name', ['lms_refunds', 'approve_refund'])->pluck('id')->all();
        if (!empty($permIds)) {
            DB::table('permission_has_role')->whereIn('permission_id', $permIds)->delete();
            DB::table('permissions')->whereIn('id', $permIds)->delete();
        }
        Schema::dropIfExists('lms_refunds');
    }
}
