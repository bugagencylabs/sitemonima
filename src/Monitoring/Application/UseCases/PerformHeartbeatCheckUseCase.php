<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CheckResultDTO;
use Domain\Monitoring\Domain\MonitorRepository;
use Domain\Shared\Domain\Uuid;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PerformHeartbeatCheckUseCase
{
    public function __construct(
        private readonly MonitorRepository $monitorRepository
    ) {
    }

    public function execute(string $monitorId): CheckResultDTO
    {
        $monitor = $this->monitorRepository->findById(Uuid::generate($monitorId));
        if (!$monitor) {
            throw new \InvalidArgumentException('Monitor not found');
        }

        $config = $monitor->config ?? [];
        $gracePeriod = $config['grace_period_minutes'] ?? 5;
        $expectedInterval = $config['expected_interval_minutes'] ?? 1;

        $startTime = microtime(true);

        try {
            // Check for heartbeat signal
            $lastHeartbeat = Cache::get("heartbeat:{$monitorId}");
            
            if (!$lastHeartbeat) {
                // No heartbeat ever received
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    0,
                    null,
                    "No heartbeat received yet. Expected every {$expectedInterval} minutes.",
                    ['expected_interval' => $expectedInterval]
                );
            }

            $lastHeartbeatTime = (int) $lastHeartbeat;
            $now = time();
            $timeSinceLastHeartbeat = ($now - $lastHeartbeatTime) / 60; // in minutes
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);

            // Check if within grace period
            $maxAllowedInterval = $expectedInterval + $gracePeriod;

            if ($timeSinceLastHeartbeat > $maxAllowedInterval) {
                return new CheckResultDTO(
                    $monitorId,
                    'failure',
                    $responseTimeMs,
                    null,
                    sprintf(
                        "Heartbeat missed. Last received %d minutes ago. Expected every %d minutes (grace: %d min).",
                        (int) $timeSinceLastHeartbeat,
                        $expectedInterval,
                        $gracePeriod
                    ),
                    [
                        'last_heartbeat' => date('Y-m-d H:i:s', $lastHeartbeatTime),
                        'minutes_ago' => round($timeSinceLastHeartbeat, 2),
                        'expected_interval' => $expectedInterval,
                        'grace_period' => $gracePeriod,
                    ]
                );
            }

            // Heartbeat is within expected interval
            return new CheckResultDTO(
                $monitorId,
                'success',
                $responseTimeMs,
                200,
                null,
                [
                    'last_heartbeat' => date('Y-m-d H:i:s', $lastHeartbeatTime),
                    'minutes_ago' => round($timeSinceLastHeartbeat, 2),
                    'expected_interval' => $expectedInterval,
                    'grace_period' => $gracePeriod,
                    'next_expected' => date('Y-m-d H:i:s', $lastHeartbeatTime + ($expectedInterval * 60)),
                ]
            );

        } catch (\Exception $e) {
            $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);
            
            Log::error("Heartbeat check failed", [
                'monitor_id' => $monitorId,
                'error' => $e->getMessage()
            ]);
            
            return new CheckResultDTO(
                $monitorId,
                'failure',
                $responseTimeMs,
                null,
                "Heartbeat check failed: {$e->getMessage()}"
            );
        }
    }

    /**
     * Record a heartbeat ping from the client
     */
    public function recordHeartbeat(string $monitorId, ?array $metadata = null): void
    {
        $now = time();
        
        Cache::put("heartbeat:{$monitorId}", $now}, now()->addDays(7));

        if ($metadata) {
            Cache::put("heartbeat:{$monitorId}:metadata", $metadata, now()->addDays(7));
        }

        Log::info("Heartbeat recorded", [
            'monitor_id' => $monitorId,
            'timestamp' => $now
        ]);
    }
}
