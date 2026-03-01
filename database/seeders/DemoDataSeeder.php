<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Creating demo data...');

        // Create plans if not exist
        $this->createPlans();

        // Create demo organization with full data
        $this->createDemoOrganization();

        $this->command->info('Demo data created successfully!');
    }

    private function createPlans(): void
    {
        $plans = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'description' => 'Perfect for personal projects',
                'price' => 0,
                'interval' => 'month',
                'max_monitors' => 3,
                'max_users' => 1,
                'max_status_pages' => 0,
                'check_interval_minutes' => 5,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For small teams',
                'price' => 1000,
                'interval' => 'month',
                'max_monitors' => 10,
                'max_users' => 5,
                'max_status_pages' => 1,
                'check_interval_minutes' => 1,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'For growing businesses',
                'price' => 2900,
                'interval' => 'month',
                'max_monitors' => 50,
                'max_users' => 20,
                'max_status_pages' => 5,
                'check_interval_minutes' => 1,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'For large organizations',
                'price' => 9900,
                'interval' => 'month',
                'max_monitors' => 200,
                'max_users' => 100,
                'max_status_pages' => 20,
                'check_interval_minutes' => 1,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], $plan);
        }

        $this->command->info('Created ' . count($plans) . ' plans');
    }

    private function createDemoOrganization(): void
    {
        // Create admin user
        $admin = User::create([
            'name' => 'Demo Admin',
            'email' => 'admin@demo.com',
            'password' => Hash::make('demo123'),
            'email_verified_at' => now(),
        ]);

        // Create organization
        $org = Organization::create([
            'name' => 'Demo Corporation',
            'slug' => 'demo-corp',
            'owner_id' => $admin->id,
        ]);

        $org->members()->attach($admin->id, ['role' => 'owner']);

        // Create subscription
        $proPlan = Plan::where('slug', 'pro')->first();
        Subscription::create([
            'organization_id' => $org->id,
            'plan_id' => $proPlan->id,
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        // Create team members
        $roles = ['admin', 'member', 'viewer'];
        foreach ($roles as $index => $role) {
            $user = User::create([
                'name' => "Demo " . ucfirst($role),
                'email' => "{$role}@demo.com",
                'password' => Hash::make('demo123'),
                'email_verified_at' => now(),
            ]);
            $org->members()->attach($user->id, ['role' => $role]);
        }

        $this->command->info('Created demo organization with team');
        $this->command->info('Login: admin@demo.com / demo123');
    }
}
