<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'id' => (string) Str::uuid(),
                'name' => 'Free',
                'slug' => 'free',
                'description' => 'Perfect for personal projects',
                'price_cents' => 0,
                'interval' => 'monthly',
                'max_monitors' => 3,
                'max_users' => 1,
                'max_status_pages' => 0,
                'check_interval_minutes' => 5,
                'custom_branding' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For small teams',
                'price_cents' => 1000,
                'interval' => 'monthly',
                'max_monitors' => 10,
                'max_users' => 5,
                'max_status_pages' => 1,
                'check_interval_minutes' => 1,
                'custom_branding' => false,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'For growing businesses',
                'price_cents' => 2900,
                'interval' => 'monthly',
                'max_monitors' => 50,
                'max_users' => 20,
                'max_status_pages' => 5,
                'check_interval_minutes' => 1,
                'custom_branding' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'For large organizations',
                'price_cents' => 9900,
                'interval' => 'monthly',
                'max_monitors' => 200,
                'max_users' => 100,
                'max_status_pages' => 20,
                'check_interval_minutes' => 1,
                'custom_branding' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('plans')->updateOrInsert(
                ['slug' => $plan['slug']],
                $plan
            );
        }

        $this->command->info('Plans seeded successfully!');
    }
}
