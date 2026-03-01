<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class IncidentResolved extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private Uuid $incidentId,
        private Uuid $organizationId
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function incidentId(): Uuid
    {
        return $this->incidentId;
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function eventName(): string
    {
        return 'monitor.incident_resolved';
    }
}
