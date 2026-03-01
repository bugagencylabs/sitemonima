<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_windows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('status')->default('scheduled'); // scheduled, active, completed, cancelled
            $table->foreignUuid('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('actual_started_at')->nullable();
            $table->timestamp('actual_ended_at')->nullable();
            $table->boolean('suppress_notifications')->default(true);
            $table->string('timezone')->default('UTC');
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['starts_at', 'ends_at']);
        });

        // Pivot table for maintenance windows and monitors
        Schema::create('maintenance_window_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('maintenance_window_id')->constrained()->onDelete('cascade');
            $table->foreignUuid('monitor_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['maintenance_window_id', 'monitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_window_monitors');
        Schema::dropIfExists('maintenance_windows');
    }
};
