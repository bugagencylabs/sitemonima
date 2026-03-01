<?php

declare(strict_types=1);

namespace Domain\Organization\Domain\Events;

use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\DomainEvent;
use Domain\Shared\Domain\Uuid;

class MemberRoleChanged extends DomainEvent
{
    public function __construct(
        Uuid $aggregateId,
        DateTimeValue $occurredAt,
        private Uuid $userId,
        private string $oldRole,
        private string $newRole
    ) {
        parent::__construct($aggregateId, $occurredAt);
    }

    public function userId(): Uuid
    {
        return $this->userId;
    }

    public function oldRole(): string
    {
        return $this->oldRole;
    }

    public function newRole(): string
    {
        return $this->newRole;
    }

    public function eventName(): string
    {
        return 'organization.member_role_changed';
    }
}
