<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skybar_settings', function (Blueprint $table) {
            $table->id();
            $table->string('opening_time', 5)->default('16:00');
            $table->string('closing_time', 5)->default('23:00');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skybar_settings');
    }
};
