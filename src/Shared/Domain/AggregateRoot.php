<?php

declare(strict_types=1);

namespace Domain\Shared\Domain;

abstract class AggregateRoot
{
    use RecordsEvents;

    protected Uuid $id;

    public function id(): Uuid
    {
        return $this->id;
    }

    public function equals(self $other): bool
    {
        return $this->id->equals($other->id);
    }
}
