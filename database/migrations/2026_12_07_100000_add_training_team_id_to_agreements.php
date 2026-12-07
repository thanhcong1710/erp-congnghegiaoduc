<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTrainingTeamIdToAgreements extends Migration
{
    /**
     * Thêm cột Team Đào tạo cho nhập học (agreements) và bảng log tương ứng.
     * log_agreements copy toàn bộ cột của agreements nên cũng phải có cột này.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('agreements', 'training_team_id')) {
            Schema::table('agreements', function (Blueprint $table) {
                $table->unsignedTinyInteger('training_team_id')->nullable()->after('ec_leader_id')
                    ->comment('Team đào tạo (App\Enums\TrainingTeam): 1 Hạ, 2 Hương Giang, 3 Hoàn');
                $table->index('training_team_id');
            });
        }
        if (!Schema::hasColumn('log_agreements', 'training_team_id')) {
            Schema::table('log_agreements', function (Blueprint $table) {
                $table->unsignedTinyInteger('training_team_id')->nullable()->after('ec_leader_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('agreements', function (Blueprint $table) {
            $table->dropIndex(['training_team_id']);
            $table->dropColumn('training_team_id');
        });
        Schema::table('log_agreements', function (Blueprint $table) {
            $table->dropColumn('training_team_id');
        });
    }
}
