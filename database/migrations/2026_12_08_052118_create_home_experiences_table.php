<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_experiences', function (Blueprint $table) {
            $table->id();
            $table->string('number', 5);
            $table->string('title');
            $table->text('description');
            $table->string('label');
            $table->string('href');
            $table->string('image');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_experiences');
    }
};
