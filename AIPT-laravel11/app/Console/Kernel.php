<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected $commands = [
        'App\Console\Commands\DatabaseBackUp'
    ];

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('taskops:run-recurring')->everyMinute()->withoutOverlapping();
        $schedule->command('companytasks:generate-recurring')->hourly()->withoutOverlapping();

        $schedule->command('database:backup')->dailyAt('03:00');
        $schedule->command('patent:send-deadline-reminders')->dailyAt('08:00')->withoutOverlapping();
        $schedule->command('patent:annual-fees:update-overdue')->dailyAt('00:30')->withoutOverlapping();
        $schedule->command('patent:annual-fees:send-reminders')->dailyAt('08:05')->withoutOverlapping();
        
        // Generate monthly salary confirmations on the 1st of each month at 9:00 AM
        $schedule->command('hr:generate-salary-confirmations')
                 ->monthlyOn(1, '09:00')
                 ->withoutOverlapping()
                 ->runInBackground()
                 ->onSuccess(function () {
                     \Log::info('Monthly salary confirmations generated successfully via scheduler');
                 })
                 ->onFailure(function () {
                     \Log::error('Failed to generate monthly salary confirmations via scheduler');
                 });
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
