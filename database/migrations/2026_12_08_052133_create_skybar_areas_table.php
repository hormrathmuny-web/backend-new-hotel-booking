<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skybar_areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('style');
            $table->unsignedTinyInteger('capacity');
            $table->decimal('minimum_spend', 10, 2)->default(0);
            $table->decimal('deposit', 10, 2)->default(0);
            $table->string('image');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skybar_areas');
    }
};
