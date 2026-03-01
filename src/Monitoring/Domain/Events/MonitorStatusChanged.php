<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MonitorStatusChanged extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private string $oldStatus,
        private string $newStatus
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function oldStatus(): string
    {
        return $this->oldStatus;
    }

    public function newStatus(): string
    {
        return $this->newStatus;
    }

    public function eventName(): string
    {
        return 'monitor.status_changed';
    }
}
