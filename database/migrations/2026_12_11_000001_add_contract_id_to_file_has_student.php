<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Văn bản đính kèm hợp đồng (phụ lục ký riêng, giấy tờ ngoài...) – 11/12/2026.
 * Lưu chung bảng hồ sơ lưu trữ học sinh `file_has_student`, gắn thêm contract_id (NULL = hồ sơ chung của HS).
 */
class AddContractIdToFileHasStudent extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('file_has_student', 'contract_id')) {
            Schema::table('file_has_student', function (Blueprint $table) {
                $table->integer('contract_id')->nullable()->after('student_id')->comment('contracts.id – văn bản đính kèm HĐ');
                $table->index('student_id');
                $table->index('contract_id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('file_has_student', 'contract_id')) {
            Schema::table('file_has_student', function (Blueprint $table) {
                $table->dropIndex(['contract_id']);
                $table->dropIndex(['student_id']);
                $table->dropColumn('contract_id');
            });
        }
    }
}
