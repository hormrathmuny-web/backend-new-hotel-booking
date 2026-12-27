<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('hotel_name')->default('StayEasy');
            $table->string('address')->default('');
            $table->string('phone', 50)->default('');
            $table->string('email')->default('');
            $table->string('hero_image')->nullable();
            $table->string('story_image')->nullable();
            $table->string('gathering_image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
