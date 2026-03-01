<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * System Admin Seeder
 * 
 * Creates system administrator users with full access to the admin panel
 * and billing management features.
 */
class SystemAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating system administrators...');

        // Create Super Admin
        $superAdmin = $this->createAdminUser([
            'email' => 'superadmin@sitemonitor.io',
            'name' => 'Super Administrator',
            'password' => 'superadmin123',
            'is_admin' => true,
            'is_system_admin' => true,
        ]);

        // Create Billing Admin
        $billingAdmin = $this->createAdminUser([
            'email' => 'billing@sitemonitor.io',
            'name' => 'Billing Administrator',
            'password' => 'billing123',
            'is_admin' => true,
            'is_system_admin' => true,
        ]);

        // Create Support Admin
        $supportAdmin = $this->createAdminUser([
            'email' => 'support@sitemonitor.io',
            'name' => 'Support Administrator',
            'password' => 'support123',
            'is_admin' => true,
            'is_system_admin' => false, // Regular admin, not system admin
        ]);

        $this->command->info('');
        $this->command->info('==============================================');
        $this->command->info('  SYSTEM ADMINISTRATORS CREATED');
        $this->command->info('==============================================');
        $this->command->info('');
        $this->command->info('Super Admin:');
        $this->command->info('  Email: superadmin@sitemonitor.io');
        $this->command->info('  Password: superadmin123');
        $this->command->info('  Access: Full system access');
        $this->command->info('');
        $this->command->info('Billing Admin:');
        $this->command->info('  Email: billing@sitemonitor.io');
        $this->command->info('  Password: billing123');
        $this->command->info('  Access: Full billing management');
        $this->command->info('');
        $this->command->info('Support Admin:');
        $this->command->info('  Email: support@sitemonitor.io');
        $this->command->info('  Password: support123');
        $this->command->info('  Access: Regular admin (not system admin)');
        $this->command->info('');
        $this->command->info('==============================================');
    }

    /**
     * Create an admin user
     */
    private function createAdminUser(array $data): User
    {
        $user = User::updateOrCreate(
            ['email' => $data['email']],
            [
                'id' => (string) Str::uuid(),
                'name' => $data['name'],
                'password_hash' => Hash::make($data['password']),
                'email_verified_at' => now(),
                'is_admin' => $data['is_admin'] ?? false,
                'is_system_admin' => $data['is_system_admin'] ?? false,
                'timezone' => 'UTC',
            ]
        );

        // Create admin organization if it doesn't exist
        $orgSlug = 'admin-' . Str::slug($data['name']);
        $organization = Organization::updateOrCreate(
            ['slug' => $orgSlug],
            [
                'id' => (string) Str::uuid(),
                'name' => $data['name'] . ' Organization',
                'plan' => 'enterprise',
                'max_monitors' => 200,
                'max_members' => 100,
                'custom_branding' => true,
                'status' => 'active',
                'billing_email' => $data['email'],
                'owner_id' => $user->id,
            ]
        );

        // Add user as owner
        OrganizationMember::updateOrCreate(
            [
                'organization_id' => $organization->id,
                'user_id' => $user->id,
            ],
            [
                'id' => (string) Str::uuid(),
                'role' => 'owner',
                'joined_at' => now(),
            ]
        );

        return $user;
    }
}
