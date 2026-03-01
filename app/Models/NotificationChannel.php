<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class NotificationChannel extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'config',
        'is_enabled',
    ];

    protected $casts = [
        'config' => 'array',
        'is_enabled' => 'boolean',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class, 'monitor_notification_channel')
            ->withPivot(['on_up', 'on_down']);
    }

    public function isEmail(): bool
    {
        return $this->type === 'email';
    }

    public function isSlack(): bool
    {
        return $this->type === 'slack';
    }

    public function isDiscord(): bool
    {
        return $this->type === 'discord';
    }

    public function isTelegram(): bool
    {
        return $this->type === 'telegram';
    }

    public function isTeams(): bool
    {
        return $this->type === 'teams';
    }

    public function isPagerDuty(): bool
    {
        return $this->type === 'pagerduty';
    }

    public function isWebhook(): bool
    {
        return $this->type === 'webhook';
    }

    public function getWebhookUrl(): ?string
    {
        return $this->config['webhook_url'] ?? null;
    }

    public function getEmail(): ?string
    {
        return $this->config['email'] ?? null;
    }

    public static function getAvailableTypes(): array
    {
        return [
            'email' => 'Email',
            'slack' => 'Slack',
            'discord' => 'Discord',
            'telegram' => 'Telegram',
            'teams' => 'Microsoft Teams',
            'pagerduty' => 'PagerDuty',
            'webhook' => 'Generic Webhook',
        ];
    }

    public static function getTypeConfigSchema(string $type): array
    {
        return match ($type) {
            'email' => [
                ['name' => 'email', 'label' => 'Email Address', 'type' => 'email', 'required' => true],
            ],
            'slack' => [
                ['name' => 'webhook_url', 'label' => 'Webhook URL', 'type' => 'url', 'required' => true],
            ],
            'discord' => [
                ['name' => 'webhook_url', 'label' => 'Webhook URL', 'type' => 'url', 'required' => true],
            ],
            'telegram' => [
                ['name' => 'bot_token', 'label' => 'Bot Token', 'type' => 'text', 'required' => true],
                ['name' => 'chat_id', 'label' => 'Chat ID', 'type' => 'text', 'required' => true],
            ],
            'teams' => [
                ['name' => 'webhook_url', 'label' => 'Webhook URL', 'type' => 'url', 'required' => true],
            ],
            'pagerduty' => [
                ['name' => 'routing_key', 'label' => 'Routing Key (Integration Key)', 'type' => 'text', 'required' => true],
                ['name' => 'severity', 'label' => 'Default Severity', 'type' => 'select', 'options' => ['critical', 'error', 'warning', 'info'], 'required' => false],
            ],
            'webhook' => [
                ['name' => 'webhook_url', 'label' => 'Webhook URL', 'type' => 'url', 'required' => true],
                ['name' => 'secret', 'label' => 'Secret (for HMAC signature)', 'type' => 'text', 'required' => false],
                ['name' => 'headers', 'label' => 'Custom Headers (JSON)', 'type' => 'json', 'required' => false],
                ['name' => 'payload_template', 'label' => 'Custom Payload Template (JSON with {{variables}})', 'type' => 'textarea', 'required' => false],
            ],
            default => [],
        };
    }
}
