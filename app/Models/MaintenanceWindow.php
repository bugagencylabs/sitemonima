<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MaintenanceWindow extends Model
{
    use HasFactory, HasUuids;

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

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'actual_started_at' => 'datetime',
        'actual_ended_at' => 'datetime',
        'suppress_notifications' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'maintenance_window_monitors');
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
                     ->where('ends_at', '>= $now');
    }

    public function scopeAffectsMonitor($query, string $monitorId)
    {
        return $query->where(function ($q) use ($monitorId) {
            $q->whereDoesntHave('monitors') // Affects all monitors
              ->orWhereHas('monitors', function ($mq) use ($monitorId) {
                  $mq->where('monitors.id', $monitorId);
              });
        });
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function isWithinWindow(): bool
    {
        $now = now();
        return $now->between($this->starts_at, $this->ends_at);
    }

    public function durationInMinutes(): ?int
    {
        if (!$this->actual_started_at) {
            return null;
        }
        
        $end = $this->actual_ended_at ?? now();
        return $this->actual_started_at->diffInMinutes($end);
    }

    public function scheduledDurationInMinutes(): int
    {
        return $this->starts_at->diffInMinutes($this->ends_at);
    }
}
