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

class SendTelegramNotification implements ShouldQueue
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
        $botToken = $config['bot_token'] ?? null;
        $chatId = $config['chat_id'] ?? null;

        if (!$botToken || !$chatId) {
            Log::error("Telegram notification missing credentials", [
                'channel' => $this->channel->id,
                'has_bot_token' => !empty($botToken),
                'has_chat_id' => !empty($chatId)
            ]);
            return;
        }

        $monitor = $this->incident->monitor;
        $emoji = $this->type === 'down' ? '🚨' : '✅';
        $statusText = $this->type === 'down' ? 'DOWN' : 'UP';
        $title = $this->type === 'down' ? 'Alert: Monitor Down' : 'Resolved: Monitor Up';

        // Build message with Markdown formatting
        $message = "{$emoji} *{$title}*\n\n";
        $message .= "*Monitor:* {$monitor->name}\n";
        $message .= "*URL:* {$monitor->url}\n";
        $message .= "*Status:* {$statusText}\n";
        $message .= "*Time:* " . now()->toDateTimeString() . "\n";

        // Add error message for down alerts
        if ($this->type === 'down' && $this->incident->description) {
            $error = substr($this->incident->description, 0, 500);
            $message .= "\n*Error:*\n```\n{$error}\n```\n";
        }

        // Add duration for recovery
        if ($this->type === 'up' && $this->incident->resolved_at) {
            $duration = $this->incident->durationInMinutes();
            $message .= "\n*Downtime Duration:* {$duration} minutes\n";
        }

        // Add monitor details link
        $appUrl = config('app.url');
        $monitorUrl = "{$appUrl}/monitors/{$monitor->id}";
        $message .= "\n[View Monitor]({$monitorUrl})";

        try {
            $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'disable_web_page_preview' => true,
            ]);

            if (!$response->successful()) {
                $errorData = $response->json();
                Log::error("Telegram API returned error", [
                    'status' => $response->status(),
                    'error' => $errorData['description'] ?? 'Unknown error'
                ]);
                throw new \Exception("Telegram API failed: " . ($errorData['description'] ?? $response->body()));
            }

            Log::info("Telegram notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type,
                'chat_id' => $chatId
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send Telegram notification", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}
