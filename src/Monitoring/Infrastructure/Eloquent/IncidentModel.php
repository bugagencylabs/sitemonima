<?php

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Organization\Infrastructure\Eloquent\OrganizationModel;
use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class IncidentModel extends BaseModel
{
    protected $table = 'incidents';

    protected $fillable = [
        'monitor_id',
        'organization_id',
        'title',
        'description',
        'status',
        'started_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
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

    public function updates()
    {
        return $this->hasMany(IncidentUpdateModel::class, 'incident_id');
    }
}
