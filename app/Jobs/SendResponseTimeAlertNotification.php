<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\ResponseTimeAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendResponseTimeAlertNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public ResponseTimeAlert $alert,
        public Monitor $monitor,
        public int $responseTimeMs,
        public string $type // 'threshold_exceeded' or 'recovered'
    ) {}

    public function handle(): void
    {
        $channels = $this->monitor->notificationChannels()
            ->where('is_enabled', true)
            ->get();

        Log::info("Sending response time alert notifications", [
            'monitor' => $this->monitor->id,
            'alert' => $this->alert->id,
            'type' => $this->type,
            'response_time' => $this->responseTimeMs,
            'threshold' => $this->alert->threshold_ms,
            'channel_count' => $channels->count()
        ]);

        foreach ($channels as $channel) {
            match ($channel->type) {
                'email' => $this->sendEmail($channel),
                'slack' => $this->sendSlack($channel),
                'discord' => $this->sendDiscord($channel),
                'telegram' => $this->sendTelegram($channel),
                'teams' => $this->sendTeams($channel),
                'pagerduty' => $this->sendPagerDuty($channel),
                default => Log::warning("Unknown channel type for response time alert", ['type' => $channel->type])
            };
        }
    }

    private function sendEmail(NotificationChannel $channel): void
    {
        // Implementation depends on your email setup
        // This would typically dispatch SendEmailNotification with response time specific content
        Log::info("Dispatching response time email notification", [
            'monitor' => $this->monitor->id,
            'channel' => $channel->id
        ]);
    }

    private function sendSlack(NotificationChannel $channel): void
    {
        $config = $channel->config;
        $webhookUrl = $config['webhook_url'] ?? null;

        if (!$webhookUrl) return;

        $monitor = $this->monitor;
        $threshold = $this->alert->threshold_ms;
        $responseTime = $this->responseTimeMs;
        $overage = round($responseTime / $threshold, 2);

        if ($this->type === 'threshold_exceeded') {
            $color = 'warning';
            $emoji = '⏱️';
            $title = 'Response Time Alert';
            $text = "{$emoji} *{$title}*: {$monitor->name}\n";
            $text .= "Response time ({$responseTime}ms) exceeds threshold ({$threshold}ms) by {$overage}x";
        } else {
            $color = 'good';
            $emoji = '✅';
            $title = 'Response Time Recovered';
            $text = "{$emoji} *{$title}*: {$monitor->name}\n";
            $text .= "Response time ({$responseTime}ms) is now below threshold ({$threshold}ms)";
        }

        $payload = [
            'text' => $text,
            'attachments' => [
                [
                    'color' => $color,
                    'fields' => [
                        ['title' => 'Monitor', 'value' => $monitor->name, 'short' => true],
                        ['title' => 'URL', 'value' => $monitor->url, 'short' => true],
                        ['title' => 'Response Time', 'value' => "{$responseTime}ms", 'short' => true],
                        ['title' => 'Threshold', 'value' => "{$threshold}ms", 'short' => true],
                        ['title' => 'Status', 'value' => $this->type === 'threshold_exceeded' ? 'SLOW' : 'NORMAL', 'short' => true],
                    ],
                    'footer' => 'Site Monitor - Response Time Alert',
                    'ts' => now()->timestamp
                ]
            ]
        ];

        \Illuminate\Support\Facades\Http::post($webhookUrl, $payload);
    }

    private function sendDiscord(NotificationChannel $channel): void
    {
        $config = $channel->config;
        $webhookUrl = $config['webhook_url'] ?? null;

        if (!$webhookUrl) return;

        $monitor = $this->monitor;
        $threshold = $this->alert->threshold_ms;
        $responseTime = $this->responseTimeMs;

        if ($this->type === 'threshold_exceeded') {
            $color = 0xffa500; // Orange
            $emoji = '⏱️';
            $title = 'Response Time Alert';
        } else {
            $color = 0x00ff00; // Green
            $emoji = '✅';
            $title = 'Response Time Recovered';
        }

        $payload = [
            'embeds' => [
                [
                    'title' => "{$emoji} {$title}",
                    'description' => "**{$monitor->name}** response time alert",
                    'color' => $color,
                    'fields' => [
                        ['name' => 'Monitor', 'value' => $monitor->name, 'inline' => true],
                        ['name' => 'URL', 'value' => $monitor->url, 'inline' => true],
                        ['name' => 'Response Time', 'value' => "{$responseTime}ms", 'inline' => true],
                        ['name' => 'Threshold', 'value' => "{$threshold}ms", 'inline' => true],
                    ],
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => 'Site Monitor - Response Time Alert']
                ]
            ]
        ];

        \Illuminate\Support\Facades\Http::post($webhookUrl, $payload);
    }

    private function sendTelegram(NotificationChannel $channel): void
    {
        $config = $channel->config;
        $botToken = $config['bot_token'] ?? null;
        $chatId = $config['chat_id'] ?? null;

        if (!$botToken || !$chatId) return;

        $monitor = $this->monitor;
        $threshold = $this->alert->threshold_ms;
        $responseTime = $this->responseTimeMs;

        if ($this->type === 'threshold_exceeded') {
            $emoji = '⏱️';
            $title = 'Response Time Alert';
        } else {
            $emoji = '✅';
            $title = 'Response Time Recovered';
        }

        $message = "{$emoji} *{$title}*\n\n";
        $message .= "*Monitor:* {$monitor->name}\n";
        $message .= "*URL:* {$monitor->url}\n";
        $message .= "*Response Time:* {$responseTime}ms\n";
        $message .= "*Threshold:* {$threshold}ms\n";
        $message .= "*Status:* " . ($this->type === 'threshold_exceeded' ? 'SLOW ⚠️' : 'NORMAL ✓') . "\n";

        \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'Markdown',
        ]);
    }

    private function sendTeams(NotificationChannel $channel): void
    {
        // Similar to Slack but with Teams format
        $config = $channel->config;
        $webhookUrl = $config['webhook_url'] ?? null;

        if (!$webhookUrl) return;

        $monitor = $this->monitor;
        $threshold = $this->alert->threshold_ms;
        $responseTime = $this->responseTimeMs;

        $color = $this->type === 'threshold_exceeded' ? 'ff8c00' : '00ff00';
        $emoji = $this->type === 'threshold_exceeded' ? '⏱️' : '✅';
        $title = $this->type === 'threshold_exceeded' ? 'Response Time Alert' : 'Response Time Recovered';

        $payload = [
            '@type' => 'MessageCard',
            '@context' => 'https://schema.org/extensions',
            'themeColor' => $color,
            'summary' => "{$emoji} {$title}: {$monitor->name}",
            'sections' => [
                [
                    'activityTitle' => "{$emoji} {$title}",
                    'activitySubtitle' => 'Site Monitor - Response Time Alert',
                    'facts' => [
                        ['title' => 'Monitor', 'value' => $monitor->name],
                        ['title' => 'URL', 'value' => $monitor->url],
                        ['title' => 'Response Time', 'value' => "{$responseTime}ms"],
                        ['title' => 'Threshold', 'value' => "{$threshold}ms"],
                        ['title' => 'Status', 'value' => $this->type === 'threshold_exceeded' ? 'SLOW' : 'NORMAL'],
                    ],
                    'markdown' => true
                ]
            ]
        ];

        \Illuminate\Support\Facades\Http::withHeaders([
            'Content-Type' => 'application/json'
        ])->post($webhookUrl, $payload);
    }

    private function sendPagerDuty(NotificationChannel $channel): void
    {
        // PagerDuty typically only cares about critical issues
        // Response time alerts are usually lower priority
        if ($this->type !== 'threshold_exceeded') {
            return;
        }

        $config = $channel->config;
        $routingKey = $config['routing_key'] ?? null;

        if (!$routingKey) return;

        $monitor = $this->monitor;
        $dedupKey = "sitemonitor-response-time-{$monitor->id}";

        $payload = [
            'routing_key' => $routingKey,
            'event_action' => 'trigger',
            'dedup_key' => $dedupKey,
            'payload' => [
                'summary' => "High response time on {$monitor->name}: {$this->responseTimeMs}ms",
                'severity' => 'warning',
                'source' => $monitor->url,
                'component' => $monitor->name,
                'custom_details' => [
                    'response_time_ms' => $this->responseTimeMs,
                    'threshold_ms' => $this->alert->threshold_ms,
                    'monitor_id' => $monitor->id,
                ]
            ]
        ];

        \Illuminate\Support\Facades\Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Token token=' . $routingKey
        ])->post('https://events.pagerduty.com/v2/enqueue', $payload);
    }
}
