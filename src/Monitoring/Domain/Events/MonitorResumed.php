<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MonitorResumed extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function eventName(): string
    {
        return 'monitor.resumed';
    }
}
