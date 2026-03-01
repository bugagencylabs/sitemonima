<?php

declare(strict_types=1);

namespace Domain\Organization\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class OrganizationCreated extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private string $name,
        private string $slug,
        private Uuid $ownerId
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function ownerId(): Uuid
    {
        return $this->ownerId;
    }

    public function eventName(): string
    {
        return 'organization.created';
    }
}
