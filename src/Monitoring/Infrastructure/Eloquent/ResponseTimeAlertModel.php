<?php

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class ResponseTimeAlertModel extends BaseModel
{
    protected $table = 'response_time_alerts';

    protected $fillable = [
        'monitor_id',
        'organization_id',
        'threshold_ms',
        'breach_threshold',
        'consecutive_breaches',
        'last_breach_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'threshold_ms' => 'integer',
            'breach_threshold' => 'integer',
            'consecutive_breaches' => 'integer',
            'last_breach_at' => 'datetime',
            'is_active' => 'boolean',
        ]);
    }

    public function monitor()
    {
        return $this->belongsTo(MonitorModel::class, 'monitor_id');
    }

    public function organization()
    {
        return $this->belongsTo(OrganizationModel::class, 'organization_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
