<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->string('name');
            $table->string('type'); // http, https, ping, tcp, udp, dns
            $table->string('target');
            $table->string('method')->nullable(); // GET, POST, etc.
            $table->json('headers')->nullable();
            $table->text('body')->nullable();
            $table->integer('interval_minutes')->default(5);
            $table->integer('timeout_seconds')->default(30);
            $table->json('expected_status_codes')->nullable();
            $table->integer('consecutive_threshold')->default(2);
            $table->string('current_status')->default('pending'); // up, down, pending, paused
            $table->integer('consecutive_failures')->default(0);
            $table->integer('consecutive_successes')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->timestamp('last_status_change_at')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['organization_id', 'enabled', 'next_check_at']);
            $table->index(['enabled', 'next_check_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
