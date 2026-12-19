<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concierge_inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('attraction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('attraction_name');
            $table->string('activity');
            $table->date('preferred_date')->nullable();
            $table->unsignedSmallInteger('guests');
            $table->string('contact');
            $table->text('notes')->nullable();
            $table->string('status')->default('requested');
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('concierge_inquiries');
    }
};
