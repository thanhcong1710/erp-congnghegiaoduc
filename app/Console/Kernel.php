<?php

namespace App\Console;

use App\Console\Commands\AddScheduleHasStudent;
use App\Console\Commands\AutoWithdraw;
use App\Console\Commands\ImportAnKhanhCommand;
use App\Console\Commands\JobsProcessLockParent;
use App\Console\Commands\JobsSendEmail;
use App\Console\Commands\ProcessDataScheduleHasStudent;
use App\Console\Commands\UpdateEnrolmentLastDate;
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
        JobsSendEmail::class,
        UpdateEnrolmentLastDate::class,
        JobsProcessLockParent::class,
        AutoWithdraw::class,
        ImportAnKhanhCommand::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('jobsSendEmail:command')->cron('* * * * *');
        $schedule->command('scheduleHasStudent:process')->dailyAt('00:05')->withoutOverlapping();
        $schedule->command('scheduleHasStudent:add')->dailyAt('01:00')->withoutOverlapping();
        $schedule->command('updateEnrolmentLastDate:command')->dailyAt('01:00')->withoutOverlapping();
        $schedule->command('processdata:command')->dailyAt('2:00'); 
        $schedule->command('jobsProcessLockParent:command')->cron('0 0 * * *');
        $schedule->command('autoWithdraw:command')->dailyAt('3:00'); 
        // Zalo OA: tự bỏ qua khi chưa cấu hình .env / chưa liên kết OA
        $schedule->command('zalo:refreshToken')->hourly()->withoutOverlapping();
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
