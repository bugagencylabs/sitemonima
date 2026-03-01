<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MaintenanceWindowCancelled extends DomainEvent
{
    /**
     * @param array<Uuid> $monitorIds
     */
    public function __construct(
        public readonly Uuid $maintenanceWindowId,
        public readonly DateTimeValue $occurredAt,
        public readonly Uuid $organizationId,
        public readonly array $monitorIds = [],
        public readonly bool $wasActive = false,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($maintenanceWindowId, $occurredAt);
    }
}
