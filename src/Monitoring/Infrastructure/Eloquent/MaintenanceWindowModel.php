<?php

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;
use Domain\User\Infrastructure\Eloquent\UserModel;

class MaintenanceWindowModel extends BaseModel
{
    protected $table = 'maintenance_windows';

    protected $fillable = [
        'organization_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'status',
        'created_by',
        'actual_started_at',
        'actual_ended_at',
        'suppress_notifications',
        'timezone',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'actual_started_at' => 'datetime',
            'actual_ended_at' => 'datetime',
            'suppress_notifications' => 'boolean',
        ]);
    }

    public function organization()
    {
        return $this->belongsTo(OrganizationModel::class, 'organization_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(UserModel::class, 'created_by');
    }

    public function monitors()
    {
        return $this->belongsToMany(MonitorModel::class, 'maintenance_window_monitors', 'maintenance_window_id', 'monitor_id');
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCurrent($query)
    {
        $now = now();
        return $query->where('starts_at', '<=', $now)
                     ->where('ends_at', '>=', $now);
    }
}
