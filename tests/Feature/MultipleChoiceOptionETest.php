<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MultipleChoiceOptionETest extends TestCase
{
    use RefreshDatabase;

    protected User $guru;
    protected User $siswa;
    protected Exam $exam;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::create([
            'name' => 'Guru Pilihan E',
            'role' => 'guru',
            'username' => 'guru_pilihan_e',
            'email' => 'guru_pilihan_e@mic.sch.id',
            'password' => Hash::make('password'),
        ]);

        $this->siswa = User::create([
            'name' => 'Siswa Pilihan E',
            'role' => 'siswa',
            'nis' => '87654321',
            'jenjang' => 'MA',
            'kelas' => 'Kelas 10',
            'email' => 'siswa_pilihan_e@mic.sch.id',
            'password' => Hash::make('password'),
        ]);

        $this->exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Pilihan E',
            'subject' => 'Kewarganegaraan',
            'jenjang' => 'MA',
            'target_classes' => ['Kelas 10'],
            'duration_minutes' => 60,
            'is_active' => true,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addMinutes(50),
        ]);
    }

    private function mcqPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'mcq',
            'question_text' => 'Ibu kota negara Indonesia yang ditetapkan oleh undang-undang adalah?',
            'option_a' => 'Surabaya',
            'option_b' => 'Bandung',
            'option_c' => 'Medan',
            'option_d' => 'Makassar',
            'option_e' => 'Nusantara',
            'correct_answer' => 'E',
            'option_count' => '5',
        ], $overrides);
    }

    public function test_teacher_edit_page_has_option_count_control_and_dynamic_option_e(): void
    {
        $response = $this->actingAs($this->guru)->get(route('exams.edit', $this->exam->id));

        $response->assertOk()
            ->assertSee('Jumlah Pilihan Jawaban')
            ->assertSee('name="option_count"', false)
            ->assertSee('id="option_count"', false)
            ->assertSee('4 Pilihan (A–D)')
            ->assertSee('5 Pilihan (A–E)')
            ->assertSee('id="option_e_wrapper"', false)
            ->assertSee('name="option_e"', false)
            ->assertSee('id="edit_option_count"', false)
            ->assertSee('id="edit_option_e_wrapper"', false)
            ->assertSee('toggleOptionCount', false)
            ->assertSee('toggleEditOptionCount', false);
    }

    public function test_teacher_can_store_five_option_question_with_option_e(): void
    {
        $response = $this->actingAs($this->guru)->post(
            route('questions.store', $this->exam->id),
            $this->mcqPayload()
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $question = Question::where('exam_id', $this->exam->id)->first();
        $this->assertNotNull($question);
        $this->assertEquals('multiple_choice', $question->type);
        $this->assertEquals('E', $question->correct_answer);
        $this->assertEquals([
            'A' => 'Surabaya',
            'B' => 'Bandung',
            'C' => 'Medan',
            'D' => 'Makassar',
            'E' => 'Nusantara',
        ], $question->options);
        $this->assertEquals('Nusantara', $question->option_e);

        $editPage = $this->actingAs($this->guru)->get(route('exams.edit', $this->exam->id));
        $editPage->assertOk()->assertSee('Nusantara');
    }

    public function test_five_option_question_requires_option_e(): void
    {
        $response = $this->actingAs($this->guru)
            ->from(route('exams.edit', $this->exam->id))
            ->post(route('questions.store', $this->exam->id), $this->mcqPayload([
                'option_e' => '',
            ]));

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHasErrors('option_e');
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_four_option_question_rejects_correct_answer_e(): void
    {
        $response = $this->actingAs($this->guru)
            ->from(route('exams.edit', $this->exam->id))
            ->post(route('questions.store', $this->exam->id), $this->mcqPayload([
                'option_count' => '4',
                'correct_answer' => 'E',
            ]));

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHasErrors('correct_answer');
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_old_four_option_question_still_works_and_can_toggle_to_five_options(): void
    {
        $question = Question::create([
            'exam_id' => $this->exam->id,
            'type' => 'multiple_choice',
            'question' => 'Soal lama empat pilihan?',
            'options' => [
                'A' => 'Pilihan A',
                'B' => 'Pilihan B',
                'C' => 'Pilihan C',
                'D' => 'Pilihan D',
            ],
            'correct_answer' => 'C',
            'order' => 1,
        ]);

        // Edit soal lama tanpa option_count/option_e (kompatibel dengan request lama)
        $responseOld = $this->actingAs($this->guru)->put(route('questions.update', $question->id), [
            'type' => 'multiple_choice',
            'question_text' => 'Soal lama empat pilihan setelah edit?',
            'option_a' => 'Pilihan A baru',
            'option_b' => 'Pilihan B baru',
            'option_c' => 'Pilihan C baru',
            'option_d' => 'Pilihan D baru',
            'correct_answer' => 'D',
        ]);

        $responseOld->assertRedirect();
        $responseOld->assertSessionHas('success');

        $question->refresh();
        $this->assertEquals('D', $question->correct_answer);
        $this->assertEquals(['A', 'B', 'C', 'D'], array_keys($question->options));
        $this->assertArrayNotHasKey('E', $question->options);
        $this->assertNull($question->option_e);

        // Ubah soal lama menjadi 5 pilihan
        $responseFive = $this->actingAs($this->guru)->put(route('questions.update', $question->id), [
            'type' => 'multiple_choice',
            'question_text' => 'Soal yang kini memiliki lima pilihan?',
            'option_a' => 'Pilihan A baru',
            'option_b' => 'Pilihan B baru',
            'option_c' => 'Pilihan C baru',
            'option_d' => 'Pilihan D baru',
            'option_e' => 'Pilihan E baru',
            'correct_answer' => 'E',
            'option_count' => '5',
        ]);

        $responseFive->assertRedirect();
        $responseFive->assertSessionHas('success');

        $question->refresh();
        $this->assertEquals('E', $question->correct_answer);
        $this->assertCount(5, $question->options);
        $this->assertEquals('Pilihan E baru', $question->options['E']);
        $this->assertEquals('Pilihan E baru', $question->option_e);

        // Kembali ke 4 pilihan harus membersihkan opsi dan kunci E
        $responseFour = $this->actingAs($this->guru)->put(route('questions.update', $question->id), [
            'type' => 'multiple_choice',
            'question_text' => 'Soal kembali ke empat pilihan?',
            'option_a' => 'Pilihan A',
            'option_b' => 'Pilihan B',
            'option_c' => 'Pilihan C',
            'option_d' => 'Pilihan D',
            'option_e' => 'Sisa E yang harus diabaikan',
            'correct_answer' => 'B',
            'option_count' => '4',
        ]);

        $responseFour->assertRedirect();
        $responseFour->assertSessionHas('success');

        $question->refresh();
        $this->assertEquals('B', $question->correct_answer);
        $this->assertEquals(['A', 'B', 'C', 'D'], array_keys($question->options));
        $this->assertArrayNotHasKey('E', $question->options);
        $this->assertNull($question->option_e);
    }

    public function test_student_take_page_shows_option_e_and_grades_answer_e_correctly(): void
    {
        $question = Question::create([
            'exam_id' => $this->exam->id,
            'type' => 'multiple_choice',
            'question' => 'Ibu kota negara Indonesia yang ditetapkan oleh undang-undang adalah?',
            'options' => [
                'A' => 'Surabaya',
                'B' => 'Bandung',
                'C' => 'Medan',
                'D' => 'Makassar',
                'E' => 'Nusantara',
            ],
            'option_e' => 'Nusantara',
            'correct_answer' => 'E',
            'order' => 1,
        ]);

        $takeResponse = $this->actingAs($this->siswa)->get(route('student.exams.take', $this->exam->id));
        $takeResponse->assertOk();
        $takeResponse->assertSee('Nusantara');
        $takeResponse->assertSee('value="E"', false);

        $submitResponse = $this->actingAs($this->siswa)->post(route('student.exams.submit', $this->exam->id), [
            'answers' => [
                $question->id => 'E',
            ],
        ]);
        $submitResponse->assertRedirect();

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)
            ->where('student_id', $this->siswa->id)
            ->first();
        $this->assertNotNull($attempt);

        $answer = Answer::where('exam_attempt_id', $attempt->id)
            ->where('question_id', $question->id)
            ->first();
        $this->assertNotNull($answer);
        $this->assertEquals('E', $answer->answer);
        $this->assertEquals(1.0, (float) $answer->points_awarded);
        $this->assertEquals(100, (int) $attempt->score);

        $resultResponse = $this->actingAs($this->guru)->get(route('teacher.exams.result', $attempt->id));
        $resultResponse->assertOk();
        $resultResponse->assertSee('Nusantara');
    }

    public function test_student_wrong_answer_on_five_option_question_gets_zero(): void
    {
        $question = Question::create([
            'exam_id' => $this->exam->id,
            'type' => 'multiple_choice',
            'question' => 'Ibu kota negara Indonesia yang ditetapkan oleh undang-undang adalah?',
            'options' => [
                'A' => 'Surabaya',
                'B' => 'Bandung',
                'C' => 'Medan',
                'D' => 'Makassar',
                'E' => 'Nusantara',
            ],
            'option_e' => 'Nusantara',
            'correct_answer' => 'E',
            'order' => 1,
        ]);

        $this->actingAs($this->siswa)->post(route('student.exams.submit', $this->exam->id), [
            'answers' => [
                $question->id => 'D',
            ],
        ])->assertRedirect();

        $attempt = ExamAttempt::where('exam_id', $this->exam->id)
            ->where('student_id', $this->siswa->id)
            ->first();
        $this->assertNotNull($attempt);

        $answer = Answer::where('exam_attempt_id', $attempt->id)
            ->where('question_id', $question->id)
            ->first();
        $this->assertNotNull($answer);
        $this->assertEquals(0.0, (float) $answer->points_awarded);
        $this->assertEquals(0, (int) $attempt->score);
    }

    public function test_imported_five_option_question_stores_option_e_column(): void
    {
        $rawText = <<<TEXT
1. Ibu kota negara Indonesia yang ditetapkan oleh undang-undang saat ini adalah?
A. Surabaya
B. Bandung
C. Medan
D. Makassar
E. Nusantara
Jawaban: E
TEXT;

        $response = $this->actingAs($this->guru)->post(route('questions.import', $this->exam->id), [
            'import_method' => 'text',
            'text_content' => $rawText,
        ]);

        $response->assertRedirect(route('exams.edit', $this->exam->id));
        $response->assertSessionHas('success');

        $question = Question::where('exam_id', $this->exam->id)->first();
        $this->assertNotNull($question);
        $this->assertEquals('E', $question->correct_answer);
        $this->assertEquals('Nusantara', $question->options['E'] ?? null);
        $this->assertEquals('Nusantara', $question->option_e);
    }
}
