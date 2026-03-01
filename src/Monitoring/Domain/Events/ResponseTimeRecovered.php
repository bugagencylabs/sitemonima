<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class ResponseTimeRecovered extends DomainEvent
{
    public function __construct(
        public readonly Uuid $alertId,
        public readonly DateTimeValue $occurredAt,
        public readonly Uuid $monitorId,
        public readonly Uuid $organizationId,
        public readonly int $responseTimeMs,
        public readonly int $thresholdMs,
    ) {
        parent::__construct($alertId, $occurredAt);
    }
}
