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
            $table->string('profile_photo')->nullable()->after('email');
            $table->string('kelas')->nullable()->after('nis');
            $table->string('nip')->nullable()->after('username');
        });

        // Sinkronisasi data awal: isi NIP dari username untuk pengguna guru yang sudah ada
        \Illuminate\Support\Facades\DB::table('users')
            ->where('role', 'guru')
            ->whereNull('nip')
            ->update([
                'nip' => \Illuminate\Support\Facades\DB::raw('username')
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['profile_photo', 'kelas', 'nip']);
        });
    }
};
