<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Monitoring\Domain\Events\ResponseTimeThresholdExceeded;
use Domain\Monitoring\Domain\Events\ResponseTimeRecovered;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class ResponseTimeAlert
{
    private Uuid $id;
    private Uuid $monitorId;
    private Uuid $organizationId;
    private int $thresholdMs;
    private int $consecutiveBreaches;
    private int $breachThreshold;
    private ?DateTimeValue $lastBreachAt;
    private bool $isActive;
    private DateTimeValue $createdAt;
    private DateTimeValue $updatedAt;

    public function __construct(
        Uuid $id,
        Uuid $monitorId,
        Uuid $organizationId,
        int $thresholdMs,
        int $breachThreshold = 3
    ) {
        $this->id = $id;
        $this->monitorId = $monitorId;
        $this->organizationId = $organizationId;
        $this->thresholdMs = $thresholdMs;
        $this->breachThreshold = $breachThreshold;
        $this->consecutiveBreaches = 0;
        $this->lastBreachAt = null;
        $this->isActive = false;
        $this->createdAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();
    }

    public static function create(
        Uuid $id,
        Uuid $monitorId,
        Uuid $organizationId,
        int $thresholdMs,
        int $breachThreshold = 3
    ): self {
        return new self($id, $monitorId, $organizationId, $thresholdMs, $breachThreshold);
    }

    public function recordResponseTime(int $responseTimeMs): ?array
    {
        if ($responseTimeMs > $this->thresholdMs) {
            return $this->handleBreach($responseTimeMs);
        } else {
            return $this->handleRecovery($responseTimeMs);
        }
    }

    private function handleBreach(int $responseTimeMs): ?array
    {
        $this->consecutiveBreaches++;
        $this->lastBreachAt = DateTimeValue::now();
        $this->updatedAt = DateTimeValue::now();

        // Check if we should trigger an alert
        if ($this->consecutiveBreaches >= $this->breachThreshold && !$this->isActive) {
            $this->isActive = true;
            
            return [
                'event' => new ResponseTimeThresholdExceeded(
                    $this->id,
                    DateTimeValue::now(),
                    $this->monitorId,
                    $this->organizationId,
                    $responseTimeMs,
                    $this->thresholdMs,
                    $this->consecutiveBreaches
                ),
                'type' => 'threshold_exceeded',
            ];
        }

        return null;
    }

    private function handleRecovery(int $responseTimeMs): ?array
    {
        if ($this->consecutiveBreaches > 0) {
            $wasActive = $this->isActive;
            $previousBreaches = $this->consecutiveBreaches;
            
            $this->consecutiveBreaches = 0;
            $this->isActive = false;
            $this->updatedAt = DateTimeValue::now();

            if ($wasActive) {
                return [
                    'event' => new ResponseTimeRecovered(
                        $this->id,
                        DateTimeValue::now(),
                        $this->monitorId,
                        $this->organizationId,
                        $responseTimeMs,
                        $this->thresholdMs
                    ),
                    'type' => 'recovered',
                ];
            }
        }

        return null;
    }

    public function updateThreshold(int $newThresholdMs): void
    {
        if ($newThresholdMs < 1) {
            throw new \InvalidArgumentException('Threshold must be at least 1ms');
        }

        $this->thresholdMs = $newThresholdMs;
        $this->updatedAt = DateTimeValue::now();
        
        // Reset state when threshold changes
        $this->consecutiveBreaches = 0;
        $this->isActive = false;
    }

    public function updateBreachThreshold(int $newBreachThreshold): void
    {
        if ($newBreachThreshold < 1) {
            throw new \InvalidArgumentException('Breach threshold must be at least 1');
        }

        $this->breachThreshold = $newBreachThreshold;
        $this->updatedAt = DateTimeValue::now();
    }

    // Getters
    public function id(): Uuid { return $this->id; }
    public function monitorId(): Uuid { return $this->monitorId; }
    public function organizationId(): Uuid { return $this->organizationId; }
    public function thresholdMs(): int { return $this->thresholdMs; }
    public function breachThreshold(): int { return $this->breachThreshold; }
    public function consecutiveBreaches(): int { return $this->consecutiveBreaches; }
    public function isActive(): bool { return $this->isActive; }
    public function lastBreachAt(): ?DateTimeValue { return $this->lastBreachAt; }
}
