<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            // Add config JSON column for monitor-specific settings
            $table->json('config')->nullable()->after('consecutive_threshold');
            
            // Add response time alert threshold directly on monitor
            $table->integer('response_time_alert_ms')->nullable()->after('config');
            
            // Add metadata column for storing check result metadata
            $table->json('last_check_metadata')->nullable()->after('response_time_alert_ms');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['config', 'response_time_alert_ms', 'last_check_metadata']);
        });
    }
};
