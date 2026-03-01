<?php

declare(strict_types=1);

namespace Domain\Organization\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MemberRemoved extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private Uuid $userId
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function userId(): Uuid
    {
        return $this->userId;
    }

    public function eventName(): string
    {
        return 'organization.member_removed';
    }
}
