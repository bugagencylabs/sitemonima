<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Dispatch site checks every minute
        $schedule->command('checks:dispatch')
            ->everyMinute()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/scheduler.log'));

        // Clean up old check results (keep 30 days)
        $schedule->command('model:prune', ['--model' => 'App\\Models\\CheckResult'])
            ->daily();

        // Clean up Redis dedup keys (optional, they have TTL anyway)
        $schedule->call(function () {
            // Additional cleanup if needed
        })->daily();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
