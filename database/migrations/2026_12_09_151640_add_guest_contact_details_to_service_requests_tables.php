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
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('phone', 30)->default('')->after('email');
        });

        Schema::table('restaurant_reservations', function (Blueprint $table): void {
            $table->string('phone', 30)->default('')->after('email');
        });

        Schema::table('hall_requests', function (Blueprint $table): void {
            $table->string('guest_name', 100)->default('')->after('status');
            $table->string('email', 150)->default('')->after('guest_name');
            $table->string('phone', 30)->default('')->after('email');
        });

        Schema::table('skybar_reservations', function (Blueprint $table): void {
            $table->string('guest_name', 100)->default('')->after('status');
            $table->string('email', 150)->default('')->after('guest_name');
            $table->string('phone', 30)->default('')->after('email');
        });

        Schema::table('concierge_inquiries', function (Blueprint $table): void {
            $table->string('guest_name', 100)->default('')->after('contact');
            $table->string('email', 150)->default('')->after('guest_name');
            $table->string('phone', 30)->default('')->after('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('phone');
        });

        Schema::table('restaurant_reservations', function (Blueprint $table): void {
            $table->dropColumn('phone');
        });

        Schema::table('hall_requests', function (Blueprint $table): void {
            $table->dropColumn(['guest_name', 'email', 'phone']);
        });

        Schema::table('skybar_reservations', function (Blueprint $table): void {
            $table->dropColumn(['guest_name', 'email', 'phone']);
        });

        Schema::table('concierge_inquiries', function (Blueprint $table): void {
            $table->dropColumn(['guest_name', 'email', 'phone']);
        });
    }
};
