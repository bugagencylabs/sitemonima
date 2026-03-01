<?php

namespace Domain\Monitoring\Infrastructure\Eloquent;

use Domain\Shared\Infrastructure\Eloquent\BaseModel;

class CheckResultModel extends BaseModel
{
    protected $table = 'check_results';

    protected $fillable = [
        'monitor_id',
        'status',
        'response_time_ms',
        'http_status_code',
        'error_message',
        'checked_at',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'response_time_ms' => 'integer',
            'http_status_code' => 'integer',
            'checked_at' => 'datetime',
        ]);
    }

    public function monitor()
    {
        return $this->belongsTo(MonitorModel::class, 'monitor_id');
    }
}
