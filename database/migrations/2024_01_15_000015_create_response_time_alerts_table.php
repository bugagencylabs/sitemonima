<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('response_time_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('monitor_id')->constrained()->onDelete('cascade');
            $table->foreignUuid('organization_id')->constrained()->onDelete('cascade');
            $table->integer('threshold_ms')->default(5000); // Default 5 seconds
            $table->integer('breach_threshold')->default(3); // Number of consecutive breaches before alerting
            $table->integer('consecutive_breaches')->default(0);
            $table->timestamp('last_breach_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['monitor_id']);
            $table->index(['organization_id', 'is_active']);
            $table->unique(['monitor_id']); // One alert config per monitor
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_time_alerts');
    }
};
