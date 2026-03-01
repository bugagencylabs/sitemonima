<?php

namespace Tests\Unit\Domain;

use Domain\Monitoring\Domain\ResponseTimeAlert;
use Domain\Shared\Domain\Uuid;
use PHPUnit\Framework\TestCase;

class ResponseTimeAlertTest extends TestCase
{
    public function test_can_create_response_time_alert(): void
    {
        $alert = ResponseTimeAlert::create(
            Uuid::generate(),
            Uuid::generate(),
            Uuid::generate(),
            5000,
            3
        );

        $this->assertEquals(5000, $alert->thresholdMs());
        $this->assertFalse($alert->isActive());
    }

    public function test_triggers_alert_after_consecutive_breaches(): void
    {
        $alert = $this->createAlert(thresholdMs: 1000, breachThreshold: 3);

        $alert->recordResponseTime(1500);
        $alert->recordResponseTime(2000);
        $this->assertFalse($alert->isActive());

        $result = $alert->recordResponseTime(1800);

        $this->assertTrue($alert->isActive());
        $this->assertNotNull($result);
        $this->assertEquals('threshold_exceeded', $result['type']);
    }

    public function test_triggers_recovery_event_when_alert_was_active(): void
    {
        $alert = $this->createAlert(thresholdMs: 1000, breachThreshold: 2);

        $alert->recordResponseTime(1500);
        $alert->recordResponseTime(1500);
        $this->assertTrue($alert->isActive());

        $result = $alert->recordResponseTime(800);

        $this->assertNotNull($result);
        $this->assertEquals('recovered', $result['type']);
        $this->assertFalse($alert->isActive());
    }

    public function test_can_update_threshold(): void
    {
        $alert = $this->createAlert(thresholdMs: 1000);
        $alert->updateThreshold(2000);

        $this->assertEquals(2000, $alert->thresholdMs());
        $this->assertEquals(0, $alert->consecutiveBreaches());
    }

    public function test_cannot_update_threshold_to_invalid_value(): void
    {
        $alert = $this->createAlert();
        $this->expectException(\InvalidArgumentException::class);
        $alert->updateThreshold(0);
    }

    private function createAlert(int $thresholdMs = 5000, int $breachThreshold = 3): ResponseTimeAlert
    {
        return ResponseTimeAlert::create(
            Uuid::generate(),
            Uuid::generate(),
            Uuid::generate(),
            $thresholdMs,
            $breachThreshold
        );
    }
}
