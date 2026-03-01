<?php

declare(strict_types=1);

namespace Domain\Monitoring\Application\UseCases;

use Domain\Monitoring\Application\DTOs\CreateMaintenanceWindowDTO;
use Domain\Monitoring\Domain\MaintenanceWindow;
use Domain\Monitoring\Domain\MaintenanceWindowRepository;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;

class CreateMaintenanceWindowUseCase
{
    public function __construct(
        private readonly MaintenanceWindowRepository $repository
    ) {
    }

    public function execute(CreateMaintenanceWindowDTO $dto): MaintenanceWindow
    {
        // Validate dates
        $startsAt = DateTimeValue::fromString($dto->startsAt);
        $endsAt = DateTimeValue::fromString($dto->endsAt);

        if ($endsAt->isBefore($startsAt)) {
            throw new \InvalidArgumentException('End time must be after start time');
        }

        if ($endsAt->diffInMinutes($startsAt) < 1) {
            throw new \InvalidArgumentException('Maintenance window must be at least 1 minute long');
        }

        // Check for overlapping maintenance windows
        $existingWindows = $this->repository->findByOrganization(Uuid::generate($dto->organizationId));
        foreach ($existingWindows as $window) {
            if ($window->isOverlapping($startsAt, $endsAt) && !$window->status() === 'cancelled') {
                // Check if monitors overlap
                if (empty($dto->monitorIds) || empty($window->monitorIds())) {
                    throw new \InvalidArgumentException('Overlapping maintenance window exists for this time period');
                }
                
                // Check specific monitor overlap
                $overlap = array_intersect($dto->monitorIds, array_map(fn($id) => $id->value(), $window->monitorIds()));
                if (!empty($overlap)) {
                    throw new \InvalidArgumentException('Overlapping maintenance window exists for one or more selected monitors');
                }
            }
        }

        // Convert monitor IDs to Uuid objects
        $monitorUuids = array_map(
            fn($id) => Uuid::generate($id),
            $dto->monitorIds
        );

        $maintenanceWindow = MaintenanceWindow::create(
            Uuid::generate(),
            Uuid::generate($dto->organizationId),
            $dto->title,
            $dto->description,
            $startsAt,
            $endsAt,
            $monitorUuids,
            $dto->createdBy ? Uuid::generate($dto->createdBy) : null,
            $dto->suppressNotifications,
            $dto->timezone
        );

        $this->repository->save($maintenanceWindow);

        return $maintenanceWindow;
    }
}
