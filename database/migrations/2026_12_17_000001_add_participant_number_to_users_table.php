<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'participant_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('participant_number', 32)->nullable()->unique()->after('nis');
            });
        }

        // Backfill nomor peserta untuk siswa yang sudah terdaftar secara urut
        $students = DB::table('users')
            ->where('role', 'siswa')
            ->orderBy('id', 'asc')
            ->get(['id', 'participant_number']);

        $seq = 0;
        foreach ($students as $student) {
            if (!empty($student->participant_number) && preg_match('/^MIC-(\d+)$/', $student->participant_number, $m)) {
                $seq = max($seq, (int) $m[1]);
                continue;
            }

            $seq++;
            $number = 'MIC-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            DB::table('users')
                ->where('id', $student->id)
                ->update(['participant_number' => $number]);
        }

        if (Schema::hasTable('institution_settings')) {
            $existing = DB::table('institution_settings')
                ->where('key', 'participant_number_last_seq')
                ->first();

            if ($existing) {
                $current = (int) $existing->value;
                if ($seq > $current) {
                    DB::table('institution_settings')
                        ->where('key', 'participant_number_last_seq')
                        ->update(['value' => (string) $seq, 'updated_at' => now()]);
                }
            } else {
                DB::table('institution_settings')->insert([
                    'key'        => 'participant_number_last_seq',
                    'value'      => (string) $seq,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'participant_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['participant_number']);
                $table->dropColumn('participant_number');
            });
        }

        if (Schema::hasTable('institution_settings')) {
            DB::table('institution_settings')
                ->where('key', 'participant_number_last_seq')
                ->delete();
        }
    }
};
