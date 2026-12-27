<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skybar_reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('skybar_area_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area_name');
            $table->string('seating');
            $table->date('reservation_date');
            $table->string('reservation_time', 5);
            $table->unsignedTinyInteger('guests');
            $table->string('occasion');
            $table->text('requests')->nullable();
            $table->decimal('minimum_spend', 10, 2)->default(0);
            $table->decimal('deposit', 10, 2)->default(0);
            $table->string('status')->default('requested');
            $table->timestamps();
            $table->index(['reservation_date', 'reservation_time', 'status'], 'skybar_reservation_slot_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skybar_reservations');
    }
};
