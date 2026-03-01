<?php

namespace Domain\Organization\Application\DTOs;

class CreateOrganizationDTO
{
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $ownerId,
        public readonly ?string $billingEmail = null,
        public readonly ?string $logoUrl = null
    ) {
    }
}
