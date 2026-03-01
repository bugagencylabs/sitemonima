<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MonitorPaused extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private string $previousStatus
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function previousStatus(): string
    {
        return $this->previousStatus;
    }

    public function eventName(): string
    {
        return 'monitor.paused';
    }
}
