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

class ExamScoringTest extends TestCase
{
    use RefreshDatabase;

    private int $counter = 0;

    private function makeTeacher(): User
    {
        $this->counter++;

        return User::create([
            'name'     => 'Guru Penguji ' . $this->counter,
            'role'     => 'guru',
            'username' => 'guru_scoring_' . $this->counter,
            'email'    => 'guru_scoring_' . $this->counter . '@test.com',
            'password' => Hash::make('password'),
        ]);
    }

    private function makeStudent(): User
    {
        $this->counter++;

        return User::create([
            'name'     => 'Siswa Penguji ' . $this->counter,
            'role'     => 'siswa',
            'nis'      => 'SC' . str_pad((string) $this->counter, 6, '0', STR_PAD_LEFT),
            'jenjang'  => 'MA',
            'kelas'    => 'Kelas 10',
            'email'    => 'siswa_scoring_' . $this->counter . '@test.com',
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * Membuat ujian beserta sejumlah soal PG dan esai.
     *
     * @return array{0: Exam, 1: array<int, Question>, 2: array<int, Question>}
     */
    private function makeExam(User $teacher, int $mcqCount, int $essayCount, string $title = 'Ujian Scoring'): array
    {
        $exam = Exam::create([
            'teacher_id'       => $teacher->id,
            'title'            => $title,
            'subject'          => 'Fiqih',
            'jenjang'          => 'MA',
            'duration_minutes' => 60,
            'is_active'        => true,
        ]);

        $mcqQuestions = [];
        $essayQuestions = [];
        $order = 1;

        for ($i = 1; $i <= $mcqCount; $i++) {
            $mcqQuestions[] = Question::create([
                'exam_id'        => $exam->id,
                'type'           => 'multiple_choice',
                'question'       => 'Soal PG ' . $i,
                'options'        => ['A' => 'Benar', 'B' => 'Salah'],
                'correct_answer' => 'A',
                'order'          => $order++,
            ]);
        }

        for ($i = 1; $i <= $essayCount; $i++) {
            $essayQuestions[] = Question::create([
                'exam_id'        => $exam->id,
                'type'           => 'essay',
                'question'       => 'Soal Esai ' . $i,
                'correct_answer' => 'Kayu ulin adalah kayu besi yang kuat dan tahan air.',
                'essay_rubric'   => 'ulin, kayu besi, kuat, tahan air',
                'order'          => $order++,
            ]);
        }

        return [$exam, $mcqQuestions, $essayQuestions];
    }

    /**
     * @param array<int, array{0: string, 1: float|int}> $answers question_id => [answer, points_awarded]
     * @param array<int, array<string, mixed>> $feedback question_id => feedback item
     * @param array<string, mixed> $attemptAttributes
     */
    private function makeAttempt(
        User $student,
        Exam $exam,
        array $answers = [],
        array $feedback = [],
        array $attemptAttributes = []
    ): ExamAttempt {
        $attempt = ExamAttempt::create(array_merge([
            'exam_id'      => $exam->id,
            'student_id'   => $student->id,
            'status'       => 'submitted',
            'started_at'   => now(),
            'submitted_at' => now(),
            'feedback'     => !empty($feedback) ? json_encode($feedback) : null,
        ], $attemptAttributes));

        foreach ($answers as $questionId => [$answer, $points]) {
            Answer::create([
                'exam_attempt_id' => $attempt->id,
                'question_id'     => $questionId,
                'answer'          => $answer,
                'points_awarded'  => $points,
            ]);
        }

        return $attempt;
    }

    public function test_20_mcq_correct_and_5_empty_essays_score_80(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 20, 5);

        $answers = [];
        foreach ($mcq as $q) {
            $answers[$q->id] = ['A', 1];
        }
        foreach ($essay as $q) {
            $answers[$q->id] = ['', 0];
        }

        $attempt = $this->makeAttempt($student, $exam, $answers);
        $attempt->recalculateScore(true);

        $this->assertEquals(80.0, (float) $attempt->score);
        $this->assertSame(100, (int) $attempt->mcq_score);
        $this->assertSame(0, (int) $attempt->essay_score);
        $this->assertFalse((bool) $attempt->needs_manual_review);
        $this->assertSame('Sah / Valid', $attempt->final_status_label);
    }

    public function test_20_mcq_correct_and_5_essays_at_75_percent_score_95_and_need_review(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 20, 5);

        $answers = [];
        foreach ($mcq as $q) {
            $answers[$q->id] = ['A', 1];
        }
        foreach ($essay as $q) {
            // 2 kata dengan kata kunci -> skor otomatis 75 dan perlu dicek guru.
            $answers[$q->id] = ['ulin kuat', 1.5];
        }

        $attempt = $this->makeAttempt($student, $exam, $answers);
        $attempt->recalculateScore(true);

        $this->assertEquals(95.0, (float) $attempt->score);
        $this->assertSame(100, (int) $attempt->mcq_score);
        $this->assertSame(75, (int) $attempt->essay_score);
        $this->assertTrue((bool) $attempt->needs_manual_review);
        $this->assertSame('Perlu Review', $attempt->final_status_label);
    }

    public function test_0_mcq_correct_and_5_full_essays_score_20(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 20, 5);

        $answers = [];
        foreach ($mcq as $q) {
            $answers[$q->id] = ['B', 0];
        }
        foreach ($essay as $q) {
            $answers[$q->id] = ['Pohon ulin sangat kuat dan tahan air', 2];
        }

        $attempt = $this->makeAttempt($student, $exam, $answers);
        $attempt->recalculateScore(true);

        $this->assertEquals(20.0, (float) $attempt->score);
        $this->assertSame(0, (int) $attempt->mcq_score);
        $this->assertSame(100, (int) $attempt->essay_score);
        $this->assertFalse((bool) $attempt->needs_manual_review);
        $this->assertSame('Sah / Valid', $attempt->final_status_label);
    }

