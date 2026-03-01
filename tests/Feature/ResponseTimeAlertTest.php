<?php

namespace Tests\Feature;

use App\Models\Monitor;
use App\Models\Organization;
use App\Models\ResponseTimeAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResponseTimeAlertTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Organization $organization;
    private Monitor $monitor;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->organization = Organization::factory()->create();
        $this->organization->members()->attach($this->user->id, ['role' => 'owner']);
        
        $this->monitor = Monitor::factory()->create([
            'organization_id' => $this->organization->id,
        ]);
    }

    public function test_can_create_response_time_alert(): void
    {
        $data = [
            'threshold_ms' => 5000,
            'breach_threshold' => 3,
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.threshold_ms', 5000)
            ->assertJsonPath('data.breach_threshold', 3);

        $this->assertDatabaseHas('response_time_alerts', [
            'monitor_id' => $this->monitor->id,
            'threshold_ms' => 5000,
        ]);
    }

    public function test_can_update_response_time_alert(): void
    {
        $alert = ResponseTimeAlert::factory()->create([
            'monitor_id' => $this->monitor->id,
            'organization_id' => $this->organization->id,
            'threshold_ms' => 3000,
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert", [
                'threshold_ms' => 2000,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.threshold_ms', 2000);
    }

    public function test_can_delete_response_time_alert(): void
    {
        $alert = ResponseTimeAlert::factory()->create([
            'monitor_id' => $this->monitor->id,
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('response_time_alerts', ['id' => $alert->id]);
    }

    public function test_can_view_response_time_alert(): void
    {
        $alert = ResponseTimeAlert::factory()->create([
            'monitor_id' => $this->monitor->id,
            'organization_id' => $this->organization->id,
            'threshold_ms' => 4000,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert");

        $response->assertStatus(200)
            ->assertJsonPath('data.threshold_ms', 4000);
    }

    public function test_can_list_all_response_time_alerts(): void
    {
        ResponseTimeAlert::factory()->count(3)->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/response-time-alerts");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_get_active_alerts(): void
    {
        // Active alert
        ResponseTimeAlert::factory()->create([
            'organization_id' => $this->organization->id,
            'is_active' => true,
        ]);

        // Inactive alert
        ResponseTimeAlert::factory()->create([
            'organization_id' => $this->organization->id,
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/response-time-alerts/active");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_active', true);
    }

    public function test_can_get_response_time_alert_stats(): void
    {
        ResponseTimeAlert::factory()->count(5)->create([
            'organization_id' => $this->organization->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/response-time-alerts/stats");

        $response->assertStatus(200)
            ->assertJsonPath('data.total_configured', 5)
            ->assertJsonPath('data.currently_active', 5);
    }

    public function test_validates_threshold_ms_range(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert", [
                'threshold_ms' => 0, // Invalid
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['threshold_ms']);
    }

    public function test_validates_threshold_ms_maximum(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert", [
                'threshold_ms' => 100000, // Exceeds max of 60000
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['threshold_ms']);
    }

    public function test_cannot_create_duplicate_alert_for_monitor(): void
    {
        // First alert
        $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert", [
                'threshold_ms' => 5000,
            ])->assertStatus(201);

        // Second alert for same monitor - should update existing
        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/monitors/{$this->monitor->id}/response-time-alert", [
                'threshold_ms' => 3000,
            ]);

        $response->assertStatus(201);
        
        // Should only have one alert for this monitor
        $this->assertDatabaseCount('response_time_alerts', 1);
        $this->assertDatabaseHas('response_time_alerts', [
            'monitor_id' => $this->monitor->id,
            'threshold_ms' => 3000,
        ]);
    }
}
