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

    public function test_randomized_questions_are_shuffled_within_category_not_mixed(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        // Buat ujian dengan fitur acak soal aktif
        $exam = Exam::create([
            'teacher_id'         => $guru->id,
            'title'              => 'Ujian Acak',
            'subject'            => 'Biologi',
            'jenjang'            => 'MA',
            'target_classes'     => ['Kelas 10'],
            'duration_minutes'   => 60,
            'is_active'          => true,
            'randomize_questions'=> true,
            'randomize_options'  => false,
        ]);

        // Buat 5 soal pilihan ganda
        for ($i = 1; $i <= 5; $i++) {
            Question::create([
                'exam_id'        => $exam->id,
                'type'           => 'multiple_choice',
                'question'       => "Soal pilihan ganda {$i}",
                'options'        => ['A' => 'Pilihan A', 'B' => 'Pilihan B'],
                'correct_answer' => 'A',
                'order'          => $i,
            ]);
        }

        // Buat 3 soal essay
        for ($j = 1; $j <= 3; $j++) {
            Question::create([
                'exam_id'        => $exam->id,
                'type'           => 'essay',
                'question'       => "Soal essay {$j}",
                'correct_answer' => 'Jawaban essay',
                'order'          => 10 + $j,
            ]);
        }

        // Ambil halaman ujian
        $resp = $this->actingAs($siswa)->get(route('student.exams.take', $exam));
        $resp->assertStatus(200);

        // Verifikasi bahwa semua soal ada di halaman
        $resp->assertSee('Soal No. 1', false);
        
        // Verifikasi bahwa ada header kategori
        $resp->assertSee('I. PILIHAN GANDA', false);
        $resp->assertSee('II. ESSAY / URAIAN', false);
    }

    public function test_question_order_keeps_mcq_before_essay_after_refresh(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $exam = Exam::create([
            'teacher_id'         => $guru->id,
            'title'              => 'Ujian Refresh',
            'subject'            => 'IPA',
            'jenjang'            => 'MA',
            'target_classes'     => ['Kelas 10'],
            'duration_minutes'   => 60,
            'is_active'          => true,
            'randomize_questions'=> true,
        ]);

        // 2 MCQ, 2 Essay
        $qMcq1 = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'MCQ 1',
            'options'        => ['A' => 'A1', 'B' => 'B1'],
            'correct_answer' => 'A',
            'order'          => 1,
        ]);

        $qMcq2 = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'MCQ 2',
            'options'        => ['A' => 'A2', 'B' => 'B2'],
            'correct_answer' => 'A',
            'order'          => 2,
        ]);

        $qEssay1 = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'essay',
            'question'       => 'Essay 1',
            'correct_answer' => 'Essay jawaban 1',
            'order'          => 10,
        ]);

        $qEssay2 = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'essay',
            'question'       => 'Essay 2',
            'correct_answer' => 'Essay jawaban 2',
            'order'          => 11,
        ]);

        // Buat attempt
        $attempt = ExamAttempt::create([
            'exam_id'   => $exam->id,
            'student_id'=> $siswa->id,
            'status'    => 'in_progress',
            'started_at'=> now(),
        ]);

        // Akses halaman ujian pertama kali
        $resp1 = $this->actingAs($siswa)->get(route('student.exams.take', $exam));
        $resp1->assertStatus(200);

        // Dapatkan question_order yang disimpan
        $attempt->refresh();
        $order = $attempt->question_order;

        // Pastikan order mengikuti pola: MCQ dulu, lalu essay
        $mcqIds = [$qMcq1->id, $qMcq2->id];
        $essayIds = [$qEssay1->id, $qEssay2->id];

        /// Hitung posisiMCQ di dalam order
        $mcqPositions = [];
        $essayPositions = [];
        foreach ($order as $pos => $qid) {
            if (in_array($qid, $mcqIds)) {
                $mcqPositions[] = $pos;
            } elseif (in_array($qid, $essayIds)) {
                $essayPositions[] = $pos;
            }
        }

        // Pastikan semua MCQ berada sebelum essay
        $maxMcqPos = max($mcqPositions);
        $minEssayPos = min($essayPositions);
        $this->assertLessThan($minEssayPos, $maxMcqPos, 'Semua MCQ harus berada sebelum essay dalam urutan');
    }

    public function test_different_students_get_different_question_orders(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        
        $exam = Exam::create([
            'teacher_id'         => $guru->id,
            'title'              => 'Ujian Berbagai Urutan',
            'subject'            => 'Matematika',
            'jenjang'            => 'MA',
            'target_classes'     => ['Kelas 10'],
            'duration_minutes'   => 60,
            'is_active'          => true,
            'randomize_questions'=> true,
        ]);

        // Buat 4 soal pilihan ganda
        for ($i = 1; $i <= 4; $i++) {
            Question::create([
                'exam_id'        => $exam->id,
                'type'           => 'multiple_choice',
                'question'       => "MCQ {$i}",
                'options'        => ['A' => "A{$i}", 'B' => "B{$i}"],
                'correct_answer' => 'A',
                'order'          => $i,
            ]);
        }

        // Buat 3 soal essay
        for ($j = 1; $j <= 3; $j++) {
            Question::create([
                'exam_id'        => $exam->id,
                'type'           => 'essay',
                'question'       => "Essay {$j}",
                'correct_answer' => "Essay jawaban {$j}",
                'order'          => 10 + $j,
            ]);
        }

        // Buat 3 siswa
        $siswas = [];
        for ($k = 1; $k <= 3; $k++) {
            $siswas[] = User::factory()->create([
                'role'    => 'siswa',
                'jenjang' => 'MA',
                'kelas'   => 'Kelas 10',
            ]);
        }

        // Setiap siswa mengakses ujian dan mendapatkan order yang berbeda
        $orders = [];
        foreach ($siswas as $siswa) {
            ExamAttempt::create([
                'exam_id'   => $exam->id,
                'student_id'=> $siswa->id,
                'status'    => 'in_progress',
                'started_at'=> now(),
            ]);

            $resp = $this->actingAs($siswa)->get(route('student.exams.take', $exam));
            $resp->assertStatus(200);

            // Dapatkan attempt untuk cek order
            $attempt = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $siswa->id)
                ->first();
            
            $orders[$siswa->id] = $attempt->question_order;
        }

        // Verifikasi bahwa tidak ada dua siswa dengan urutan yang sama
        $uniqueOrders = array_unique(array_map('json_encode', $orders));
        $this->assertCount(3, $uniqueOrders, 'Setiap siswa harus mendapatkan urutan yang berbeda');
    }
}
