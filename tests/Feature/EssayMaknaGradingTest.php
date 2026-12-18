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

class EssayMaknaGradingTest extends TestCase
{
    use RefreshDatabase;

    protected User $guru;
    protected User $siswa;
    protected Exam $exam;
    protected Question $qMcq;
    protected Question $qEssay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::create([
            'name' => 'Ustadz Ahmad',
            'role' => 'guru',
            'username' => 'guru_ahmad',
            'email' => 'ahmad@mic.sch.id',
            'password' => Hash::make('password'),
        ]);

        $this->siswa = User::create([
            'name' => 'Fulan bin Fulan',
            'role' => 'siswa',
            'nis' => '12345678',
            'jenjang' => 'MA',
            'kelas' => 'Kelas 10',
            'email' => 'fulan@mic.sch.id',
            'password' => Hash::make('password'),
        ]);

        $this->exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Fiqih & Bahasa Arab',
            'subject' => 'Fiqih',
            'duration_minutes' => 60,
            'is_active' => true,
        ]);

        $this->qMcq = Question::create([
            'exam_id' => $this->exam->id,
            'type' => 'multiple_choice',
            'question' => 'Rukun Islam yang kedua adalah?',
            'options' => [
                'A' => 'Syahadat',
                'B' => 'Shalat',
                'C' => 'Zakat',
                'D' => 'Puasa',
            ],
            'correct_answer' => 'B',
            'order' => 1,
        ]);

        $this->qEssay = Question::create([
            'exam_id' => $this->exam->id,
            'type' => 'essay',
            'question' => 'Jelaskan makna dan keistimewaan kayu ulin khas Kalimantan!',
            'correct_answer' => 'Kayu ulin adalah jenis pohon kayu besi yang sangat kuat, awet, dan tahan terhadap air.',
            'essay_rubric' => 'ulin, kayu besi, kuat, tahan air',
            'order' => 2,
        ]);
    }

    /**
     * Test auto-grading kata kunci pada submit ujian siswa.
     */
    public function test_keyword_auto_grading_calculates_suggested_score(): void
    {
        // Siswa menjawab dengan memuat beberapa kata kunci ("ulin", "kayu besi", "tahan air")
        $studentAnswerText = 'Menurut saya pohon ulin merupakan kayu besi khas borneo yang sangat tahan air dan awet.';

        $responseSubmit = $this->actingAs($this->siswa)->post(route('student.exams.submit', $this->exam->id), [
            'answers' => [
                $this->qMcq->id   => 'B', // Benar (100)
                $this->qEssay->id => $studentAnswerText,
            ],
        ]);

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)->where('student_id', $this->siswa->id)->first();
        $this->assertNotNull($attempt);

        // Guru membuka halaman showResult
        $responseTeacher = $this->actingAs($this->guru)->get(route('teacher.exams.result', $attempt->id));
        $responseTeacher->assertStatus(200);

        // Memastikan tampilan memuat Kunci Jawaban Ideal, Kata Kunci Kriteria, dan Badge Status Koreksi
        $responseTeacher->assertSee('Kayu ulin adalah jenis pohon kayu besi');
        $responseTeacher->assertSee('ulin');
        $responseTeacher->assertSee('kayu besi');
        $responseTeacher->assertSee('tahan air');
        $responseTeacher->assertSee('Disarankan Sistem:');
        $responseTeacher->assertSee('100');
        $responseTeacher->assertSee('Sesuai Konsep (Saran: 100)');
        $responseTeacher->assertDontSee('Perlu Dicek Guru');
        $responseTeacher->assertSee('Simpan Nilai Ini');
    }

    /**
     * Test jawaban singkat (< 5 kata) dengan 1 kata kunci cocok mendapatkan skor 75 dan badge kuning Perlu Dicek Guru.
     */
    public function test_short_essay_gets_75_and_shows_needs_check_badge(): void
    {
        $this->actingAs($this->siswa)->post(route('student.exams.submit', $this->exam->id), [
            'answers' => [
                $this->qMcq->id   => 'B',
                $this->qEssay->id => 'pohon ulin kuat',
            ],
        ]);

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)->where('student_id', $this->siswa->id)->first();
        $this->assertNotNull($attempt);

        $essayAnswer = Answer::where('exam_attempt_id', $attempt->id)->where('question_id', $this->qEssay->id)->first();
        $this->assertSame(1.5, (float) $essayAnswer->points_awarded);
        $this->assertSame(75, (int) $attempt->essay_score);

        $responseTeacher = $this->actingAs($this->guru)->get(route('teacher.exams.result', $attempt->id));
        $responseTeacher->assertStatus(200);
        $responseTeacher->assertSee('75');
        $responseTeacher->assertSee('Perlu Dicek Guru');
        $responseTeacher->assertSee('Filter Perlu Dicek (1)');
        $responseTeacher->assertDontSee('Sesuai Konsep (Saran: 100)');
    }

    /**
     * Test jawaban essay tidak relevan (0 kata kunci cocok) mendapatkan skor 0 dan badge Perlu Dicek Guru serta tetap bisa di-override guru.
     */
    public function test_irrelevant_essay_gets_zero_and_can_be_overridden_by_teacher(): void
    {
        $this->actingAs($this->siswa)->post(route('student.exams.submit', $this->exam->id), [
            'answers' => [
                $this->qMcq->id   => 'B',
                $this->qEssay->id => 'Saya pergi ke pasar membeli buah apel dan jeruk segar setiap hari.',
            ],
        ]);

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)->where('student_id', $this->siswa->id)->first();
        $this->assertNotNull($attempt);

        $essayAnswer = Answer::where('exam_attempt_id', $attempt->id)->where('question_id', $this->qEssay->id)->first();
        $this->assertSame(0.0, (float) $essayAnswer->points_awarded);
        $this->assertSame(0, (int) $attempt->essay_score);

        $responseTeacher = $this->actingAs($this->guru)->get(route('teacher.exams.result', $attempt->id));
        $responseTeacher->assertStatus(200);
        $responseTeacher->assertSee('value="0"', false);
        $responseTeacher->assertSee('Perlu Dicek Guru');
        $responseTeacher->assertSee('Filter Perlu Dicek (1)');
        $responseTeacher->assertDontSee('Sesuai Konsep (Saran: 100)');

        // Guru tetap dapat meng-override nilai essay secara manual
        $this->actingAs($this->guru)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $this->qEssay->id,
            'score' => 65,
            'teacher_note' => 'Diberi nilai kebijakan guru.',
        ])->assertStatus(200);

        $attempt->refresh();
        $this->assertSame(65, (int) $attempt->essay_score);
        // 2 soal (1 PG + 1 esai), bobot 50 poin/soal: PG benar 50 + esai 65% x 50 = 32,5 -> 82,5
        $this->assertEquals(82.5, (float) $attempt->score);
    }

    /**
     * Test guru dapat meng-override nilai essay secara manual dan tersimpan ke DB.
     */
    public function test_teacher_can_manually_override_essay_score(): void
    {
        // Buat attempt awal
        $attempt = ExamAttempt::create([
            'exam_id' => $this->exam->id,
            'student_id' => $this->siswa->id,
            'score' => 70,
            'status' => 'submitted',
            'started_at' => now(),
        ]);

        Answer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $this->qMcq->id,
            'answer' => 'B',
            'points_awarded' => 1.0,
        ]);

        Answer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id' => $this->qEssay->id,
            'answer' => 'Ulin adalah pohon yang keras.',
            'points_awarded' => 0.8,
        ]);

        // Guru meng-override nilai essay menjadi 95 dengan catatan
        $responseOverride = $this->actingAs($this->guru)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $this->qEssay->id,
            'score' => 95,
            'teacher_note' => 'Penjelasan sudah sangat baik dan komprehensif.',
        ]);

        $responseOverride->assertStatus(200);
        $responseOverride->assertJson([
            'success' => true,
        ]);

        // Refresh attempt dari DB
        $attempt->refresh();

        // Pastikan skor attempt terupdate
        // 2 soal (1 PG + 1 esai), bobot 50 poin/soal: PG benar 50 + esai 95% x 50 = 47,5 -> 97,5
        $this->assertEquals(97.5, (float) $attempt->score);

        // Cek answer di tabel answers
        $essayAnswer = Answer::where('exam_attempt_id', $attempt->id)->where('question_id', $this->qEssay->id)->first();
        $this->assertEquals(1.9, (float) $essayAnswer->points_awarded); // 95% dari 2 poin = 1.9

        // Guru membuka lagi halaman detail
        $responseTeacher = $this->actingAs($this->guru)->get(route('teacher.exams.result', $attempt->id));
        $responseTeacher->assertStatus(200);
        $responseTeacher->assertSee('value="95"', false);
        $responseTeacher->assertSee('Penjelasan sudah sangat baik dan komprehensif.');
        $responseTeacher->assertSee('Disesuaikan Guru');
    }
}
