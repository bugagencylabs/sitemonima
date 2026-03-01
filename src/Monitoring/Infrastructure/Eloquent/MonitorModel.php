<?php

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class MonitorModel extends BaseModel
{
    protected $table = 'monitors';

    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'target',
        'method',
        'headers',
        'body',
        'interval_minutes',
        'timeout_seconds',
        'expected_status_codes',
        'consecutive_threshold',
        'current_status',
        'consecutive_failures',
        'consecutive_successes',
        'last_checked_at',
        'next_check_at',
        'last_status_change_at',
        'enabled',
        'config',
        'response_time_alert_ms',
        'last_check_metadata',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'headers' => 'array',
            'expected_status_codes' => 'array',
            'interval_minutes' => 'integer',
            'timeout_seconds' => 'integer',
            'consecutive_threshold' => 'integer',
            'consecutive_failures' => 'integer',
            'consecutive_successes' => 'integer',
            'enabled' => 'boolean',
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
            'last_status_change_at' => 'datetime',
            'config' => 'array',
            'response_time_alert_ms' => 'integer',
            'last_check_metadata' => 'array',
        ]);
    }

    public function organization()
    {
        return $this->belongsTo(OrganizationModel::class, 'organization_id');
    }

    public function checkResults()
    {
        return $this->hasMany(CheckResultModel::class, 'monitor_id');
    }

    public function incidents()
    {
        return $this->hasMany(IncidentModel::class, 'monitor_id');
    }

    public function openIncident()
    {
        return $this->hasOne(IncidentModel::class, 'monitor_id')
            ->whereIn('status', ['open', 'investigating', 'identified', 'monitoring']);
    }
}
