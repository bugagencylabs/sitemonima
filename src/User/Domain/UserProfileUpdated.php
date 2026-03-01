<?php

declare(strict_types=1);

namespace Domain\User\Domain;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class UserProfileUpdated extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private string $name
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function eventName(): string
    {
        return 'user.profile_updated';
    }
}
