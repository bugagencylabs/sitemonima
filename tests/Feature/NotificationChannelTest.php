<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationChannelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->organization = Organization::factory()->create();
        $this->organization->members()->attach($this->user->id, ['role' => 'owner']);
    }

    public function test_can_list_notification_channels(): void
    {
        NotificationChannel::factory()->count(3)->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/notification-channels");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_email_notification_channel(): void
    {
        $data = [
            'name' => 'DevOps Email',
            'type' => 'email',
            'config' => ['email' => 'devops@example.com'],
            'is_enabled' => true,
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/notification-channels", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'DevOps Email')
            ->assertJsonPath('data.type', 'email');
    }

    public function test_can_create_telegram_notification_channel(): void
    {
        $data = [
            'name' => 'Telegram Alerts',
            'type' => 'telegram',
            'config' => [
                'bot_token' => '123456789:ABCdefGHIjklMNOpqrSTUvwxyz',
                'chat_id' => '-1001234567890',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/notification-channels", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'telegram');
    }

    public function test_can_create_pagerduty_notification_channel(): void
    {
        $data = [
            'name' => 'PagerDuty Integration',
            'type' => 'pagerduty',
            'config' => [
                'routing_key' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                'severity' => 'critical',
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/notification-channels", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'pagerduty');
    }

    public function test_can_create_webhook_notification_channel(): void
    {
        $data = [
            'name' => 'Custom Webhook',
            'type' => 'webhook',
            'config' => [
                'webhook_url' => 'https://example.com/webhook',
                'secret' => 'my-secret',
                'headers' => ['X-Custom' => 'Value'],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/notification-channels", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'webhook');
    }

    public function test_can_update_notification_channel(): void
    {
        $channel = NotificationChannel::factory()->create([
            'organization_id' => $this->organization->id,
            'name' => 'Old Name',
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/organizations/{$this->organization->id}/notification-channels/{$channel->id}", [
                'name' => 'New Name',
                'config' => ['email' => 'new@example.com'],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'New Name');
    }

    public function test_can_delete_notification_channel(): void
    {
        $channel = NotificationChannel::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/organizations/{$this->organization->id}/notification-channels/{$channel->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('notification_channels', ['id' => $channel->id]);
    }

    public function test_can_attach_monitor_to_channel(): void
    {
        $channel = NotificationChannel::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $monitor = Monitor::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/notification-channels/{$channel->id}/monitors", [
                'monitor_id' => $monitor->id,
                'on_up' => true,
                'on_down' => true,
            ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('monitor_notification_channel', [
            'monitor_id' => $monitor->id,
            'notification_channel_id' => $channel->id,
        ]);
    }

    public function test_can_detach_monitor_from_channel(): void
    {
        $channel = NotificationChannel::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $monitor = Monitor::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $channel->monitors()->attach($monitor->id);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/organizations/{$this->organization->id}/notification-channels/{$channel->id}/monitors/{$monitor->id}");

        $response->assertStatus(200);
        
        $this->assertDatabaseMissing('monitor_notification_channel', [
            'monitor_id' => $monitor->id,
            'notification_channel_id' => $channel->id,
        ]);
    }

    public function test_requires_valid_channel_type(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/notification-channels", [
                'name' => 'Invalid Channel',
                'type' => 'invalid_type',
                'config' => [],
            ]);

        $response->assertStatus(422);
    }

    public function test_channel_types_have_config_schema(): void
    {
        $types = ['email', 'slack', 'discord', 'telegram', 'teams', 'pagerduty', 'webhook'];

        foreach ($types as $type) {
            $schema = NotificationChannel::getTypeConfigSchema($type);
            $this->assertIsArray($schema);
            $this->assertNotEmpty($schema);
        }
    }
}
