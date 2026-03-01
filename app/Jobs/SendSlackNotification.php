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

class SendSlackNotification implements ShouldQueue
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

        if (!$webhookUrl) {
            Log::error("Slack notification missing webhook URL", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        $color = $this->type === 'down' ? 'danger' : 'good';
        $emoji = $this->type === 'down' ? '🚨' : '✅';
        $title = $this->type === 'down' ? 'Monitor Down Alert' : 'Monitor Recovered';

        $payload = [
            'text' => "{$emoji} *{$title}*: {$monitor->name}",
            'attachments' => [
                [
                    'color' => $color,
                    'fields' => [
                        [
                            'title' => 'Monitor',
                            'value' => $monitor->name,
                            'short' => true
                        ],
                        [
                            'title' => 'URL',
                            'value' => $monitor->url,
                            'short' => true
                        ],
                        [
                            'title' => 'Status',
                            'value' => strtoupper($this->type),
                            'short' => true
                        ],
                        [
                            'title' => 'Time',
                            'value' => now()->toDateTimeString(),
                            'short' => true
                        ],
                    ],
                    'footer' => 'Site Monitor',
                    'ts' => now()->timestamp
                ]
            ]
        ];

        // Add error message for down alerts
        if ($this->type === 'down' && $this->incident->description) {
            $payload['attachments'][0]['fields'][] = [
                'title' => 'Error',
                'value' => $this->incident->description,
                'short' => false
            ];
        }

        // Add duration for recovery
        if ($this->type === 'up' && $this->incident->resolved_at) {
            $duration = $this->incident->durationInMinutes();
            $payload['attachments'][0]['fields'][] = [
                'title' => 'Downtime Duration',
                'value' => $duration . ' minutes',
                'short' => true
            ];
        }

        try {
            $response = Http::post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error("Slack webhook returned error", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception("Slack webhook failed: " . $response->body());
            }

            Log::info("Slack notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send Slack notification", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
