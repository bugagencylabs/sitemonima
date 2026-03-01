<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Shared\Domain\Uuid;

interface IncidentRepository
{
    public function findById(Uuid $id): ?Incident;
    public function findByOrganizationId(Uuid $organizationId): array;
    public function findByMonitorId(Uuid $monitorId): array;
    public function findOpenByMonitorId(Uuid $monitorId): ?Incident;
    public function save(Incident $incident): void;
}
