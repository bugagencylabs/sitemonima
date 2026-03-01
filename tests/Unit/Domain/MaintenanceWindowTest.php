<?php

namespace Tests\Unit\Domain;

use Domain\Monitoring\Domain\MaintenanceWindow;
use Domain\Shared\Domain\DateTimeValue;
use Domain\Shared\Domain\Uuid;
use PHPUnit\Framework\TestCase;

class MaintenanceWindowTest extends TestCase
{
    public function test_can_create_maintenance_window(): void
    {
        $window = MaintenanceWindow::create(
            Uuid::generate(),
            Uuid::generate(),
            'Database Maintenance',
            'Scheduled database migration',
            DateTimeValue::now()->addHours(2),
            DateTimeValue::now()->addHours(4),
            [],
            null,
            true,
            'UTC'
        );

        $this->assertEquals('Database Maintenance', $window->title());
        $this->assertEquals('scheduled', $window->status());
        $this->assertTrue($window->suppressNotifications());
        $this->assertEquals('UTC', $window->timezone());
    }

    public function test_can_start_maintenance_window(): void
    {
        $window = $this->createScheduledWindow();

        $window->start();

        $this->assertEquals('active', $window->status());
        $this->assertNotNull($window->actualStartedAt());
    }

    public function test_cannot_start_already_active_window(): void
    {
        $window = $this->createScheduledWindow();
        $window->start();

        $this->expectException(\DomainException::class);
        $window->start();
    }

    public function test_can_complete_maintenance_window(): void
    {
        $window = $this->createScheduledWindow();
        $window->start();

        $window->complete();

        $this->assertEquals('completed', $window->status());
        $this->assertNotNull($window->actualEndedAt());
    }

    public function test_cannot_complete_not_started_window(): void
    {
        $window = $this->createScheduledWindow();

        $this->expectException(\DomainException::class);
        $window->complete();
    }

    public function test_can_cancel_scheduled_window(): void
    {
        $window = $this->createScheduledWindow();

        $window->cancel('No longer needed');

        $this->assertEquals('cancelled', $window->status());
        $this->assertNotNull($window->actualEndedAt());
    }

    public function test_can_cancel_active_window(): void
    {
        $window = $this->createScheduledWindow();
        $window->start();

        $window->cancel('Emergency rollback');

        $this->assertEquals('cancelled', $window->status());
    }

    public function test_cannot_cancel_completed_window(): void
    {
        $window = $this->createScheduledWindow();
        $window->start();
        $window->complete();

        $this->expectException(\DomainException::class);
        $window->cancel();
    }

    public function test_can_update_scheduled_window(): void
    {
        $window = $this->createScheduledWindow();

        $window->update('Updated Title', 'Updated description');

        $this->assertEquals('Updated Title', $window->title());
        $this->assertEquals('Updated description', $window->description());
    }

    public function test_cannot_update_active_window(): void
    {
        $window = $this->createScheduledWindow();
        $window->start();

        $this->expectException(\DomainException::class);
        $window->update('New Title');
    }

    public function test_affects_all_monitors_when_none_specified(): void
    {
        $window = MaintenanceWindow::create(
            Uuid::generate(),
            Uuid::generate(),
            'Test',
            null,
            DateTimeValue::now()->addHour(),
            DateTimeValue::now()->addHours(2),
            [],
            null,
            true,
            'UTC'
        );

        $anyMonitorId = Uuid::generate();
        $this->assertTrue($window->shouldAffectMonitor($anyMonitorId));
    }

    public function test_affects_only_specified_monitors(): void
    {
        $monitorId1 = Uuid::generate();
        $monitorId2 = Uuid::generate();
        $otherMonitorId = Uuid::generate();

        $window = MaintenanceWindow::create(
            Uuid::generate(),
            Uuid::generate(),
            'Test',
            null,
            DateTimeValue::now()->addHour(),
            DateTimeValue::now()->addHours(2),
            [$monitorId1, $monitorId2],
            null,
            true,
            'UTC'
        );

        $this->assertTrue($window->shouldAffectMonitor($monitorId1));
        $this->assertTrue($window->shouldAffectMonitor($monitorId2));
        $this->assertFalse($window->shouldAffectMonitor($otherMonitorId));
    }

    public function test_detects_overlapping_windows(): void
    {
        $window = $this->createScheduledWindow();

        $this->assertTrue($window->isOverlapping(
            DateTimeValue::now()->addHours(1),
            DateTimeValue::now()->addHours(3)
        ));

        $this->assertFalse($window->isOverlapping(
            DateTimeValue::now(),
            DateTimeValue::now()->addHours(1)
        ));
    }

    private function createScheduledWindow(): MaintenanceWindow
    {
        return MaintenanceWindow::create(
            Uuid::generate(),
            Uuid::generate(),
            'Test Maintenance',
            'Test description',
            DateTimeValue::now()->addHours(2),
            DateTimeValue::now()->addHours(4),
            [],
            null,
            true,
            'UTC'
        );
    }
}
