<?php

namespace App\Mail;

use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonitorAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Incident $incident,
        public string $type,
        public Monitor $monitor
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->type === 'down'
            ? "🚨 ALERT: {$this->monitor->name} is DOWN"
            : "✅ RECOVERY: {$this->monitor->name} is back UP";

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.monitor-alert',
            with: [
                'monitor' => $this->monitor,
                'incident' => $this->incident,
                'type' => $this->type,
                'duration' => $this->type === 'up' ? $this->incident->durationInMinutes() : null,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
