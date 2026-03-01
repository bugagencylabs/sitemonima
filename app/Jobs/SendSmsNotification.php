<?php

namespace App\Jobs;

use App\Models\Incident;
use App\Models\NotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class SendSmsNotification implements ShouldQueue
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
        $toNumber = $config['phone_number'] ?? null;
        $fromNumber = config('services.twilio.from');

        if (!$toNumber) {
            Log::error("SMS notification missing phone number", ['channel' => $this->channel->id]);
            return;
        }

        $monitor = $this->incident->monitor;
        $statusText = $this->type === 'down' ? 'DOWN' : 'UP';
        $emoji = $this->type === 'down' ? '🚨' : '✅';

        // SMS is limited to 160 chars, keep it brief
        $message = "{$emoji} {$monitor->name} is {$statusText}. ";
        
        if ($this->type === 'down') {
            $message .= "Error: " . substr($this->incident->description ?? 'Unknown', 0, 50);
        } else {
            $duration = $this->incident->resolved_at ? $this->incident->durationInMinutes() : 0;
            $message .= "Downtime: {$duration}min";
        }

        try {
            $twilio = new Client(
                config('services.twilio.sid'),
                config('services.twilio.token')
            );

            $twilio->messages->create($toNumber, [
                'from' => $fromNumber,
                'body' => $message,
            ]);

            Log::info("SMS notification sent", [
                'monitor' => $monitor->id,
                'type' => $this->type,
                'to' => $toNumber
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send SMS notification", [
                'error' => $e->getMessage(),
                'to' => $toNumber
            ]);
            throw $e;
        }
    }
}
