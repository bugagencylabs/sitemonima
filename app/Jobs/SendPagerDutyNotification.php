<?php

namespace App\Jobs;

use App\Models\Incident;
use App\Models\NotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendPagerDutyNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public NotificationChannel $channel,
        public Incident $incident,
        public string $type
    ) {}

    public function handle(): void
    {
        $config = $this->channel->config;
        $routingKey = $config['routing_key'] ?? null;
        $severity = $config['severity'] ?? 'critical';

        if (!$routingKey) {
            Log::error("PagerDuty notification missing routing key", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        $dedupKey = "sitemonitor-{$monitor->id}-{$this->incident->id}";

        if ($this->type === 'down') {
            $this->triggerIncident($routingKey, $severity, $dedupKey, $monitor);
        } else {
            $this->resolveIncident($routingKey, $dedupKey, $monitor);
        }
    }

    private function triggerIncident(string $routingKey, string $severity, string $dedupKey, $monitor): void
    {
        $payload = [
            'routing_key' => $routingKey,
            'event_action' => 'trigger',
            'dedup_key' => $dedupKey,
            'payload' => [
                'summary' => "{$monitor->name} is DOWN",
                'severity' => $severity,
                'source' => $monitor->url,
                'component' => $monitor->name,
                'custom_details' => [
                    'monitor_id' => $monitor->id,
                    'monitor_url' => $monitor->url,
                    'monitor_type' => $monitor->type,
                    'error' => $this->incident->description ?? 'Monitor is not responding',
                    'started_at' => $this->incident->started_at?->toIso8601String(),
                    'organization' => $monitor->organization?->name ?? 'Unknown',
                ]
            ],
            'links' => [
                [
                    'href' => config('app.url') . '/monitors/' . $monitor->id,
                    'text' => 'View Monitor in Site Monitor'
                ]
            ]
        ];

        $this->sendToPagerDuty($payload, $monitor, 'trigger');
    }

    private function resolveIncident(string $routingKey, string $dedupKey, $monitor): void
    {
        $duration = $this->incident->resolved_at ? $this->incident->durationInMinutes() : 0;

        $payload = [
            'routing_key' => $routingKey,
            'event_action' => 'resolve',
            'dedup_key' => $dedupKey,
            'payload' => [
                'summary' => "{$monitor->name} has recovered",
                'source' => $monitor->url,
                'component' => $monitor->name,
                'custom_details' => [
                    'monitor_id' => $monitor->id,
                    'monitor_url' => $monitor->url,
                    'downtime_duration_minutes' => $duration,
                    'resolved_at' => $this->incident->resolved_at?->toIso8601String(),
                ]
            ]
        ];

        $this->sendToPagerDuty($payload, $monitor, 'resolve');
    }

    private function sendToPagerDuty(array $payload, $monitor, string $action): void
    {
        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Token token=' . $payload['routing_key']
            ])->post('https://events.pagerduty.com/v2/enqueue', $payload);

            if (!$response->successful()) {
                Log::error("PagerDuty API returned error", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception("PagerDuty API failed: " . $response->body());
            }

            $responseData = $response->json();
            Log::info("PagerDuty notification sent", [
                'monitor' => $monitor->id,
                'action' => $action,
                'incident_key' => $responseData['dedup_key'] ?? null,
                'status' => $responseData['status'] ?? 'unknown'
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send PagerDuty notification", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
