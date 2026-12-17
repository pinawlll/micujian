<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'graduation_year')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedSmallInteger('graduation_year')->nullable()->after('kelas');
            });
        }

        // Backfill tahun lulus untuk siswa yang sudah berstatus Lulus tanpa mengubah data lain
        $lulusStudents = DB::table('users')
            ->where('role', 'siswa')
            ->where('kelas', 'Lulus')
            ->whereNull('graduation_year')
            ->get(['id', 'updated_at']);

        foreach ($lulusStudents as $student) {
            $year = $student->updated_at
                ? (int) date('Y', strtotime((string) $student->updated_at))
                : (int) date('Y');

            DB::table('users')
                ->where('id', $student->id)
                ->update(['graduation_year' => $year]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'graduation_year')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('graduation_year');
            });
        }
    }
};
