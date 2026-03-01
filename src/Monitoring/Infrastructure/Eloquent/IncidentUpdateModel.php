<?php

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class IncidentUpdateModel extends BaseModel
{
    protected $table = 'incident_updates';

    protected $fillable = [
        'incident_id',
        'message',
        'status',
    ];

    public function incident()
    {
        return $this->belongsTo(IncidentModel::class, 'incident_id');
    }
}
