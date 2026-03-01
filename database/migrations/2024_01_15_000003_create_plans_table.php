<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('price_cents');
            $table->string('interval'); // monthly, yearly
            $table->integer('max_monitors');
            $table->integer('max_users');
            $table->integer('max_status_pages');
            $table->integer('check_interval_minutes')->default(5);
            $table->boolean('custom_branding')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Insert default plans
        DB::table('plans')->insert([
            [
                'id' => (string) \Illuminate\Support\Str::uuid(),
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
                'id' => (string) \Illuminate\Support\Str::uuid(),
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
                'id' => (string) \Illuminate\Support\Str::uuid(),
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
                'id' => (string) \Illuminate\Support\Str::uuid(),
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
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
