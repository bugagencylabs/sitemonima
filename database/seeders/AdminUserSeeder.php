<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Create admin user
        $admin = User::updateOrCreate(
            ['email' => 'admin@sitemonitor.io'],
            [
                'name' => 'System Administrator',
                'password_hash' => Hash::make('admin123'),
                'email_verified_at' => now(),
            ]
        );

        // Create default organization
        $organization = Organization::updateOrCreate(
            ['slug' => 'admin-org'],
            [
                'name' => 'Admin Organization',
                'plan' => 'enterprise',
                'max_monitors' => 200,
                'max_members' => 100,
                'custom_branding' => true,
                'owner_id' => $admin->id,
            ]
        );

        // Add admin as owner
        OrganizationMember::updateOrCreate(
            [
                'organization_id' => $organization->id,
                'user_id' => $admin->id,
            ],
            [
                'role' => 'owner',
                'joined_at' => now(),
            ]
        );

        $this->command->info('Admin user created:');
        $this->command->info('  Email: admin@sitemonitor.io');
        $this->command->info('  Password: admin123');
        $this->command->info('  Organization: ' . $organization->name);
    }
}
