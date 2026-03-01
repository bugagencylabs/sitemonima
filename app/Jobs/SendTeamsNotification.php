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

class SendTeamsNotification implements ShouldQueue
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
            Log::error("Teams notification missing webhook URL", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        $isDown = $this->type === 'down';
        
        // Teams uses Adaptive Cards format
        $color = $isDown ? 'attention' : 'good';
        $emoji = $isDown ? '🚨' : '✅';
        $title = $isDown ? 'Monitor Down Alert' : 'Monitor Recovered';
        $statusText = strtoupper($this->type);

        $facts = [
            ['title' => 'Monitor', 'value' => $monitor->name],
            ['title' => 'URL', 'value' => $monitor->url],
            ['title' => 'Status', 'value' => $statusText],
            ['title' => 'Time', 'value' => now()->toDateTimeString()],
        ];

        // Add error message for down alerts
        if ($isDown && $this->incident->description) {
            $facts[] = [
                'title' => 'Error',
                'value' => substr($this->incident->description, 0, 500)
            ];
        }

        // Add duration for recovery
        if (!$isDown && $this->incident->resolved_at) {
            $duration = $this->incident->durationInMinutes();
            $facts[] = [
                'title' => 'Downtime Duration',
                'value' => "{$duration} minutes"
            ];
        }

        $payload = [
            '@type' => 'MessageCard',
            '@context' => 'https://schema.org/extensions',
            'themeColor' => $isDown ? 'ff0000' : '00ff00',
            'summary' => "{$emoji} {$title}: {$monitor->name}",
            'sections' => [
                [
                    'activityTitle' => "{$emoji} {$title}",
                    'activitySubtitle' => "Site Monitor Alert",
                    'facts' => $facts,
                    'markdown' => true
                ]
            ],
            'potentialAction' => [
                [
                    '@type' => 'OpenUri',
                    'name' => 'View Monitor',
                    'targets' => [
                        [
                            'os' => 'default',
                            'uri' => config('app.url') . '/monitors/' . $monitor->id
                        ]
                    ]
                ]
            ]
        ];

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json'
            ])->post($webhookUrl, $payload);

            if (!$response->successful()) {
                Log::error("Teams webhook returned error", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception("Teams webhook failed: " . $response->body());
            }

            Log::info("Teams notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send Teams notification", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
