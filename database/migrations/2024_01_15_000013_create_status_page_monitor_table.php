<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_page_monitor', function (Blueprint $table) {
            $table->foreignUuid('status_page_id')->constrained('status_pages')->onDelete('cascade');
            $table->foreignUuid('monitor_id')->constrained('monitors')->onDelete('cascade');
            $table->integer('display_order')->default(0);
            $table->boolean('show_uptime')->default(true);
            $table->timestamps();

            $table->primary(['status_page_id', 'monitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_page_monitor');
    }
};
