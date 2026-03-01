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

class SendPushoverNotification implements ShouldQueue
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
        $userKey = $config['user_key'] ?? null;
        $appToken = $config['app_token'] ?? null;
        $priority = $config['priority'] ?? 0;

        if (!$userKey || !$appToken) {
            Log::error("Pushover notification missing credentials", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        $isDown = $this->type === 'down';

        $title = $isDown ? "🚨 {$monitor->name} DOWN" : "✅ {$monitor->name} UP";
        $message = $isDown 
            ? "Monitor is not responding. Error: " . substr($this->incident->description ?? 'Unknown', 0, 200)
            : "Monitor has recovered.";

        // Add duration for recovery
        if (!$isDown && $this->incident->resolved_at) {
            $duration = $this->incident->durationInMinutes();
            $message .= " Downtime: {$duration} minutes.";
        }

        // Priority: -2 to 2 (2 = emergency, requires acknowledgement)
        if ($isDown && $priority < 1) {
            $priority = 1; // High priority for down alerts
        }

        $payload = [
            'token' => $appToken,
            'user' => $userKey,
            'title' => $title,
            'message' => $message,
            'priority' => $priority,
            'url' => config('app.url') . '/monitors/' . $monitor->id,
            'url_title' => 'View Monitor',
        ];

        // Emergency priority requires retry and expire
        if ($priority == 2) {
            $payload['retry'] = 60; // Retry every 60 seconds
            $payload['expire'] = 3600; // Expire after 1 hour
        }

        try {
            $response = Http::asForm()->post('https://api.pushover.net/1/messages.json', $payload);

            if (!$response->successful()) {
                Log::error("Pushover API error", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                throw new \Exception("Pushover API failed: " . $response->body());
            }

            Log::info("Pushover notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send Pushover notification", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
