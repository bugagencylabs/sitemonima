<?php

namespace App\Jobs;

use App\Mail\MonitorAlertMail;
use App\Models\Incident;
use App\Models\NotificationChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendEmailNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public NotificationChannel $channel,
        public Incident $incident,
        public string $type // 'up' or 'down'
    ) {}

    public function handle(): void
    {
        $config = $this->channel->config;
        $email = $config['email'] ?? null;

        if (!$email) {
            Log::error("Email notification missing email address", ['channel' => $this->channel->id]);
            return;
        }

        try {
            Mail::to($email)->send(new MonitorAlertMail(
                incident: $this->incident,
                type: $this->type,
                monitor: $this->incident->monitor
            ));

            Log::info("Email notification sent", [
                'email' => $email,
                'monitor' => $this->incident->monitor->id,
                'type' => $this->type
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send email notification", [
                'email' => $email,
                'error' => $e->getMessage()
            ]);
            throw $e; // Allow retry
        }
    }
}
