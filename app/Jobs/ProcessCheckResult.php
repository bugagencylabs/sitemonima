<?php

namespace App\Jobs;

use App\Models\CheckResult;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\ResponseTimeAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class ProcessCheckResult implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public CheckResult $result) {}

    public function handle(): void
    {
        $monitor = $this->result->monitor;
        $previousStatus = $monitor->current_status;

        // Store check metadata on monitor for specialized monitors
        $this->storeCheckMetadata($monitor);

        // Determine new status based on consecutive failures
        $newStatus = $this->determineStatus($monitor, $this->result);

        // Check response time alerts (even if status is up)
        $this->checkResponseTimeAlert($monitor);

        Log::info("Processing check result", [
            'monitor' => $monitor->id,
            'previous' => $previousStatus,
            'new' => $newStatus,
            'result_status' => $this->result->status,
            'response_time' => $this->result->response_time_ms
        ]);

        // No state change - just update incident if ongoing
        if ($previousStatus === $newStatus) {
            if ($newStatus === 'down') {
                $this->updateIncidentDuration($monitor);
            }
            return;
        }

        // STATE TRANSITION DETECTED
        $monitor->current_status = $newStatus;
        $monitor->last_status_change_at = now();
        $monitor->save();

        if ($newStatus === 'down') {
            $this->handleDownTransition($monitor);
        } elseif ($newStatus === 'up' && $previousStatus === 'down') {
            $this->handleRecoveryTransition($monitor);
        }

        // Invalidate status page cache
        if ($monitor->organization && $monitor->organization->statusPage) {
            Cache::forget("status_page:{$monitor->organization->slug}");
        }
    }

    private function determineStatus($monitor, CheckResult $result): string
    {
        if ($result->status === 'up') {
            return 'up';
        }

        // Check consecutive failures
        $recentKey = "monitor:{$monitor->id}:recent";
        $recent = Redis::lrange($recentKey, 0, $monitor->consecutive_threshold - 1);
        
        $failures = collect($recent)
            ->map(fn($item) => json_decode($item, true))
            ->filter(fn($item) => ($item['status'] ?? 'up') !== 'up')
            ->count();

        // Include current result
        $failures++;

        if ($failures >= $monitor->consecutive_threshold) {
            return 'down';
        }

        // Not enough consecutive failures yet
        return $monitor->current_status === 'down' ? 'down' : 'up';
    }

    private function handleDownTransition($monitor): void
    {
        Log::warning("Monitor transitioned to DOWN", ['monitor' => $monitor->id, 'name' => $monitor->name]);

        // Check if monitor is in maintenance window
        if ($this->isMonitorInMaintenance($monitor)) {
            Log::info("Monitor is in maintenance window, skipping incident creation", [
                'monitor' => $monitor->id
            ]);
            return;
        }

        // Check if incident already exists
        $existingIncident = Incident::where('monitor_id', $monitor->id)
            ->whereIn('status', ['open', 'investigating', 'identified', 'monitoring'])
            ->first();

        if ($existingIncident) {
            Log::info("Incident already exists for monitor", ['monitor' => $monitor->id]);
            return;
        }

        // Create new incident
        $incident = Incident::create([
            'monitor_id' => $monitor->id,
            'organization_id' => $monitor->organization_id,
            'started_at' => now(),
            'title' => "{$monitor->name} is down",
            'description' => $this->result->error_message ?? 'Monitor is not responding',
            'status' => 'open',
            'severity' => 'major'
        ]);

        // Add initial system update
        $incident->updates()->create([
            'status' => 'investigating',
            'message' => 'We are investigating the issue.',
            'user_id' => null // system update
        ]);

        Log::info("Incident created", ['incident' => $incident->id, 'monitor' => $monitor->id]);

        // Dispatch notifications only if not in maintenance
        $this->dispatchNotifications($monitor, $incident, 'down');
    }

    private function handleRecoveryTransition($monitor): void
    {
        Log::info("Monitor recovered", ['monitor' => $monitor->id, 'name' => $monitor->name]);

        // Find open incident
        $incident = Incident::where('monitor_id', $monitor->id)
            ->whereIn('status', ['open', 'investigating', 'identified', 'monitoring'])
            ->first();

        if (!$incident) {
            Log::warning("No open incident found for recovered monitor", ['monitor' => $monitor->id]);
            return;
        }

        // Resolve incident
        $incident->update([
            'status' => 'resolved',
            'resolved_at' => now()
        ]);

        // Add resolution update
        $incident->updates()->create([
            'status' => 'resolved',
            'message' => 'The issue has been resolved.',
            'user_id' => null
        ]);

        // Dispatch recovery notifications (respect maintenance window settings)
        if (!$this->isMonitorInMaintenance($monitor, true)) {
            $this->dispatchNotifications($monitor, $incident, 'up');
        }
    }

    private function isMonitorInMaintenance($monitor, bool $checkSuppressOnly = false): bool
    {
        $activeWindows = MaintenanceWindow::where('organization_id', $monitor->organization_id)
            ->whereIn('status', ['scheduled', 'active'])
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->get();

        foreach ($activeWindows as $window) {
            // Check if this window affects our monitor
            $affectsMonitor = $window->monitors()->where('monitors.id', $monitor->id)->exists();
            
            // If window has no specific monitors, it affects all
            if ($window->monitors()->count() === 0) {
                $affectsMonitor = true;
            }

            if ($affectsMonitor) {
                if ($checkSuppressOnly) {
                    return $window->suppress_notifications;
                }
                return true;
            }
        }

        return false;
    }

    private function checkResponseTimeAlert($monitor): void
    {
        // Skip if no response time recorded
        if (!$this->result->response_time_ms) {
            return;
        }

        // Check if monitor has response time alert configured
        $alert = ResponseTimeAlert::where('monitor_id', $monitor->id)->first();
        
        // If no explicit alert config, check monitor's default threshold
        if (!$alert && $monitor->response_time_alert_ms) {
            $alert = ResponseTimeAlert::firstOrCreate(
                ['monitor_id' => $monitor->id],
                [
                    'organization_id' => $monitor->organization_id,
                    'threshold_ms' => $monitor->response_time_alert_ms,
                    'breach_threshold' => 3,
                ]
            );
        }

        if (!$alert) {
            return;
        }

        $responseTime = $this->result->response_time_ms;
        $threshold = $alert->threshold_ms;

        if ($responseTime > $threshold) {
            // Record the breach
            $previousBreachCount = $alert->consecutive_breaches;
            $alert->recordBreach();

            // Check if we should send an alert
            if ($alert->consecutive_breaches >= $alert->breach_threshold && !$alert->wasRecentlyNotified()) {
                Log::info("Response time threshold exceeded", [
                    'monitor' => $monitor->id,
                    'response_time' => $responseTime,
                    'threshold' => $threshold,
                    'breaches' => $alert->consecutive_breaches
                ]);

                SendResponseTimeAlertNotification::dispatch(
                    $alert,
                    $monitor,
                    $responseTime,
                    'threshold_exceeded'
                )->onQueue('notifications');

                // Mark as notified to prevent spam
                Redis::setex("response_time_alert:notified:{$alert->id}", 1800, '1'); // 30 min cooldown
            }
        } else {
            // Response time is back to normal
            if ($alert->is_active) {
                $alert->recordRecovery();

                Log::info("Response time recovered", [
                    'monitor' => $monitor->id,
                    'response_time' => $responseTime,
                    'threshold' => $threshold
                ]);

                SendResponseTimeAlertNotification::dispatch(
                    $alert,
                    $monitor,
                    $responseTime,
                    'recovered'
                )->onQueue('notifications');
            } else {
                // Just reset the counter
                $alert->recordRecovery();
            }
        }
    }

    private function storeCheckMetadata($monitor): void
    {
        // Store metadata from specialized monitors
        if (!empty($this->result->metadata)) {
            $monitor->last_check_metadata = $this->result->metadata;
            $monitor->saveQuietly();
        }
    }

    private function dispatchNotifications($monitor, Incident $incident, string $type): void
    {
        // Get enabled channels for this monitor
        $channels = $monitor->notificationChannels()
            ->where('is_enabled', true)
            ->where("on_{$type}", true)
            ->get();

        Log::info("Dispatching notifications", [
            'monitor' => $monitor->id,
            'incident' => $incident->id,
            'type' => $type,
            'channel_count' => $channels->count()
        ]);

        foreach ($channels as $channel) {
            // Deduplication: Don't send same notification twice in 5 min
            $dedupKey = "notified:{$incident->id}:{$channel->id}:{$type}";
            if (Redis::exists($dedupKey)) {
                Log::info("Skipping duplicate notification", [
                    'channel' => $channel->id,
                    'type' => $type
                ]);
                continue;
            }

            Redis::setex($dedupKey, 300, '1');

            // Dispatch to appropriate queue
            match ($channel->type) {
                'email' => SendEmailNotification::dispatch($channel, $incident, $type)->onQueue('emails'),
                'slack' => SendSlackNotification::dispatch($channel, $incident, $type)->onQueue('webhooks'),
                'discord' => SendDiscordNotification::dispatch($channel, $incident, $type)->onQueue('webhooks'),
                'telegram' => SendTelegramNotification::dispatch($channel, $incident, $type)->onQueue('webhooks'),
                'teams' => SendTeamsNotification::dispatch($channel, $incident, $type)->onQueue('webhooks'),
                'pagerduty' => SendPagerDutyNotification::dispatch($channel, $incident, $type)->onQueue('webhooks'),
                'webhook' => SendGenericWebhookNotification::dispatch($channel, $incident, $type)->onQueue('webhooks'),
                default => Log::warning("Unknown notification type", ['type' => $channel->type])
            };
        }
    }

    private function updateIncidentDuration($monitor): void
    {
        $incident = Incident::where('monitor_id', $monitor->id)
            ->whereIn('status', ['open', 'investigating', 'identified', 'monitoring'])
            ->first();

        if ($incident) {
            // Duration is calculated on-the-fly, no need to store
            Log::debug("Updating incident duration", [
                'incident' => $incident->id,
                'duration_minutes' => $incident->durationInMinutes()
            ]);
        }
    }
}
