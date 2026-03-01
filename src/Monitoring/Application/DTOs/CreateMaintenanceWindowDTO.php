<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\DTOs;

class CreateMaintenanceWindowDTO
{
    /**
     * @param array<string> $monitorIds
     */
    public function __construct(
        public readonly string $organizationId,
        public readonly string $title,
        public readonly ?string $description,
        public readonly string $startsAt,
        public readonly string $endsAt,
        public readonly array $monitorIds = [],
        public readonly ?string $createdBy = null,
        public readonly bool $suppressNotifications = true,
        public readonly ?string $timezone = null,
    ) {
    }
}
