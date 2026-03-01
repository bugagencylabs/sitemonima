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

class SendGenericWebhookNotification implements ShouldQueue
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
        $webhookUrl = $config['webhook_url'] ?? null;
        $headers = $config['headers'] ?? [];
        $secret = $config['secret'] ?? null;
        $customPayload = $config['payload_template'] ?? null;

        if (!$webhookUrl) {
            Log::error("Generic webhook notification missing URL", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        
        // Build the payload
        $payload = $this->buildPayload($customPayload, $monitor);

        // Add signature if secret is configured
        $requestHeaders = array_merge([
            'Content-Type' => 'application/json',
            'User-Agent' => 'SiteMonitor/1.0',
        ], $headers);

        if ($secret) {
            $signature = $this->generateSignature(json_encode($payload), $secret);
            $requestHeaders['X-SiteMonitor-Signature'] = $signature;
            $requestHeaders['X-SiteMonitor-Event'] = "monitor.{$this->type}";
        }

        try {
            $response = Http::withHeaders($requestHeaders)
                ->post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error("Generic webhook returned error", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => $webhookUrl
                ]);
                throw new \Exception("Webhook failed with status {$response->status()}: " . $response->body());
            }

            Log::info("Generic webhook notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type,
                'url' => $webhookUrl,
                'response_status' => $response->status()
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send generic webhook notification", [
                'error' => $e->getMessage(),
                'url' => $webhookUrl
            ]);
            throw $e;
        }
    }

    private function buildPayload(?string $customTemplate, $monitor): array
    {
        // Default payload structure
        $defaultPayload = [
            'event' => $this->type === 'down' ? 'monitor.down' : 'monitor.up',
            'timestamp' => now()->toIso8601String(),
            'monitor' => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'url' => $monitor->url,
                'type' => $monitor->type,
                'status' => $this->type,
            ],
            'incident' => [
                'id' => $this->incident->id,
                'title' => $this->incident->title,
                'description' => $this->incident->description,
                'started_at' => $this->incident->started_at?->toIso8601String(),
                'resolved_at' => $this->incident->resolved_at?->toIso8601String(),
            ],
            'organization' => [
                'id' => $monitor->organization_id,
                'name' => $monitor->organization?->name ?? 'Unknown',
            ],
        ];

        // Add duration for recovery events
        if ($this->type === 'up' && $this->incident->resolved_at) {
            $defaultPayload['incident']['duration_minutes'] = $this->incident->durationInMinutes();
        }

        // If custom template is provided, use simple variable substitution
        if ($customTemplate) {
            return $this->applyTemplate($customTemplate, $defaultPayload);
        }

        return $defaultPayload;
    }

    private function applyTemplate(string $template, array $data): array
    {
        // Simple template variable replacement
        $json = json_encode($template);
        
        // Replace variables like {{monitor.name}}, {{incident.description}}, etc.
        $json = str_replace(
            [
                '{{event}}',
                '{{timestamp}}',
                '{{monitor.id}}',
                '{{monitor.name}}',
                '{{monitor.url}}',
                '{{monitor.type}}',
                '{{monitor.status}}',
                '{{incident.id}}',
                '{{incident.title}}',
                '{{incident.description}}',
                '{{incident.started_at}}',
                '{{incident.resolved_at}}',
                '{{incident.duration_minutes}}',
                '{{organization.id}}',
                '{{organization.name}}',
            ],
            [
                $data['event'] ?? '',
                $data['timestamp'] ?? '',
                $data['monitor']['id'] ?? '',
                $data['monitor']['name'] ?? '',
                $data['monitor']['url'] ?? '',
                $data['monitor']['type'] ?? '',
                $data['monitor']['status'] ?? '',
                $data['incident']['id'] ?? '',
                $data['incident']['title'] ?? '',
                $data['incident']['description'] ?? '',
                $data['incident']['started_at'] ?? '',
                $data['incident']['resolved_at'] ?? '',
                $data['incident']['duration_minutes'] ?? '',
                $data['organization']['id'] ?? '',
                $data['organization']['name'] ?? '',
            ],
            $json
        );

        return json_decode($json, true) ?? $data;
    }

    private function generateSignature(string $payload, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }
}
