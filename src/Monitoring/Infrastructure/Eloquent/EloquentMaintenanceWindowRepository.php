<?php

declare(strict_types=1);

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Monitoring\Domain\MaintenanceWindow;
use Domain\Monitoring\Domain\MaintenanceWindowRepository;
use Domain\Shared\Domain\Uuid;
use Illuminate\Support\Facades\DB;

class EloquentMaintenanceWindowRepository implements MaintenanceWindowRepository
{
    public function findById(Uuid $id): ?MaintenanceWindow
    {
        $model = MaintenanceWindowModel::find($id->value());
        
        if (!$model) {
            return null;
        }

        return $this->toDomain($model);
    }

    public function findByOrganization(Uuid $organizationId): array
    {
        $models = MaintenanceWindowModel::where('organization_id', $organizationId->value())
            ->orderBy('starts_at', 'desc')
            ->get();

        return $models->map(fn($model) => $this->toDomain($model))->toArray();
    }

    public function findActiveByOrganization(Uuid $organizationId): array
    {
        $models = MaintenanceWindowModel::where('organization_id', $organizationId->value())
            ->where('status', 'active')
            ->get();

        return $models->map(fn($model) => $this->toDomain($model))->toArray();
    }

    public function findScheduledForOrganization(Uuid $organizationId): array
    {
        $models = MaintenanceWindowModel::where('organization_id', $organizationId->value())
            ->where('status', 'scheduled')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();

        return $models->map(fn($model) => $this->toDomain($model))->toArray();
    }

    public function findActiveForMonitor(Uuid $monitorId): array
    {
        $models = MaintenanceWindowModel::where('status', 'active')
            ->where(function ($query) use ($monitorId) {
                // Windows affecting all monitors (no specific monitors set)
                $query->whereDoesntHave('monitors')
                    // Or windows specifically including this monitor
                    ->orWhereHas('monitors', function ($q) use ($monitorId) {
                        $q->where('monitors.id', $monitorId->value());
                    });
            })
            ->get();

        return $models->map(fn($model) => $this->toDomain($model))->toArray();
    }

    public function isMonitorInMaintenance(Uuid $monitorId): bool
    {
        return MaintenanceWindowModel::where('status', 'active')
            ->where(function ($query) use ($monitorId) {
                $query->whereDoesntHave('monitors')
                    ->orWhereHas('monitors', function ($q) use ($monitorId) {
                        $q->where('monitors.id', $monitorId->value());
                    });
            })
            ->exists();
    }

    public function save(MaintenanceWindow $maintenanceWindow): void
    {
        DB::transaction(function () use ($maintenanceWindow) {
            $data = [
                'id' => $maintenanceWindow->id()->value(),
                'organization_id' => $maintenanceWindow->organizationId()->value(),
                'title' => $maintenanceWindow->title(),
                'description' => $maintenanceWindow->description(),
                'starts_at' => $maintenanceWindow->startsAt()->value(),
                'ends_at' => $maintenanceWindow->endsAt()->value(),
                'status' => $maintenanceWindow->status(),
                'suppress_notifications' => $maintenanceWindow->suppressNotifications(),
                'timezone' => $maintenanceWindow->timezone(),
            ];

            if ($maintenanceWindow->actualStartedAt()) {
                $data['actual_started_at'] = $maintenanceWindow->actualStartedAt()->value();
            }

            if ($maintenanceWindow->actualEndedAt()) {
                $data['actual_ended_at'] = $maintenanceWindow->actualEndedAt()->value();
            }

            $model = MaintenanceWindowModel::updateOrCreate(
                ['id' => $maintenanceWindow->id()->value()],
                $data
            );

            // Sync monitors if specified
            $monitorIds = array_map(fn($id) => $id->value(), $maintenanceWindow->monitorIds());
            if (!empty($monitorIds)) {
                $model->monitors()->sync($monitorIds);
            }
        });
    }

    public function delete(Uuid $id): void
    {
        MaintenanceWindowModel::where('id', $id->value())->delete();
    }

    private function toDomain(MaintenanceWindowModel $model): MaintenanceWindow
    {
        $monitorIds = $model->monitors->map(fn($m) => Uuid::generate($m->id))->toArray();

        $window = MaintenanceWindow::create(
            Uuid::generate($model->id),
            Uuid::generate($model->organization_id),
            $model->title,
            $model->description,
            \Domain\Shared\Domain\DateTimeValue::fromString($model->starts_at->toDateTimeString()),
            \Domain\Shared\Domain\DateTimeValue::fromString($model->ends_at->toDateTimeString()),
            $monitorIds,
            $model->created_by ? Uuid::generate($model->created_by) : null,
            $model->suppress_notifications,
            $model->timezone
        );

        // Restore state if already active or completed
        if ($model->status === 'active') {
            // Use reflection to set private properties
            $reflection = new \ReflectionClass($window);
            
            $statusProp = $reflection->getProperty('status');
            $statusProp->setAccessible(true);
            $statusProp->setValue($window, 'active');

            if ($model->actual_started_at) {
                $startedProp = $reflection->getProperty('actualStartedAt');
                $startedProp->setAccessible(true);
                $startedProp->setValue($window, \Domain\Shared\Domain\DateTimeValue::fromString($model->actual_started_at->toDateTimeString()));
            }
        }

        return $window;
    }
}
