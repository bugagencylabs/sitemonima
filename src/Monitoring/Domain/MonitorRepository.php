<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Shared\Domain\Uuid;

interface MonitorRepository
{
    public function findById(Uuid $id): ?Monitor;
    public function findByOrganizationId(Uuid $organizationId): array;
    public function findDueForCheck(): array;
    public function save(Monitor $monitor): void;
    public function delete(Monitor $monitor): void;
}
