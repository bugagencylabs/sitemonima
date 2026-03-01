<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MaintenanceWindowCreated extends DomainEvent
{
    /**
     * @param array<Uuid> $monitorIds
     */
    public function __construct(
        public readonly Uuid $maintenanceWindowId,
        public readonly DateTimeValue $occurredAt,
        public readonly Uuid $organizationId,
        public readonly string $title,
        public readonly DateTimeValue $startsAt,
        public readonly DateTimeValue $endsAt,
        public readonly array $monitorIds = [],
    ) {
        parent::__construct($maintenanceWindowId, $occurredAt);
    }
}
