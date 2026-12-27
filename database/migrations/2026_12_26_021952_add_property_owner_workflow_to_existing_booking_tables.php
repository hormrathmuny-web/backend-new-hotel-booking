<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->string('role', 32)->default('admin')->after('password')->index();
        });

        Schema::create('property_owner_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_id')->constrained('admins')->cascadeOnDelete();
            $table->string('service_type', 32);
            $table->timestamps();
            $table->unique(['admin_id', 'service_type']);
            $table->index(['service_type', 'admin_id']);
        });

        foreach (['bookings', 'restaurant_reservations', 'hall_requests', 'skybar_reservations'] as $bookingTable) {
            Schema::table($bookingTable, function (Blueprint $table): void {
                $table->foreignId('property_owner_id')->nullable()->after('id')->constrained('admins')->nullOnDelete();
                $table->foreignId('approved_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('declined_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
                $table->text('decline_reason')->nullable();
                $table->timestamp('declined_at')->nullable();
                $table->foreignId('cancelled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
                $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->index(['property_owner_id', 'status']);
            });
        }

        foreach (['restaurant_reservations', 'hall_requests', 'skybar_reservations'] as $bookingTable) {
            Schema::table($bookingTable, function (Blueprint $table): void {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }

        Schema::create('booking_assignment_cursors', function (Blueprint $table): void {
            $table->string('service_type', 32)->primary();
            $table->unsignedBigInteger('last_admin_id')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_history', function (Blueprint $table): void {
            $table->id();
            $table->string('service_type', 32);
            $table->unsignedBigInteger('booking_id');
            $table->string('reference');
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('actor_role', 32);
            $table->string('action', 64);
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32)->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['service_type', 'booking_id', 'created_at'], 'booking_history_subject_index');
            $table->index(['actor_admin_id', 'created_at']);
        });

        Schema::create('booking_notifications', function (Blueprint $table): void {
            $table->id();
            $table->string('idempotency_key', 128)->unique();
            $table->string('service_type', 32);
            $table->unsignedBigInteger('booking_id');
            $table->string('reference');
            $table->string('recipient_email');
            $table->string('notification_type', 64);
            $table->string('subject');
            $table->string('status', 24)->default('queued');
            $table->unsignedInteger('attempt_count')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['service_type', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_notifications');
        Schema::dropIfExists('booking_history');
        Schema::dropIfExists('booking_assignment_cursors');

        foreach (['restaurant_reservations', 'hall_requests', 'skybar_reservations'] as $bookingTable) {
            Schema::table($bookingTable, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        foreach (['bookings', 'restaurant_reservations', 'hall_requests', 'skybar_reservations'] as $bookingTable) {
            Schema::table($bookingTable, function (Blueprint $table): void {
                $table->dropIndex(['property_owner_id', 'status']);
                $table->dropConstrainedForeignId('property_owner_id');
                $table->dropConstrainedForeignId('approved_by_admin_id');
                $table->dropConstrainedForeignId('declined_by_admin_id');
                $table->dropColumn(['approved_at', 'decline_reason', 'declined_at', 'cancelled_at', 'cancellation_reason']);
                $table->dropConstrainedForeignId('cancelled_by_admin_id');
                $table->dropConstrainedForeignId('cancelled_by_user_id');
            });
        }

        Schema::dropIfExists('property_owner_services');
        Schema::table('admins', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
