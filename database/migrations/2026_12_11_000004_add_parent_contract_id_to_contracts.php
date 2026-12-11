<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddParentContractIdToContracts extends Migration
{
    public function up()
    {
        if (Schema::hasTable('contracts') && !Schema::hasColumn('contracts', 'parent_contract_id')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->integer('parent_contract_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('contracts') && Schema::hasColumn('contracts', 'parent_contract_id')) {
            Schema::table('contracts', function (Blueprint $table) {
                $table->dropColumn('parent_contract_id');
            });
        }
    }
}
