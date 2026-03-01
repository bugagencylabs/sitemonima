<?php

namespace Database\Seeders;

use App\Models\CheckResult;
use App\Models\Incident;
use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\Organization;
use App\Models\ResponseTimeAlert;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FeatureTestSeeder extends Seeder
{
    public function run(): void
    {
        // Create test user
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@sitemonitor.io',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Create organization
        $org = Organization::create([
            'name' => 'Test Organization',
            'slug' => 'test-org',
            'owner_id' => $user->id,
        ]);

        // Add user as owner
        $org->members()->attach($user->id, ['role' => 'owner']);

        $this->command->info('Created test user and organization');

        // Create monitors for each type
        $this->createMonitors($org);

        // Create notification channels
        $this->createNotificationChannels($org);

        // Create maintenance windows
        $this->createMaintenanceWindows($org);

        // Create response time alerts
        $this->createResponseTimeAlerts($org);

        // Create incidents and check results
        $this->createIncidentsAndResults($org);

        $this->command->info('Feature test data created successfully!');
        $this->command->info("Login: test@sitemonitor.io / password");
    }

    private function createMonitors(Organization $org): void
    {
        $monitors = [
            [
                'name' => 'Google SSL Certificate',
                'type' => 'ssl',
                'target' => 'google.com',
                'config' => ['ssl_warning_days' => 30, 'ssl_critical_days' => 14],
            ],
            [
                'name' => 'Example Domain Expiration',
                'type' => 'domain',
                'target' => 'example.com',
                'config' => ['domain_warning_days' => 60, 'domain_critical_days' => 30],
            ],
            [
                'name' => 'Homepage Content Check',
                'type' => 'keyword',
                'target' => 'https://example.com',
                'config' => [
                    'keyword' => 'Example Domain',
                    'match_type' => 'contains',
                    'expected_presence' => true,
                    'case_sensitive' => false,
                ],
            ],
            [
                'name' => 'API Health Check',
                'type' => 'json_schema',
                'target' => 'https://api.github.com',
                'config' => [
                    'expected_status_codes' => [200],
                    'required_fields' => ['current_user_url'],
                ],
            ],
            [
                'name' => 'Main Website',
                'type' => 'https',
                'target' => 'https://example.com',
            ],
            [
                'name' => 'API Endpoint',
                'type' => 'http',
                'target' => 'http://httpbin.org/get',
            ],
        ];

        foreach ($monitors as $monitorData) {
            Monitor::create([
                'organization_id' => $org->id,
                'name' => $monitorData['name'],
                'type' => $monitorData['type'],
                'target' => $monitorData['target'],
                'interval_minutes' => 5,
                'timeout_seconds' => 30,
                'consecutive_threshold' => 2,
                'current_status' => 'up',
                'enabled' => true,
                'config' => $monitorData['config'] ?? null,
                'next_check_at' => now()->addMinutes(5),
            ]);
        }

        $this->command->info('Created ' . count($monitors) . ' test monitors');
    }

    private function createNotificationChannels(Organization $org): void
    {
        $channels = [
            [
                'name' => 'DevOps Email',
                'type' => 'email',
                'config' => ['email' => 'devops@example.com'],
            ],
            [
                'name' => 'Slack Alerts',
                'type' => 'slack',
                'config' => ['webhook_url' => 'https://hooks.slack.com/services/T00000000/B00000000/XXXXXXXXXXXXXXXXXXXXXXXX'],
            ],
            [
                'name' => 'Discord Alerts',
                'type' => 'discord',
                'config' => ['webhook_url' => 'https://discord.com/api/webhooks/000000000000000000/xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'],
            ],
            [
                'name' => 'Telegram Bot',
                'type' => 'telegram',
                'config' => [
                    'bot_token' => '123456789:ABCdefGHIjklMNOpqrSTUvwxyz',
                    'chat_id' => '-1001234567890',
                ],
            ],
            [
                'name' => 'Microsoft Teams',
                'type' => 'teams',
                'config' => ['webhook_url' => 'https://outlook.office.com/webhook/xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx@xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx/IncomingWebhook/xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx/xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'],
            ],
            [
                'name' => 'PagerDuty',
                'type' => 'pagerduty',
                'config' => [
                    'routing_key' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                    'severity' => 'critical',
                ],
            ],
            [
                'name' => 'Custom Webhook',
                'type' => 'webhook',
                'config' => [
                    'webhook_url' => 'https://example.com/webhook',
                    'secret' => 'my-webhook-secret',
                ],
            ],
        ];

        foreach ($channels as $channelData) {
            NotificationChannel::create([
                'organization_id' => $org->id,
                'name' => $channelData['name'],
                'type' => $channelData['type'],
                'config' => $channelData['config'],
                'is_enabled' => true,
            ]);
        }

        // Attach channels to monitors
        $monitors = Monitor::where('organization_id', $org->id)->get();
        $channelIds = NotificationChannel::where('organization_id', $org->id)->pluck('id');

        foreach ($monitors as $monitor) {
            $monitor->notificationChannels()->attach($channelIds, [
                'on_up' => true,
                'on_down' => true,
            ]);
        }

        $this->command->info('Created ' . count($channels) . ' notification channels');
    }

    private function createMaintenanceWindows(Organization $org): void
    {
        $windows = [
            [
                'title' => 'Scheduled Database Maintenance',
                'description' => 'Routine database optimization and backup',
                'starts_at' => now()->addDays(2),
                'ends_at' => now()->addDays(2)->addHours(2),
                'status' => 'scheduled',
            ],
            [
                'title' => 'Server Migration',
                'description' => 'Migrating to new infrastructure',
                'starts_at' => now()->subHours(2),
                'ends_at' => now()->addHours(2),
                'status' => 'active',
            ],
            [
                'title' => 'Past Maintenance',
                'description' => 'Completed system updates',
                'starts_at' => now()->subDays(3),
                'ends_at' => now()->subDays(3)->addHours(2),
                'status' => 'completed',
                'actual_started_at' => now()->subDays(3),
                'actual_ended_at' => now()->subDays(3)->addHours(1, 45),
            ],
        ];

        $monitors = Monitor::where('organization_id', $org->id)->take(3)->pluck('id');

        foreach ($windows as $windowData) {
            $window = MaintenanceWindow::create([
                'organization_id' => $org->id,
                'title' => $windowData['title'],
                'description' => $windowData['description'],
                'starts_at' => $windowData['starts_at'],
                'ends_at' => $windowData['ends_at'],
                'status' => $windowData['status'],
                'actual_started_at' => $windowData['actual_started_at'] ?? null,
                'actual_ended_at' => $windowData['actual_ended_at'] ?? null,
                'suppress_notifications' => true,
                'timezone' => 'UTC',
            ]);

            // Attach first 3 monitors
            $window->monitors()->attach($monitors);
        }

        $this->command->info('Created ' . count($windows) . ' maintenance windows');
    }

    private function createResponseTimeAlerts(Organization $org): void
    {
        $monitors = Monitor::where('organization_id', $org->id)->take(3)->get();

        foreach ($monitors as $index => $monitor) {
            ResponseTimeAlert::create([
                'monitor_id' => $monitor->id,
                'organization_id' => $org->id,
                'threshold_ms' => [1000, 2000, 3000][$index],
                'breach_threshold' => 3,
                'consecutive_breaches' => $index === 1 ? 2 : 0,
                'is_active' => $index === 1,
            ]);
        }

        $this->command->info('Created ' . count($monitors) . ' response time alerts');
    }

    private function createIncidentsAndResults(Organization $org): void
    {
        $monitors = Monitor::where('organization_id', $org->id)->get();

        foreach ($monitors as $monitor) {
            // Create check results
            for ($i = 0; $i < 10; $i++) {
                CheckResult::create([
                    'monitor_id' => $monitor->id,
                    'status' => $i < 8 ? 'up' : 'down',
                    'status_code' => $i < 8 ? 200 : 500,
                    'response_time_ms' => rand(100, 5000),
                    'error_message' => $i < 8 ? null : 'Connection timeout',
                    'checked_at' => now()->subMinutes($i * 5),
                    'metadata' => [
                        'server' => 'nginx',
                        'cache_status' => 'HIT',
                    ],
                ]);
            }

            // Create an incident for one monitor
            if ($monitor->type === 'https') {
                $incident = Incident::create([
                    'monitor_id' => $monitor->id,
                    'organization_id' => $org->id,
                    'title' => "{$monitor->name} is down",
                    'description' => 'Connection timeout after 30 seconds',
                    'status' => 'resolved',
                    'severity' => 'major',
                    'started_at' => now()->subDays(1),
                    'resolved_at' => now()->subDays(1)->addMinutes(15),
                ]);

                // Add incident updates
                $incident->updates()->create([
                    'status' => 'investigating',
                    'message' => 'We are investigating the connectivity issue.',
                    'user_id' => null,
                    'created_at' => now()->subDays(1),
                ]);

                $incident->updates()->create([
                    'status' => 'identified',
                    'message' => 'Issue identified: DNS resolution problem.',
                    'user_id' => null,
                    'created_at' => now()->subDays(1)->addMinutes(5),
                ]);

                $incident->updates()->create([
                    'status' => 'resolved',
                    'message' => 'Issue resolved. DNS cache cleared.',
                    'user_id' => null,
                    'created_at' => now()->subDays(1)->addMinutes(15),
                ]);
            }
        }

        $this->command->info('Created check results and sample incident');
    }
}
