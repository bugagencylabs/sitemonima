<?php

declare(strict_types=1);

namespace Domain\User\Domain;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class UserPasswordChanged extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function eventName(): string
    {
        return 'user.password_changed';
    }
}
