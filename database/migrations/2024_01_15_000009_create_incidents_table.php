<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('monitor_id')->constrained('monitors')->onDelete('cascade');
            $table->foreignUuid('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->string('severity')->default('major'); // critical, major, minor, maintenance
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('open'); // open, investigating, identified, monitoring, resolved
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['monitor_id', 'status']);
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
