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
        // 1. Tambah kolom jenjang dan taught_classes pada tabel users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'jenjang')) {
                $table->string('jenjang', 20)->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'taught_classes')) {
                $table->json('taught_classes')->nullable()->after('kelas');
            }
        });

        // 2. Tambah kolom jenjang dan target_classes pada tabel exams
        Schema::table('exams', function (Blueprint $table) {
            if (!Schema::hasColumn('exams', 'jenjang')) {
                $table->string('jenjang', 20)->nullable()->after('subject');
            }
            if (!Schema::hasColumn('exams', 'target_classes')) {
                $table->json('target_classes')->nullable()->after('jenjang');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['jenjang', 'taught_classes']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['jenjang', 'target_classes']);
        });
    }
};
