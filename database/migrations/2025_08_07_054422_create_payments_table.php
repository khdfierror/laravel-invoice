<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained()->cascadeOnDelete();

            $table->string('payment_method')->default('qris'); // qris, card, va, ewallet, dll
            $table->string('payment_channel')->default('xendit'); // diset ke 'xendit'

            $table->decimal('amount', 15, 2);
            $table->decimal('fee_amount', 15, 2)->default(0);

            $table->enum('status', ['pending', 'processing', 'success', 'failed', 'expired'])->default('pending');
            $table->boolean('is_active')->default(true); // Only one active payment per invoice

            // Xendit-specific fields
            $table->string('xendit_invoice_id')->nullable();
            $table->string('xendit_external_id')->nullable();
            $table->string('xendit_payment_method')->nullable();
            $table->string('xendit_payment_channel')->nullable();
            $table->text('xendit_qr_code')->nullable(); // QR Code Image URL
            $table->string('xendit_checkout_url')->nullable(); // invoice_url dari Xendit

            // JSON data untuk tracing/debugging
            $table->json('xendit_request_data')->nullable();
            $table->json('xendit_response_data')->nullable();
            $table->json('xendit_webhook_data')->nullable();

            $table->timestamp('expired_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['invoice_id', 'is_active']);
            $table->index(['status', 'expired_at']);
            $table->index(['xendit_invoice_id']);
            $table->index(['xendit_external_id']);
        });

        Schema::create('payment_webhooks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_id')->nullable()->constrained('payments')->cascadeOnDelete();
            $table->json('data');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
