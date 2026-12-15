<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('nis')->nullable()->unique()->after('username');
            $table->enum('role', ['admin', 'guru', 'siswa'])
                ->default('siswa')
                ->after('nis');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropUnique(['nis']);
            $table->dropColumn(['username', 'nis', 'role']);
        });
    }
};