    public function test_16_mcq_correct_and_1_full_essay_score_68(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 20, 5);

        $answers = [];
        foreach ($mcq as $index => $q) {
            $answers[$q->id] = $index < 16 ? ['A', 1] : ['B', 0];
        }
        foreach ($essay as $index => $q) {
            $answers[$q->id] = $index === 0
                ? ['Pohon ulin sangat kuat dan tahan air', 2]
                : ['', 0];
        }

        $attempt = $this->makeAttempt($student, $exam, $answers);
        $attempt->recalculateScore(true);

        $this->assertEquals(68.0, (float) $attempt->score);
        $this->assertSame(80, (int) $attempt->mcq_score);
        $this->assertSame(20, (int) $attempt->essay_score);
        $this->assertFalse((bool) $attempt->needs_manual_review);
    }

    public function test_review_status_stays_perlu_review_until_all_essays_are_reviewed(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 2, 2);

        $answers = [];
        foreach ($mcq as $q) {
            $answers[$q->id] = ['A', 1];
        }
        foreach ($essay as $q) {
            $answers[$q->id] = ['ulin kuat', 1.5];
        }

        $attempt = $this->makeAttempt($student, $exam, $answers);
        $attempt->recalculateScore(true);

        $this->assertTrue((bool) $attempt->needs_manual_review);
        $this->assertSame('Perlu Review', $attempt->final_status_label);

        // Guru menilai esai pertama; esai kedua masih pending.
        $this->actingAs($teacher)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $essay[0]->id,
            'score'       => 80,
        ])->assertStatus(200);

        $attempt->refresh();
        $this->assertTrue((bool) $attempt->needs_manual_review);
        $this->assertSame('Perlu Review', $attempt->final_status_label);

        // Guru menilai esai kedua; seluruh review selesai.
        $this->actingAs($teacher)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $essay[1]->id,
            'score'       => 90,
        ])->assertStatus(200);

        $attempt->refresh();
        $this->assertFalse((bool) $attempt->needs_manual_review);
        $this->assertSame('Sah / Valid', $attempt->final_status_label);
        $this->assertEquals(92.5, (float) $attempt->score);
        $this->assertSame(85, (int) $attempt->essay_score);
    }

    public function test_essay_scoring_endpoint_rejects_non_essay_and_other_exam_questions(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 1, 1, 'Ujian Utama');
        [$otherExam, , $otherEssay] = $this->makeExam($teacher, 0, 1, 'Ujian Lain');

        $attempt = $this->makeAttempt($student, $exam, [
            $mcq[0]->id  => ['A', 1],
            $essay[0]->id => ['ulin kuat', 1.5],
        ]);

        // Soal PG tidak boleh dinilai lewat endpoint esai.
        $this->actingAs($teacher)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $mcq[0]->id,
            'score'       => 80,
        ])->assertStatus(422);

        // Soal esai dari ujian lain juga tidak boleh dinilai.
        $this->actingAs($teacher)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $otherEssay[0]->id,
            'score'       => 80,
        ])->assertStatus(422);

        // Campuran valid + tidak valid harus ditolak seluruhnya tanpa mengubah data.
        $this->actingAs($teacher)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'scores' => [
                $essay[0]->id => 80,
                $mcq[0]->id   => 50,
            ],
        ])->assertStatus(422);

        $essayAnswer = Answer::where('exam_attempt_id', $attempt->id)
            ->where('question_id', $essay[0]->id)
            ->first();
        $this->assertEquals(1.5, (float) $essayAnswer->points_awarded);

        // Soal esai yang benar tetap diterima.
        $this->actingAs($teacher)->postJson(route('teacher.exams.update_essay', $attempt->id), [
            'question_id' => $essay[0]->id,
            'score'       => 80,
        ])->assertStatus(200);

        $attempt->refresh();
        $this->assertEquals(90.0, (float) $attempt->score);
        $this->assertFalse((bool) $attempt->needs_manual_review);
    }

    public function test_excel_and_pdf_exports_recalculate_scores_before_export(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 2, 1, 'Ujian Ekspor');

        $attempt = $this->makeAttempt(
            $student,
            $exam,
            [
                $mcq[0]->id   => ['A', 1],
                $mcq[1]->id   => ['A', 1],
                $essay[0]->id => ['ulin kuat', 1.0],
            ],
            [
                $essay[0]->id => [
                    'student_answer'     => 'ulin kuat',
                    'score'              => 50,
                    'earned_points'      => 1.0,
                    'is_manual_override' => true,
                    'manual_override'    => true,
                    'reviewed_at'        => now()->toIso8601String(),
                ],
            ],
            [
                'score'               => 12.34,
                'mcq_score'           => 0,
                'essay_score'         => 0,
                'needs_manual_review' => true,
            ]
        );

        $excelResponse = $this->actingAs($teacher)->get(route('exams.export.excel', $exam->id));
        $excelResponse->assertStatus(200);
        $excelResponse->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $attempt->refresh();
        // Bobot 100/3 = 33,33 per soal: 2 PG benar (66,67) + esai 50% (16,67) = 83,33
        $this->assertEquals(83.33, (float) $attempt->score);
        $this->assertFalse((bool) $attempt->needs_manual_review);

        // Rusak lagi nilai tersimpan untuk memastikan PDF juga merekalkulasi.
        $attempt->update(['score' => 5, 'needs_manual_review' => true]);

        $pdfResponse = $this->actingAs($teacher)->get(route('exams.export.pdf', $exam->id));
        $pdfResponse->assertOk();
        $pdfResponse->assertSee('83.33');
        $pdfResponse->assertSee('Sah / Valid');

        $attempt->refresh();
        $this->assertEquals(83.33, (float) $attempt->score);
    }

    public function test_recalculation_command_is_dry_run_by_default_and_applies_only_with_flag(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 20, 5, 'Ujian Command');

        $answers = [];
        foreach ($mcq as $q) {
            $answers[$q->id] = ['A', 1];
        }
        foreach ($essay as $q) {
            $answers[$q->id] = ['', 0];
        }

        $attempt = $this->makeAttempt($student, $exam, $answers, [], [
            'score'     => 50,
            'mcq_score' => 50,
            'essay_score' => 50,
        ]);

        // Tanpa --apply: tidak ada perubahan data.
        $this->artisan('mic:recalculate-scores', ['--exam' => $exam->id])
            ->assertSuccessful();

        $attempt->refresh();
        $this->assertEquals(50.0, (float) $attempt->score);

        // Dengan --apply: nilai diperbarui ke rumus baru.
        $this->artisan('mic:recalculate-scores', ['--exam' => $exam->id, '--apply' => true])
            ->assertSuccessful();

        $attempt->refresh();
        $this->assertEquals(80.0, (float) $attempt->score);
        $this->assertSame(100, (int) $attempt->mcq_score);
        $this->assertSame(0, (int) $attempt->essay_score);
    }

    public function test_student_result_page_recalculates_and_shows_review_status(): void
    {
        $teacher = $this->makeTeacher();
        $student = $this->makeStudent();
        [$exam, $mcq, $essay] = $this->makeExam($teacher, 2, 1, 'Ujian Hasil Siswa');

        $attempt = $this->makeAttempt(
            $student,
            $exam,
            [
                $mcq[0]->id   => ['A', 1],
                $mcq[1]->id   => ['A', 1],
                $essay[0]->id => ['ulin kuat', 1.5],
            ],
            [],
            ['score' => 1, 'needs_manual_review' => false]
        );

        $response = $this->actingAs($student)->get(route('student.exams.result', $attempt->id));
        $response->assertOk();
        $response->assertSee('91.67');
        $response->assertSee('Perlu Review');

        $attempt->refresh();
        $this->assertEquals(91.67, (float) $attempt->score);
        $this->assertTrue((bool) $attempt->needs_manual_review);
    }
}
