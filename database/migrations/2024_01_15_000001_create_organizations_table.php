<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('plan')->default('free'); // free, starter, pro, enterprise
            $table->integer('max_monitors')->default(3);
            $table->integer('max_members')->default(1);
            $table->boolean('custom_branding')->default(false);
            $table->string('status')->default('active'); // active, suspended, pending
            $table->string('billing_email')->nullable();
            $table->string('logo_url')->nullable();
            $table->foreignUuid('owner_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
