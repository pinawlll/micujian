<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentStatusAndTakeUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_history_and_result_show_teacher_status_and_note(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $examVisible = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Fiqih',
            'subject'          => 'Fiqih',
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 10'],
            'duration_minutes' => 60,
            'is_active'        => true,
            'show_result'      => true,
        ]);

        $attemptRemedial = ExamAttempt::create([
            'exam_id'        => $examVisible->id,
            'student_id'     => $siswa->id,
            'status'         => 'submitted',
            'score'          => 55,
            'started_at'     => now()->subMinutes(40),
            'submitted_at'   => now()->subMinutes(5),
            'teacher_status' => 'Remedial / Ujian Ulang',
            'teacher_note'   => 'Harap mengulang materi bab zakat.',
        ]);

        $examHidden = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Akidah',
            'subject'          => 'Akidah',
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 10'],
            'duration_minutes' => 60,
            'is_active'        => true,
            'show_result'      => false,
        ]);

        $attemptDiskualifikasi = ExamAttempt::create([
            'exam_id'        => $examHidden->id,
            'student_id'     => $siswa->id,
            'status'         => 'submitted',
            'score'          => 0,
            'started_at'     => now()->subMinutes(30),
            'submitted_at'   => now()->subMinutes(2),
            'teacher_status' => 'Diskualifikasi',
            'teacher_note'   => 'Terdeteksi membuka aplikasi lain berulang kali.',
        ]);

        $examDefault = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Bahasa Arab',
            'subject'          => 'Bahasa Arab',
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 10'],
            'duration_minutes' => 60,
            'is_active'        => true,
            'show_result'      => true,
        ]);

        $attemptDefault = ExamAttempt::create([
            'exam_id'      => $examDefault->id,
            'student_id'   => $siswa->id,
            'status'       => 'submitted',
            'score'        => 90,
            'started_at'   => now()->subMinutes(20),
            'submitted_at' => now()->subMinutes(1),
        ]);

        // Halaman Riwayat Ujian Siswa
        $historyResp = $this->actingAs($siswa)->get(route('student.exams.history'));
        $historyResp->assertStatus(200);
        $historyResp->assertSee('Remedial / Ujian Ulang');
        $historyResp->assertSee('bg-blue-100 text-blue-800 border-blue-200', false);
        $historyResp->assertSee('Harap mengulang materi bab zakat.');
        $historyResp->assertSee('Diskualifikasi');
        $historyResp->assertSee('bg-rose-100 text-rose-800 border-rose-200', false);
        $historyResp->assertSee('Terdeteksi membuka aplikasi lain berulang kali.');
        $historyResp->assertSee('Selesai');

        // Halaman Detail Hasil Ujian Siswa (show_result = true)
        $resultVisibleResp = $this->actingAs($siswa)->get(route('student.exams.result', $attemptRemedial));
        $resultVisibleResp->assertStatus(200);
        $resultVisibleResp->assertSee('Remedial / Ujian Ulang');
        $resultVisibleResp->assertSee('bg-blue-100 text-blue-800 border-blue-200', false);
        $resultVisibleResp->assertSee('Harap mengulang materi bab zakat.');

        // Halaman Detail Hasil Ujian Siswa (show_result = false)
        $resultHiddenResp = $this->actingAs($siswa)->get(route('student.exams.result', $attemptDiskualifikasi));
        $resultHiddenResp->assertStatus(200);
        $resultHiddenResp->assertSee('Diskualifikasi');
        $resultHiddenResp->assertSee('bg-rose-100 text-rose-800 border-rose-200', false);
        $resultHiddenResp->assertSee('Terdeteksi membuka aplikasi lain berulang kali.');

        // Halaman Detail Hasil Ujian Siswa (tanpa teacher_status -> Selesai)
        $resultDefaultResp = $this->actingAs($siswa)->get(route('student.exams.result', $attemptDefault));
        $resultDefaultResp->assertStatus(200);
        $resultDefaultResp->assertSee('Status: Selesai');
    }

    public function test_take_exam_violation_warning_has_no_motion_animations(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 8',
        ]);

        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Hadits',
            'subject'          => 'Hadits',
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 8'],
            'duration_minutes' => 60,
            'is_active'        => true,
        ]);

        Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'Contoh pertanyaan',
            'options'        => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
            'order'          => 1,
        ]);

        $resp = $this->actingAs($siswa)->get(route('student.exams.take', $exam));
        $resp->assertStatus(200);
        $resp->assertSee('id="warning-tab-modal"', false);
        $resp->assertSee('border-rose-500', false);
        $resp->assertSee('Peringatan Integritas Ujian!');
        $resp->assertDontSee('animate-bounce');
        $resp->assertDontSee('animate-pulse');
        $resp->assertDontSee('animate-shake');
    }
}
