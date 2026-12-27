<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hall_request_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hall_equipment_id')->nullable()->constrained('hall_equipment')->nullOnDelete();
            $table->string('equipment_name');
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hall_request_equipment');
    }
};
