<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Models\Answer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherShowResultTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guru dapat melihat jawaban siswa (PG dan Essay) tanpa muncul "(Tidak diisi)" jika siswa telah menjawab.
     */
    public function test_teacher_can_view_student_mcq_and_essay_answers_in_show_result(): void
    {
        $guru = User::create([
            'name' => 'Guru Penguji',
            'role' => 'guru',
            'username' => 'guruuji',
            'email' => 'guruuji@test.com',
            'password' => Hash::make('password'),
        ]);

        $siswa = User::create([
            'name' => 'Siswa Penguji',
            'role' => 'siswa',
            'nis' => '20269999',
            'email' => 'siswauji@test.com',
            'password' => Hash::make('password'),
        ]);

        $exam = Exam::create([
            'teacher_id' => $guru->id,
            'title' => 'Ujian Biologi Komprehensif',
            'subject' => 'Biologi',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $qMcq = Question::create([
            'exam_id' => $exam->id,
            'type' => 'multiple_choice',
            'question' => 'Organel sel yang berfungsi untuk respirasi sel adalah?',
            'options' => [
                'A' => 'Mitokondria',
                'B' => 'Ribosom',
                'C' => 'Lisosom',
                'D' => 'Kloroplas',
            ],
            'correct_answer' => 'A',
            'order' => 1,
        ]);

        $qEssay = Question::create([
            'exam_id' => $exam->id,
            'type' => 'essay',
            'question' => 'Jelaskan apa itu fotosintesis!',
            'correct_answer' => 'proses pembentukan makanan oleh tumbuhan dengan bantuan sinar matahari',
            'accepted_variations' => 'cahaya,klorofil,daun',
            'order' => 2,
        ]);

        // Siswa submit ujian dengan jawaban PG 'A' dan Essay 'proses fotosintesis pada daun'
        $responseSubmit = $this->actingAs($siswa)->post(route('student.exams.submit', $exam->id), [
            'answers' => [
                $qMcq->id   => 'A',
                $qEssay->id => 'proses fotosintesis pada daun',
            ],
        ]);

        $attempt = ExamAttempt::where('exam_id', $exam->id)->where('student_id', $siswa->id)->first();
        $this->assertNotNull($attempt);

        // Verifikasi tabel answers terisi dengan benar
        $this->assertDatabaseHas('answers', [
            'exam_attempt_id' => $attempt->id,
            'question_id'     => $qMcq->id,
            'answer'          => 'A',
        ]);

        $this->assertDatabaseHas('answers', [
            'exam_attempt_id' => $attempt->id,
            'question_id'     => $qEssay->id,
            'answer'          => 'proses fotosintesis pada daun',
        ]);

        // Guru membuka halaman show-result untuk attempt ini
        $responseTeacher = $this->actingAs($guru)->get(route('teacher.exams.result', $attempt->id));
        $responseTeacher->assertStatus(200);

        // Pastikan jawaban siswa muncul di HTML
        $responseTeacher->assertSee('A. Mitokondria');
        $responseTeacher->assertSee('proses fotosintesis pada daun');

        // Pastikan TIDAK ADA tulisan "(Tidak diisi)" pada soal-soal yang sudah dijawab
        $content = $responseTeacher->getContent();
        $this->assertStringNotContainsString('(Tidak diisi)', $content);
    }

    /**
     * Soal yang memang tidak dijawab oleh siswa menampilkan "(Tidak diisi)".
     */
    public function test_unanswered_question_correctly_shows_tidak_diisi(): void
    {
        $guru = User::create([
            'name' => 'Guru Penguji 2',
            'role' => 'guru',
            'username' => 'guruuji2',
            'email' => 'guruuji2@test.com',
            'password' => Hash::make('password'),
        ]);

        $siswa = User::create([
            'name' => 'Siswa Penguji 2',
            'role' => 'siswa',
            'nis' => '20268888',
            'email' => 'siswauji2@test.com',
            'password' => Hash::make('password'),
        ]);

        $exam = Exam::create([
            'teacher_id' => $guru->id,
            'title' => 'Ujian Kimia',
            'subject' => 'Kimia',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $qAnswered = Question::create([
            'exam_id' => $exam->id,
            'type' => 'multiple_choice',
            'question' => 'Rumus air adalah?',
            'options' => ['A' => 'H2O', 'B' => 'CO2'],
            'correct_answer' => 'A',
            'order' => 1,
        ]);

        $qUnanswered = Question::create([
            'exam_id' => $exam->id,
            'type' => 'multiple_choice',
            'question' => 'Rumus karbon dioksida adalah?',
            'options' => ['A' => 'H2O', 'B' => 'CO2'],
            'correct_answer' => 'B',
            'order' => 2,
        ]);

        // Siswa hanya menjawab soal 1 dan mengosongkan soal 2
        $this->actingAs($siswa)->post(route('student.exams.submit', $exam->id), [
            'answers' => [
                $qAnswered->id => 'A',
            ],
        ]);

        $attempt = ExamAttempt::where('exam_id', $exam->id)->where('student_id', $siswa->id)->first();

        $responseTeacher = $this->actingAs($guru)->get(route('teacher.exams.result', $attempt->id));
        $responseTeacher->assertStatus(200);

        // Soal 1 ada jawabannya
        $responseTeacher->assertSee('A. H2O');

        // Soal 2 yang tidak diisi muncul label (Tidak diisi)
        $responseTeacher->assertSee('(Tidak diisi)');
    }
}
