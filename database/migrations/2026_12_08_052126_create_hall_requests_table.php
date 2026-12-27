<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hall_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('request_type', 20);
            $table->string('status')->default('requested');
            $table->foreignId('hall_venue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('venue_name');
            $table->string('event_type');
            $table->date('event_date');
            $table->string('start_time', 5);
            $table->unsignedTinyInteger('duration_hours');
            $table->unsignedSmallInteger('guests');
            $table->string('seating');
            $table->foreignId('hall_catering_option_id')->nullable()->constrained()->nullOnDelete();
            $table->string('catering_name');
            $table->foreignId('hall_package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('package_name');
            $table->decimal('estimate_total', 10, 2);
            $table->decimal('estimate_deposit', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hall_requests');
    }
};
