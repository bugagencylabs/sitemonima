<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained('organizations')->onDelete('cascade');
            $table->foreignUuid('subscription_id')->constrained('subscriptions');
            $table->integer('amount_cents');
            $table->string('currency')->default('USD');
            $table->string('status'); // pending, completed, failed, refunded
            $table->string('payment_provider')->nullable();
            $table->string('payment_provider_payment_id')->nullable();
            $table->string('invoice_url')->nullable();
            $table->string('receipt_url')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
