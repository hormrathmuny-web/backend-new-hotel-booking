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
        Schema::table('room_types', function (Blueprint $table) {
            $table->string('size')->nullable();
            $table->unsignedTinyInteger('max_adults')->default(4);
            $table->unsignedTinyInteger('max_children')->default(4);
            $table->json('photos')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('room_types', function (Blueprint $table) {
            $table->dropColumn(['size', 'max_adults', 'max_children', 'photos']);
        });
    }
};
