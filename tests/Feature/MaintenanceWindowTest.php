<?php

namespace Tests\Feature;

use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceWindowTest extends TestCase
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

    public function test_can_list_maintenance_windows(): void
    {
        MaintenanceWindow::factory()->count(3)->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/maintenance-windows");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data');
    }

    public function test_can_create_maintenance_window(): void
    {
        $monitor = Monitor::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $data = [
            'title' => 'Database Migration',
            'description' => 'Scheduled maintenance',
            'starts_at' => now()->addHour()->toIso8601String(),
            'ends_at' => now()->addHours(3)->toIso8601String(),
            'monitor_ids' => [$monitor->id],
            'suppress_notifications' => true,
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/maintenance-windows", $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Database Migration')
            ->assertJsonPath('data.status', 'scheduled');

        $this->assertDatabaseHas('maintenance_windows', [
            'organization_id' => $this->organization->id,
            'title' => 'Database Migration',
        ]);
    }

    public function test_cannot_create_overlapping_maintenance_window(): void
    {
        $existingWindow = MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(3),
        ]);

        $data = [
            'title' => 'Overlapping Window',
            'starts_at' => now()->addHours(2)->toIso8601String(),
            'ends_at' => now()->addHours(4)->toIso8601String(),
        ];

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/maintenance-windows", $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['starts_at']);
    }

    public function test_can_view_maintenance_window_details(): void
    {
        $window = MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/maintenance-windows/{$window->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $window->id);
    }

    public function test_can_update_scheduled_maintenance_window(): void
    {
        $window = MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/organizations/{$this->organization->id}/maintenance-windows/{$window->id}", [
                'title' => 'Updated Title',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Title');
    }

    public function test_cannot_update_active_maintenance_window(): void
    {
        $window = MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)
            ->putJson("/api/organizations/{$this->organization->id}/maintenance-windows/{$window->id}", [
                'title' => 'Updated Title',
            ]);

        $response->assertStatus(403);
    }

    public function test_can_cancel_maintenance_window(): void
    {
        $window = MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($this->user)
            ->postJson("/api/organizations/{$this->organization->id}/maintenance-windows/{$window->id}/cancel", [
                'reason' => 'No longer needed',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_can_delete_scheduled_maintenance_window(): void
    {
        $window = MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($this->user)
            ->deleteJson("/api/organizations/{$this->organization->id}/maintenance-windows/{$window->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('maintenance_windows', ['id' => $window->id]);
    }

    public function test_can_get_current_maintenance_windows(): void
    {
        // Active window
        MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'status' => 'active',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        // Future window
        MaintenanceWindow::factory()->create([
            'organization_id' => $this->organization->id,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
        ]);

        $response = $this->actingAs($this->user)
            ->getJson("/api/organizations/{$this->organization->id}/maintenance-windows/current");

        $response->assertStatus(200)
            ->assertJsonPath('data.in_maintenance', true)
            ->assertJsonCount(1, 'data.windows');
    }

    public function test_unauthorized_user_cannot_access_maintenance_windows(): void
    {
        $otherUser = User::factory()->create();
        
        $response = $this->actingAs($otherUser)
            ->getJson("/api/organizations/{$this->organization->id}/maintenance-windows");

        $response->assertStatus(403);
    }
}
