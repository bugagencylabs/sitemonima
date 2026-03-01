<?php

declare(strict_types=1);

namespace Domain\User\Domain;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class UserRegistered extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private string $email,
        private string $name
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function email(): string
    {
        return $this->email;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function eventName(): string
    {
        return 'user.registered';
    }
}
