<?php

declare(strict_types=1);

namespace Domain\Shared\Domain;

abstract class DomainEvent
{
    public function __construct(
        protected Uuid $aggregateId,
        protected DateTimeValue $occurredAt
    ) {
    }

    public function aggregateId(): Uuid
    {
        return $this->aggregateId;
    }

    public function occurredAt(): DateTimeValue
    {
        return $this->occurredAt;
    }

    abstract public function eventName(): string;
}
