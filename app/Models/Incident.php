<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incident extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'monitor_id',
        'organization_id',
        'started_at',
        'resolved_at',
        'severity',
        'title',
        'description',
        'status',
        'resolved_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class)->orderBy('created_at', 'asc');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['open', 'investigating', 'identified', 'monitoring']);
    }

    public function isResolved(): bool
    {
        return $this->status === 'resolved';
    }

    public function durationInMinutes(): ?int
    {
        if (!$this->resolved_at) {
            return $this->started_at->diffInMinutes(now());
        }
        return $this->started_at->diffInMinutes($this->resolved_at);
    }

    public function resolve(?User $user = null): void
    {
        $this->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'resolved_by' => $user?->id,
        ]);
    }
}
