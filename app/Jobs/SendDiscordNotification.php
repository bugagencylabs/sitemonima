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

class SendDiscordNotification implements ShouldQueue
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
            Log::error("Discord notification missing webhook URL", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        $color = $this->type === 'down' ? 0xff0000 : 0x00ff00; // Red or Green
        $emoji = $this->type === 'down' ? '🚨' : '✅';
        $title = $this->type === 'down' ? 'Monitor Down Alert' : 'Monitor Recovered';

        $fields = [
            [
                'name' => 'Monitor',
                'value' => $monitor->name,
                'inline' => true
            ],
            [
                'name' => 'URL',
                'value' => $monitor->url,
                'inline' => true
            ],
            [
                'name' => 'Status',
                'value' => strtoupper($this->type),
                'inline' => true
            ],
            [
                'name' => 'Time',
                'value' => now()->toDateTimeString(),
                'inline' => true
            ]
        ];

        // Add error message for down alerts
        if ($this->type === 'down' && $this->incident->description) {
            $fields[] = [
                'name' => 'Error',
                'value' => substr($this->incident->description, 0, 1000), // Discord limit
                'inline' => false
            ];
        }

        // Add duration for recovery
        if ($this->type === 'up' && $this->incident->resolved_at) {
            $duration = $this->incident->durationInMinutes();
            $fields[] = [
                'name' => 'Downtime Duration',
                'value' => $duration . ' minutes',
                'inline' => true
            ];
        }

        $payload = [
            'embeds' => [
                [
                    'title' => "{$emoji} {$title}",
                    'description' => "**{$monitor->name}** is {$this->type}",
                    'color' => $color,
                    'fields' => $fields,
                    'timestamp' => now()->toIso8601String(),
                    'footer' => [
                        'text' => 'Site Monitor'
                    ]
                ]
            ]
        ];

        try {
            $response = Http::post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error("Discord webhook returned error", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception("Discord webhook failed: " . $response->body());
            }

            Log::info("Discord notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send Discord notification", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
