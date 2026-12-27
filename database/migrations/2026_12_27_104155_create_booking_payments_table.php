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
        Schema::create('booking_payments', function (Blueprint $table): void {
            $table->id();
            $table->string('service_type', 32);
            $table->unsignedBigInteger('booking_id');
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('booking_reference');
            $table->string('payment_reference', 64)->unique();
            $table->string('payment_method', 24)->default('khqr');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('merchant_reference', 64)->unique();
            $table->char('qr_md5', 32)->nullable()->unique();
            $table->string('transaction_reference', 128)->nullable()->unique();
            $table->string('status', 24)->default('pending');
            $table->string('verification_status', 24)->default('unverified');
            $table->json('verification_details')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['service_type', 'booking_id']);
            $table->index('booking_reference');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_payments');
    }
};
