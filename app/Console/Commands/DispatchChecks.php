<?php

namespace App\Console\Commands;

use App\Jobs\PerformMonitorCheck;
use App\Models\Monitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class DispatchChecks extends Command
{
    protected $signature = 'checks:dispatch';
    protected $description = 'Dispatch monitor check jobs to the queue';

    public function handle(): int
    {
        $now = now();
        $batchSize = 1000;
        $dispatched = 0;

        $this->info("Dispatching checks due before {$now->toDateTimeString()}");

        // Query monitors due for checking
        Monitor::where('enabled', true)
            ->where('next_check_at', '<=', $now)
            ->orderBy('next_check_at')
            ->chunk($batchSize, function ($monitors) use (&$dispatched, $now) {
                foreach ($monitors as $monitor) {
                    // Generate deterministic job ID for deduplication
                    $scheduledAt = $monitor->next_check_at ?? $now;
                    $jobId = $this->generateJobId($monitor->id, $scheduledAt);

                    // Check if already dispatched (Redis dedup)
                    if (Redis::exists("check:dispatched:{$jobId}")) {
                        $this->warn("Skipping already dispatched check: {$monitor->name}");
                        continue;
                    }

                    // Update next_check_at immediately to prevent duplicate dispatch
                    // in next minute if this job fails or is slow
                    $monitor->update([
                        'next_check_at' => $now->copy()->addMinutes($monitor->interval_minutes)
                    ]);

                    // Mark as dispatched
                    Redis::setex("check:dispatched:{$jobId}", 300, '1');

                    // Dispatch to Redis queue
                    PerformMonitorCheck::dispatch($monitor, $scheduledAt)
                        ->onQueue('checks')
                        ->onConnection('redis');

                    $dispatched++;
                }
            });

        $this->info("Dispatched {$dispatched} check jobs");
        return self::SUCCESS;
    }

    private function generateJobId(string $monitorId, $scheduledAt): string
    {
        return md5($monitorId . '_' . $scheduledAt->toIso8601String());
    }
}
