<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_notification_channel', function (Blueprint $table) {
            $table->foreignUuid('monitor_id')->constrained('monitors')->onDelete('cascade');
            $table->foreignUuid('notification_channel_id')->constrained('notification_channels')->onDelete('cascade');
            $table->boolean('on_up')->default(true);
            $table->boolean('on_down')->default(true);
            $table->timestamps();

            $table->primary(['monitor_id', 'notification_channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_notification_channel');
    }
};
