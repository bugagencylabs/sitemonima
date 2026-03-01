<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewMonitorTypesTest extends TestCase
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

    // SSL Monitor Tests
    public function test_can_create_ssl_monitor(): void
    {
        $data = [
            'name' => 'SSL Certificate Monitor',
            'type' => 'ssl',
            'target' => 'google.com',
            'interval_minutes' => 1440,
            'config' => [
                'ssl_warning_days' => 30,
                'ssl_critical_days' => 14,
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'ssl')
            ->assertJsonPath('data.config.ssl_warning_days', 30);
    }

    public function test_ssl_monitor_accepts_hostname_or_url(): void
    {
        $urls = ['google.com', 'https://google.com', 'api.example.com:443'];

        foreach ($urls as $url) {
            $data = [
                'name' => 'SSL Test',
                'type' => 'ssl',
                'target' => $url,
            ];

            $response = $this->actingAs($this->user)
                ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

            $response->assertStatus(201);
        }
    }

    // Domain Monitor Tests
    public function test_can_create_domain_monitor(): void
    {
        $data = [
            'name' => 'Domain Expiration Monitor',
            'type' => 'domain',
            'target' => 'example.com',
            'interval_minutes' => 1440,
            'config' => [
                'domain_warning_days' => 60,
                'domain_critical_days' => 30,
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'domain');
    }

    // Keyword Monitor Tests
    public function test_can_create_keyword_monitor(): void
    {
        $data = [
            'name' => 'Content Check',
            'type' => 'keyword',
            'target' => 'https://example.com',
            'interval_minutes' => 5,
            'config' => [
                'keyword' => 'Welcome',
                'match_type' => 'contains',
                'expected_presence' => true,
                'case_sensitive' => false,
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'keyword')
            ->assertJsonPath('data.config.match_type', 'contains');
    }

    public function test_keyword_monitor_supports_different_match_types(): void
    {
        $matchTypes = ['contains', 'not_contains', 'regex', 'css_selector', 'xpath'];

        foreach ($matchTypes as $type) {
            $data = [
                'name' => "Keyword {$type}",
                'type' => 'keyword',
                'target' => 'https://example.com',
                'config' => [
                    'keyword' => 'test',
                    'match_type' => $type,
                ],
            ];

            $response = $this->actingAs($this->user)
                ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

            $response->assertStatus(201, "Failed for match type: {$type}");
        }
    }

    // JSON Schema Monitor Tests
    public function test_can_create_json_schema_monitor(): void
    {
        $data = [
            'name' => 'API Schema Validation',
            'type' => 'json_schema',
            'target' => 'https://api.example.com/health',
            'interval_minutes' => 5,
            'config' => [
                'expected_status_codes' => [200],
                'required_fields' => ['status', 'version'],
                'field_validations' => [
                    ['field' => 'status', 'rule' => 'equals', 'expected' => 'healthy'],
                ],
            ],
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'json_schema');
    }

    // Monitor Types Enumeration Tests
    public function test_all_monitor_types_are_valid(): void
    {
        $types = ['http', 'https', 'ping', 'tcp', 'udp', 'dns', 'ssl', 'domain', 'keyword', 'json_schema'];

        foreach ($types as $type) {
            $data = [
                'name' => "Test {$type}",
                'type' => $type,
                'target' => $type === 'ssl' || $type === 'domain' ? 'example.com' : 'https://example.com',
            ];

            $response = $this->actingAs($this->user)
                ->postJson("/api/organizations/{$this->organization->id}/monitors", $data);

            $response->assertStatus(201, "Failed for type: {$type}");
        }
    }

    public function test_monitor_type_has_display_name(): void
    {
        $this->assertEquals('SSL Certificate', MonitorType::getDisplayName('ssl'));
        $this->assertEquals('Domain Expiration', MonitorType::getDisplayName('domain'));
        $this->assertEquals('Keyword/Content', MonitorType::getDisplayName('keyword'));
        $this->assertEquals('JSON Schema Validation', MonitorType::getDisplayName('json_schema'));
    }

    public function test_monitor_type_has_description(): void
    {
        $this->assertStringContainsString('SSL certificate', MonitorType::getDescription('ssl'));
        $this->assertStringContainsString('domain registration', MonitorType::getDescription('domain'));
        $this->assertStringContainsString('content', MonitorType::getDescription('keyword'));
        $this->assertStringContainsString('JSON', MonitorType::getDescription('json_schema'));
    }

    // Config Storage Tests
    public function test_monitor_config_is_stored_as_json(): void
    {
        $config = [
            'custom_key' => 'custom_value',
            'nested' => ['key' => 'value'],
            'number' => 42,
        ];

        $monitor = Monitor::create([
            'organization_id' => $this->organization->id,
            'name' => 'Config Test',
            'type' => 'http',
            'target' => 'https://example.com',
            'config' => $config,
        ]);

        $this->assertEquals($config, $monitor->fresh()->config);
    }

    public function test_monitor_metadata_is_stored(): void
    {
        $monitor = Monitor::create([
            'organization_id' => $this->organization->id,
            'name' => 'Metadata Test',
            'type' => 'ssl',
            'target' => 'example.com',
        ]);

        $metadata = [
            'days_until_expiry' => 45,
            'issuer' => 'Let\'s Encrypt',
            'subject' => 'example.com',
        ];

        $monitor->update(['last_check_metadata' => $metadata]);

        $this->assertEquals($metadata, $monitor->fresh()->last_check_metadata);
    }
}
