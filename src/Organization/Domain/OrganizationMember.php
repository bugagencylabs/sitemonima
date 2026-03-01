<?php

declare(strict_types=1);

namespace Domain\Organization\Domain;

use Domain\Organization\Domain\Enums\OrganizationRole;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class OrganizationMember
{
    private Uuid $id;
    private Uuid $organizationId;
    private Uuid $userId;
    private OrganizationRole $role;
    private DateTimeValue $joinedAt;

    public function __construct(
        Uuid $id,
        Uuid $organizationId,
        Uuid $userId,
        OrganizationRole $role,
        DateTimeValue $joinedAt
    ) {
        $this->id = $id;
        $this->organizationId = $organizationId;
        $this->userId = $userId;
        $this->role = $role;
        $this->joinedAt = $joinedAt;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function organizationId(): Uuid
    {
        return $this->organizationId;
    }

    public function userId(): Uuid
    {
        return $this->userId;
    }

    public function role(): OrganizationRole
    {
        return $this->role;
    }

    public function joinedAt(): DateTimeValue
    {
        return $this->joinedAt;
    }

    public function changeRole(OrganizationRole $role): void
    {
        $this->role = $role;
    }

    public function hasRole(OrganizationRole $role): bool
    {
        return $this->role->equals($role);
    }
}
