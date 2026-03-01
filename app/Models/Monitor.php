<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Monitor extends Model
{
    use HasFactory, HasUuids;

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

    protected $casts = [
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
    ];

    /**
     * Get the URL attribute (alias for target)
     */
    public function getUrlAttribute(): string
    {
        return $this->target;
    }

    /**
     * Set the URL attribute (alias for target)
     */
    public function setUrlAttribute(string $value): void
    {
        $this->attributes['target'] = $value;
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function checkResults(): HasMany
    {
        return $this->hasMany(CheckResult::class)->orderBy('checked_at', 'desc');
    }

    public function latestResult(): HasOne
    {
        return $this->hasOne(CheckResult::class)->latestOfMany('checked_at');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->orderBy('started_at', 'desc');
    }

    public function openIncident(): HasOne
    {
        return $this->hasOne(Incident::class)
            ->whereIn('status', ['open', 'investigating', 'identified', 'monitoring'])
            ->latestOfMany('started_at');
    }

    public function notificationChannels(): BelongsToMany
    {
        return $this->belongsToMany(NotificationChannel::class, 'monitor_notification_channel')
            ->withPivot(['on_up', 'on_down'])
            ->withTimestamps();
    }

    public function statusPages(): BelongsToMany
    {
        return $this->belongsToMany(StatusPage::class, 'status_page_monitor')
            ->withPivot(['display_order', 'show_uptime']);
    }

    public function maintenanceWindows(): BelongsToMany
    {
        return $this->belongsToMany(MaintenanceWindow::class, 'maintenance_window_monitors');
    }

    public function responseTimeAlert(): HasOne
    {
        return $this->hasOne(ResponseTimeAlert::class);
    }

    public function isUp(): bool
    {
        return $this->current_status === 'up';
    }

    public function isDown(): bool
    {
        return $this->current_status === 'down';
    }

    public function scheduleNextCheck(): void
    {
        $this->update([
            'next_check_at' => now()->addMinutes($this->interval_minutes)
        ]);
    }
}
