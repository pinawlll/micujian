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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'avatar')) {
                $table->string('avatar')->nullable()->after('profile_photo');
            }
        });

        // Sinkronkan data lama jika ada
        if (Schema::hasColumn('users', 'profile_photo') && Schema::hasColumn('users', 'avatar')) {
            \Illuminate\Support\Facades\DB::statement("UPDATE users SET avatar = profile_photo WHERE avatar IS NULL AND profile_photo IS NOT NULL");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'avatar')) {
                $table->dropColumn('avatar');
            }
        });
    }
};
