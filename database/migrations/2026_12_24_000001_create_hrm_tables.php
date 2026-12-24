<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Module HRM – hồ sơ nhân sự (tên bảng giữ giống nhánh lapo để sau này port chấm công / nghỉ phép) */
class CreateHrmTables extends Migration
{
    const PERMISSIONS = [
        'hrm_employees' => 'Xem hồ sơ nhân sự',
        'hrm_manage' => 'Thêm / sửa / xoá hồ sơ nhân sự, phòng ban, chức danh',
        'hrm_salary' => 'Xem & sửa lương, tài khoản ngân hàng, bản scan hợp đồng lao động',
    ];

    public function up()
    {
        if (!Schema::hasTable('hrm_departments')) {
            Schema::create('hrm_departments', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('description', 500)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hrm_job_titles')) {
            Schema::create('hrm_job_titles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('description', 500)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hrm_employee_profiles')) {
            Schema::create('hrm_employee_profiles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('employee_code', 50)->nullable()->unique();
                // Tài khoản đăng nhập ERP (1 hồ sơ – 1 tài khoản, có thể trống)
                $table->unsignedBigInteger('user_id')->nullable()->unique();
                $table->string('full_name');
                $table->tinyInteger('gender')->nullable(); // 1: Nam, 2: Nữ, 3: Khác
                $table->date('dob')->nullable();
                $table->string('phone', 20)->nullable()->index();
                $table->string('email')->nullable();
                $table->string('id_card_number', 30)->nullable();
                $table->date('id_card_date')->nullable();
                $table->string('id_card_place')->nullable();
                $table->string('address', 500)->nullable();
                $table->string('current_address', 500)->nullable();
                $table->string('education')->nullable();
                $table->string('tax_code', 30)->nullable();
                $table->string('insurance_number', 30)->nullable();
                $table->string('emergency_contact_name')->nullable();
                $table->string('emergency_contact_phone', 20)->nullable();
                $table->string('emergency_contact_relation', 100)->nullable();

                $table->integer('branch_id')->nullable()->index(); // NULL = khối văn phòng (chỉ admin thấy)
                $table->integer('department_id')->nullable()->index();
                $table->integer('job_title_id')->nullable()->index();
                $table->string('employee_type', 20)->default('fulltime');
                $table->string('work_status', 20)->default('working')->index();
                $table->date('start_date')->nullable();
                $table->date('probation_start_date')->nullable();
                $table->date('probation_end_date')->nullable();
                $table->date('resigned_date')->nullable();
                $table->string('resigned_reason', 500)->nullable();

                $table->bigInteger('base_salary')->nullable();
                $table->string('bank_account', 50)->nullable();
                $table->string('bank_name')->nullable();

                // Checklist giấy tờ: mảng JSON mã giấy tờ đã nộp (HrmAccess::DOC_TYPES)
                $table->text('received_docs')->nullable();
                $table->integer('missing_count')->default(0);
                $table->text('note')->nullable();

                $table->integer('creator_id')->nullable();
                $table->integer('updator_id')->nullable();
                $table->timestamps();
                $table->dateTime('deleted_at')->nullable();
            });
        }

        if (!Schema::hasTable('hrm_contracts')) {
            Schema::create('hrm_contracts', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('employee_id')->index();
                $table->string('contract_number', 100)->nullable()->index();
                $table->string('contract_type', 30);
                $table->date('start_date');
                $table->date('end_date')->nullable()->index(); // NULL = không xác định thời hạn
                $table->bigInteger('basic_salary')->nullable();
                $table->tinyInteger('status')->default(1); // 1: hiệu lực, 0: đã chấm dứt
                $table->string('note', 500)->nullable();
                $table->integer('creator_id')->nullable();
                $table->integer('updator_id')->nullable();
                $table->timestamps();
                $table->dateTime('deleted_at')->nullable();
            });
        }

        if (!Schema::hasTable('hrm_employee_documents')) {
            Schema::create('hrm_employee_documents', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('employee_id')->index();
                $table->integer('contract_id')->nullable()->index();
                $table->string('document_type', 30);
                $table->string('title');
                $table->string('file_name');
                $table->string('file_path'); // tương đối trong storage/app, KHÔNG nằm trong public
                $table->integer('file_size')->default(0);
                $table->date('expiry_date')->nullable();
                $table->integer('creator_id')->nullable();
                $table->timestamps();
                $table->dateTime('deleted_at')->nullable();
            });
        }

        if (!Schema::hasTable('hrm_employment_history')) {
            Schema::create('hrm_employment_history', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('employee_id')->index();
                $table->string('type', 30);
                $table->string('from_value')->nullable();
                $table->string('to_value')->nullable();
                $table->date('effective_date');
                $table->string('note', 500)->nullable();
                $table->integer('creator_id')->nullable();
                $table->timestamps();
            });
        }

        $group = DB::table('permission_groups')->where('name', 'HRM')->first();
        $groupId = $group ? $group->id : DB::table('permission_groups')->insertGetId([
            'name' => 'HRM', 'description' => 'Nhân sự (HRM)', 'status' => 1, 'display_order' => 9,
        ]);

        $order = 0;
        foreach (self::PERMISSIONS as $name => $description) {
            $order++;
            $perm = DB::table('permissions')->where('name', $name)->first();
            $permId = $perm ? $perm->id : DB::table('permissions')->insertGetId([
                'name' => $name, 'description' => $description, 'group_id' => $groupId,
                'display_order' => $order, 'status' => 1,
            ]);
            // Mặc định chỉ Admin; vai trò khác cấp ở Cấu hình > Chức vụ, phân quyền
            $key = ['role_id' => 999999, 'permission_id' => $permId];
            if (!DB::table('permission_has_role')->where($key)->exists()) {
                DB::table('permission_has_role')->insert($key);
            }
        }
    }

    public function down()
    {
        $ids = DB::table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->pluck('id')->all();
        DB::table('permission_has_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        DB::table('permission_groups')->where('name', 'HRM')->delete();
        foreach (['hrm_employment_history', 'hrm_employee_documents', 'hrm_contracts', 'hrm_employee_profiles', 'hrm_job_titles', 'hrm_departments'] as $t) {
            Schema::dropIfExists($t);
        }
    }
}
