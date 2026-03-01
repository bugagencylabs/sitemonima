<?php

declare(strict_types=1);

namespace Domain\Monitoring\Domain;

use Domain\Shared\Domain\Uuid;

interface MaintenanceWindowRepository
{
    public function findById(Uuid $id): ?MaintenanceWindow;
    
    /**
     * @return array<MaintenanceWindow>
     */
    public function findByOrganization(Uuid $organizationId): array;
    
    /**
     * @return array<MaintenanceWindow>
     */
    public function findActiveByOrganization(Uuid $organizationId): array;
    
    /**
     * @return array<MaintenanceWindow>
     */
    public function findScheduledForOrganization(Uuid $organizationId): array;
    
    /**
     * Find maintenance windows affecting a specific monitor
     * @return array<MaintenanceWindow>
     */
    public function findActiveForMonitor(Uuid $monitorId): array;
    
    /**
     * Check if a monitor is currently in maintenance
     */
    public function isMonitorInMaintenance(Uuid $monitorId): bool;
    
    public function save(MaintenanceWindow $maintenanceWindow): void;
    
    public function delete(Uuid $id): void;
}
