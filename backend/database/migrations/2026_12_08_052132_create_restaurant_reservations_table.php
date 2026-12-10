<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurant_reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('guest_name');
            $table->string('email');
            $table->date('reservation_date');
            $table->string('reservation_time', 5);
            $table->unsignedTinyInteger('guests');
            $table->unsignedTinyInteger('table_size');
            $table->string('occasion');
            $table->string('seating');
            $table->string('package_request');
            $table->text('dietary_notes')->nullable();
            $table->text('special_requests')->nullable();
            $table->string('status')->default('requested');
            $table->timestamps();
            $table->index(['reservation_date', 'reservation_time', 'status'], 'restaurant_reservation_slot_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_reservations');
    }
};
