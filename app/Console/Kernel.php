<?php

namespace App\Console;

use App\Console\Commands\AddScheduleClass;
use App\Console\Commands\AddMissingScheduleClass;
use App\Console\Commands\AddScheduleHasStudent;
use App\Console\Commands\AutoWithdraw;
use App\Console\Commands\AutoWithdrawEnrollmentDeposit;
use App\Console\Commands\JobsProcessLockParent;
use App\Console\Commands\JobsSendEmail;
use App\Console\Commands\ProcessDataScheduleHasStudent;
use App\Console\Commands\SnapshotAgreementRevenue;
use App\Console\Commands\UpdateAgreementsData;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        ProcessDataScheduleHasStudent::class,
        AddScheduleHasStudent::class,
        AddScheduleClass::class,
        AddMissingScheduleClass::class,
        JobsSendEmail::class,
        JobsProcessLockParent::class,
        AutoWithdrawEnrollmentDeposit::class,
        AutoWithdraw::class,
        SnapshotAgreementRevenue::class,
        UpdateAgreementsData::class,
        \App\Console\Commands\PromoteProbationEmployees::class,
        \App\Console\Commands\HrmImportLeavePlanCommand::class,
        \App\Console\Commands\HrmMapUsersCommand::class,
        \App\Console\Commands\HrmApplyMappedUsersCommand::class,
        \App\Console\Commands\HrmAssignManagerCommand::class
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('hrm:promote-probation')->dailyAt('00:00');
        $schedule->command('jobsSendEmail:command')->cron('* * * * *');
        $schedule->command('autoWithdrawEnrollmentDeposit:process')->dailyAt('23:55')->withoutOverlapping();
        $schedule->command('scheduleHasStudent:process')->dailyAt('00:05')->withoutOverlapping();
        $schedule->command('scheduleHasStudent:add')->dailyAt('01:00')->withoutOverlapping();
        $schedule->command('processdata:command')->dailyAt('2:00'); 
        $schedule->command('jobsProcessLockParent:command')->dailyAt('3:00'); 
        $schedule->command('autoWithdraw:process')->dailyAt('2:30')->withoutOverlapping();
        $schedule->command('snapshot:agreement-revenue')->dailyAt('23:45')->withoutOverlapping();
        $schedule->command('erp:update-agreements-data')->dailyAt('23:50')->withoutOverlapping();
        // Đọc email MBBank → đối soát → tạo/duyệt phiếu thu (bật bằng PAYMENT_FETCH_ENABLED)
        $schedule->command('bank:fetch-transactions')->everyMinute()->when((bool) config('payment.fetch_enabled'))->withoutOverlapping(10);
        // AI chấm sẵn bài Writing ban đêm (Batch API, chỉ chạy khi HOMEWORK_AI_BATCH=true)
        $batchEnabled = function () {
            return (bool) config('homework.ai.batch_enabled');
        };
        $schedule->command('homework:ai-batch submit')->dailyAt('22:00')->when($batchEnabled)->withoutOverlapping();
        $schedule->command('homework:ai-batch collect')->everyThirtyMinutes()->when($batchEnabled)->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
