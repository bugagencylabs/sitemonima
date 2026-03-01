<?php

namespace Domain\Organization\Application\DTOs;

class UpdateOrganizationDTO
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $name = null,
        public readonly ?string $billingEmail = null,
        public readonly ?string $logoUrl = null
    ) {
    }
}
