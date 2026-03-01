<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResponseTimeAlert extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'monitor_id',
        'organization_id',
        'threshold_ms',
        'breach_threshold',
        'consecutive_breaches',
        'last_breach_at',
        'is_active',
    ];

    protected $casts = [
        'threshold_ms' => 'integer',
        'breach_threshold' => 'integer',
        'consecutive_breaches' => 'integer',
        'last_breach_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function recordBreach(): void
    {
        $this->increment('consecutive_breaches');
        $this->update(['last_breach_at' => now()]);
        
        if ($this->consecutive_breaches >= $this->breach_threshold) {
            $this->update(['is_active' => true]);
        }
    }

    public function recordRecovery(): void
    {
        $this->update([
            'consecutive_breaches' => 0,
            'is_active' => false,
        ]);
    }

    public function shouldAlert(): bool
    {
        return $this->is_active || $this->consecutive_breaches >= $this->breach_threshold;
    }

    public function wasRecentlyNotified(): bool
    {
        return \Illuminate\Support\Facades\Redis::exists("response_time_alert:notified:{$this->id}");
    }
}
