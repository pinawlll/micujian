<?php

use App\Models\Exam;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyeragamkan seluruh data kelas lama (seperti Kelas 7B, Kelas 9A, Kelas 10 IPA,
     * Kelas 12 IPS, X-A) ke 6 kelas standar: Kelas 7-9 (MTs) dan Kelas 10-12 (MA).
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            $users = DB::table('users')->select('id', 'kelas', 'taught_classes')->get();

            foreach ($users as $user) {
                $updates = [];

                if (Schema::hasColumn('users', 'kelas') && $user->kelas !== null && trim((string) $user->kelas) !== '') {
                    $normalizedKelas = Exam::normalizeClassName($user->kelas);
                    if ($normalizedKelas !== $user->kelas) {
                        $updates['kelas'] = $normalizedKelas;
                    }
                }

                if (Schema::hasColumn('users', 'taught_classes') && $user->taught_classes !== null) {
                    $decoded = is_string($user->taught_classes)
                        ? json_decode($user->taught_classes, true)
                        : $user->taught_classes;

                    if (is_array($decoded)) {
                        $normalizedTaught = Exam::normalizeClassList($decoded);
                        $encoded = json_encode($normalizedTaught);
                        if ($encoded !== $user->taught_classes) {
                            $updates['taught_classes'] = $encoded;
                        }
                    }
                }

                if (!empty($updates)) {
                    DB::table('users')->where('id', $user->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('exams') && Schema::hasColumn('exams', 'target_classes')) {
            $exams = DB::table('exams')->select('id', 'target_classes')->get();

            foreach ($exams as $exam) {
                if ($exam->target_classes === null) {
                    continue;
                }

                $decoded = is_string($exam->target_classes)
                    ? json_decode($exam->target_classes, true)
                    : $exam->target_classes;

                if (is_array($decoded)) {
                    $normalizedTargets = Exam::normalizeClassList($decoded);
                    $encoded = json_encode($normalizedTargets);
                    if ($encoded !== $exam->target_classes) {
                        DB::table('exams')->where('id', $exam->id)->update([
                            'target_classes' => $encoded,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Normalisasi dari kelas peminatan/paralel ke 6 kelas standar tidak dikembalikan secara otomatis.
    }
};
