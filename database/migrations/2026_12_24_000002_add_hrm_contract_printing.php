<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** HRM – in hợp đồng lao động theo chức danh, theo dõi ký; kèm phòng ban + chức danh theo bộ mẫu HĐLĐ STEMKey */
class AddHrmContractPrinting extends Migration
{
    /** phòng ban => [chức danh => mã phụ lục (App\Services\HrmContractPrint::TEMPLATES)] */
    const CATALOG = [
        'Ban quản lý trung tâm' => ['Quản lý trung tâm' => 'center_manager'],
        'Phòng Tuyển sinh' => ['Chuyên viên tư vấn tuyển sinh' => 'sale', 'Trưởng nhóm tư vấn tuyển sinh' => 'sale_leader'],
        'Phòng Đào tạo' => ['Giáo viên' => 'teacher', 'Trưởng nhóm giáo viên' => 'teacher_leader'],
        'Phòng Chăm sóc khách hàng' => ['Chăm sóc khách hàng' => 'cs', 'Trưởng nhóm chăm sóc khách hàng' => 'cs_leader'],
        'Phòng Marketing' => ['Marketing' => 'marketing'],
    ];

    const CONTRACT_COLUMNS = ['sign_status', 'contract_date', 'signed_date', 'printed_at', 'annex_template', 'annex_number', 'annex_date',
        'work_location', 'signer_name', 'signer_position', 'salary_data'];

    public function up()
    {
        if (!Schema::hasColumn('hrm_job_titles', 'contract_template')) {
            Schema::table('hrm_job_titles', function (Blueprint $table) {
                $table->integer('department_id')->nullable();
                $table->string('contract_template', 30)->nullable();
            });
        }

        // Đại diện công ty ký + địa điểm làm việc; branch_id = 0 là mặc định chung
        if (!Schema::hasTable('hrm_contract_signers')) {
            Schema::create('hrm_contract_signers', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('branch_id')->default(0)->unique();
                $table->string('signer_name')->nullable();
                $table->string('signer_position')->nullable();
                $table->string('work_location', 500)->nullable();
                $table->integer('updator_id')->nullable();
                $table->timestamps();
            });
        }

        // Nội dung đã in, để sửa hồ sơ / đổi mẫu sau này không làm đổi hợp đồng cũ
        if (!Schema::hasTable('hrm_contract_prints')) {
            Schema::create('hrm_contract_prints', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('contract_id')->index();
                $table->mediumText('content');
                $table->integer('creator_id')->nullable();
                $table->dateTime('created_at')->nullable();
            });
        }

        $now = date('Y-m-d H:i:s');
        foreach (self::CATALOG as $department => $titles) {
            $d = DB::table('hrm_departments')->where('name', $department)->first();
            $departmentId = $d ? $d->id : DB::table('hrm_departments')->insertGetId([
                'name' => $department, 'status' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($titles as $title => $template) {
                $t = DB::table('hrm_job_titles')->where('name', $title)->first();
                $link = ['department_id' => $departmentId, 'contract_template' => $template, 'updated_at' => $now];
                if ($t) DB::table('hrm_job_titles')->where('id', $t->id)->whereNull('contract_template')->update($link);
                else DB::table('hrm_job_titles')->insert(['name' => $title, 'status' => 1, 'created_at' => $now] + $link);
            }
        }

        // Tạo sau cùng: HrmAccess::ready() dựa vào cột sign_status
        if (!Schema::hasColumn('hrm_contracts', 'sign_status')) {
            Schema::table('hrm_contracts', function (Blueprint $table) {
                $table->string('sign_status', 20)->default('draft')->index(); // draft: nháp, waiting: đã in chờ ký, signed: đã ký
                $table->date('contract_date')->nullable();
                $table->date('signed_date')->nullable();
                $table->dateTime('printed_at')->nullable();
                $table->string('annex_template', 30)->nullable();
                $table->string('annex_number', 100)->nullable();
                $table->date('annex_date')->nullable();
                $table->string('work_location', 500)->nullable();
                $table->string('signer_name')->nullable();
                $table->string('signer_position')->nullable();
                $table->text('salary_data')->nullable(); // JSON: compliance_salary, hour_rate, kpi_salary
            });
            // Hợp đồng nhập trước đây đã có bản scan → coi như đã ký
            DB::statement("UPDATE hrm_contracts SET sign_status = 'signed', signed_date = start_date WHERE id IN
                (SELECT contract_id FROM hrm_employee_documents WHERE contract_id IS NOT NULL AND deleted_at IS NULL)");
        }
    }

    public function down()
    {
        // Giữ lại phòng ban / chức danh vì có thể đã gắn vào hồ sơ nhân sự
        Schema::dropIfExists('hrm_contract_prints');
        Schema::dropIfExists('hrm_contract_signers');
        Schema::table('hrm_contracts', function (Blueprint $table) {
            $table->dropColumn(self::CONTRACT_COLUMNS);
        });
        Schema::table('hrm_job_titles', function (Blueprint $table) {
            $table->dropColumn(['department_id', 'contract_template']);
        });
    }
}
