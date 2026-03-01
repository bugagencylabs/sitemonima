<?php

namespace Domain\Organization\Application\DTOs;

class InviteMemberDTO
{
    public function __construct(
        public readonly string $organizationId,
        public readonly string $userId,
        public readonly string $role
    ) {
    }
}
