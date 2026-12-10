<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('admin_api_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        DB::table('users')->where('is_admin', true)->orderBy('id')->chunk(100, function ($legacyAdmins): void {
            foreach ($legacyAdmins as $legacyAdmin) {
                DB::table('admins')->updateOrInsert(
                    ['email' => $legacyAdmin->email],
                    [
                        'name' => $legacyAdmin->name,
                        'password' => $legacyAdmin->password,
                        'is_active' => $legacyAdmin->is_active ?? true,
                        'created_at' => $legacyAdmin->created_at,
                        'updated_at' => $legacyAdmin->updated_at,
                    ],
                );
            }
        });

        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->foreignId('admin_id')->nullable()->after('user_id')->constrained('admins')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('admin_id');
        });

        Schema::dropIfExists('admin_api_tokens');
        Schema::dropIfExists('admins');
    }
};
