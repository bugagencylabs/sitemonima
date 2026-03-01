<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class ResponseTimeThresholdExceeded extends DomainEvent
{
    public function __construct(
        public readonly Uuid $alertId,
        public readonly DateTimeValue $occurredAt,
        public readonly Uuid $monitorId,
        public readonly Uuid $organizationId,
        public readonly int $responseTimeMs,
        public readonly int $thresholdMs,
        public readonly int $consecutiveBreaches,
    ) {
        parent::__construct($alertId, $occurredAt);
    }

    public function severity(): string
    {
        $overage = $this->responseTimeMs / $this->thresholdMs;
        
        return match (true) {
            $overage >= 5 => 'critical',
            $overage >= 3 => 'major',
            $overage >= 2 => 'minor',
            default => 'warning',
        };
    }
}
