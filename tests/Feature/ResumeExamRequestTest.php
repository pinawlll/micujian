<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResumeRequest;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResumeExamRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function makeExam(User $guru, array $overrides = []): Exam
    {
        return Exam::create(array_merge([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Fiqih',
            'subject'          => 'Fiqih',
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 10'],
            'duration_minutes' => 60,
            'is_active'        => true,
            'show_result'      => true,
        ], $overrides));
    }

    protected function makeBlockedAttempt(Exam $exam, User $siswa, Question $question): ExamAttempt
    {
        $attempt = ExamAttempt::create([
            'exam_id'           => $exam->id,
            'student_id'        => $siswa->id,
            'status'            => 'blocked',
            'started_at'        => now()->subMinutes(20),
            'violation_count'   => 3,
            'tab_switches_count'=> 3,
            'activity_log'      => [
                [
                    'timestamp'     => now()->subMinutes(10)->toISOString(),
                    'event_type'    => 'Tab Inactive',
                    'switch_number' => 3,
                ],
            ],
        ]);

        Answer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id'     => $question->id,
            'answer'          => 'A',
            'points_awarded'  => 1,
        ]);

        return $attempt;
    }

    public function test_blocked_student_gets_locked_page_and_cannot_create_duplicate_request(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'jenjang' => 'MA', 'kelas' => 'Kelas 10']);

        $exam = $this->makeExam($guru);
        $question = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'Contoh soal',
            'options'        => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
            'order'          => 1,
        ]);

        $attempt = $this->makeBlockedAttempt($exam, $siswa, $question);

        $lockedResponse = $this->actingAs($siswa)->get(route('student.exams.take', $exam->id));
        $lockedResponse->assertOk();
        $lockedResponse->assertSee('Ujian Terkunci');
        $lockedResponse->assertSee('Ajukan Melanjutkan Ujian');

        $firstRequest = $this->actingAs($siswa)->post(route('student.exams.resume_request', $exam->id));
        $firstRequest->assertRedirect(route('student.exams.take', $exam->id));

        $this->assertDatabaseHas('exam_resume_requests', [
            'exam_id'    => $exam->id,
            'student_id' => $siswa->id,
            'status'     => ExamResumeRequest::STATUS_PENDING,
        ]);
        $this->assertSame(1, ExamResumeRequest::count());

        $secondRequest = $this->actingAs($siswa)->post(route('student.exams.resume_request', $exam->id));
        $secondRequest->assertRedirect(route('student.exams.take', $exam->id));
        $this->assertSame(1, ExamResumeRequest::count());

        $pendingPage = $this->actingAs($siswa)->get(route('student.exams.take', $exam->id));
        $pendingPage->assertOk();
        $pendingPage->assertSee('Menunggu persetujuan guru');

        $this->assertSame('blocked', $attempt->fresh()->status);
    }

    public function test_only_exam_owner_teacher_can_approve_and_student_answers_stay_intact(): void
    {
        $owner = User::factory()->create(['role' => 'guru', 'name' => 'Guru Pengampu']);
        $otherTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Guru Lain']);
        $siswa = User::factory()->create(['role' => 'siswa', 'jenjang' => 'MA', 'kelas' => 'Kelas 10', 'name' => 'Siswa Terkunci']);

        $exam = $this->makeExam($owner);
        $question = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'Contoh soal',
            'options'        => ['A' => 'Satu', 'B' => 'Dua'],
            'correct_answer' => 'A',
            'order'          => 1,
        ]);

        $attempt = $this->makeBlockedAttempt($exam, $siswa, $question);

        $this->actingAs($siswa)->post(route('student.exams.resume_request', $exam->id))
            ->assertRedirect(route('student.exams.take', $exam->id));

        $resumeRequest = ExamResumeRequest::firstOrFail();

        // Guru lain tidak boleh melihat permintaan maupun menyetujuinya.
        $otherDashboard = $this->actingAs($otherTeacher)->get(route('dashboard.guru'));
        $otherDashboard->assertOk();
        $otherDashboard->assertDontSee('Siswa Terkunci');
        $otherDashboard->assertDontSee('Ujian Fiqih');

        $this->actingAs($otherTeacher)
            ->post(route('teacher.resume_requests.approve', $resumeRequest->id))
            ->assertForbidden();

        // Siswa tidak boleh menyetujui permintaannya sendiri.
        $this->actingAs($siswa)
            ->post(route('teacher.resume_requests.approve', $resumeRequest->id))
            ->assertForbidden();

        $this->assertSame(ExamResumeRequest::STATUS_PENDING, $resumeRequest->fresh()->status);
        $this->assertSame('blocked', $attempt->fresh()->status);

        // Guru pengampu melihat daftar permintaan pending di halaman guru.
        $ownerDashboard = $this->actingAs($owner)->get(route('dashboard.guru'));
        $ownerDashboard->assertOk();
        $ownerDashboard->assertSee('Permintaan Melanjutkan Ujian');
        $ownerDashboard->assertSee('Siswa Terkunci');
        $ownerDashboard->assertSee('Ujian Fiqih');
        $ownerDashboard->assertSee('Setujui (ACC)');

        // Guru pengampu menyetujui permintaan.
        $approveResponse = $this->actingAs($owner)
            ->post(route('teacher.resume_requests.approve', $resumeRequest->id));
        $approveResponse->assertRedirect();

        $this->assertDatabaseHas('exam_resume_requests', [
            'id'          => $resumeRequest->id,
            'status'      => ExamResumeRequest::STATUS_APPROVED,
            'approved_by' => $owner->id,
        ]);

        $freshAttempt = $attempt->fresh();
        $this->assertSame('in_progress', $freshAttempt->status);
        $this->assertSame(0, (int) $freshAttempt->violation_count);
        $this->assertSame(0, (int) $freshAttempt->tab_switches_count);

        // Jawaban lama tetap utuh.
        $this->assertDatabaseHas('answers', [
            'exam_attempt_id' => $attempt->id,
            'question_id'     => $question->id,
            'answer'          => 'A',
            'points_awarded'  => 1,
        ]);

        // Polling status siswa mendeteksi kunci sudah dibuka.
        $statusResponse = $this->actingAs($siswa)
            ->getJson(route('student.exams.resume_status', $exam->id));
        $statusResponse->assertOk();
        $statusResponse->assertJson([
            'locked'         => false,
            'can_resume'     => true,
            'request_status' => ExamResumeRequest::STATUS_APPROVED,
        ]);

        // Siswa dapat melanjutkan ujian dan jawaban sebelumnya tetap tampil.
        $takeResponse = $this->actingAs($siswa)->get(route('student.exams.take', $exam->id));
        $takeResponse->assertOk();
        $takeResponse->assertDontSee('Ujian Terkunci');
        $takeResponse->assertSee('Ujian Fiqih');
        $takeResponse->assertSee('value="A"', false);

        // Penghitung pelanggaran sudah direset: pelanggaran berikutnya kembali ke peringatan 1/3.
        $violationResponse = $this->actingAs($siswa)->postJson(
            route('student.exams.violation', $exam->id),
            ['event_type' => 'Tab Inactive']
        );
        $violationResponse->assertOk();
        $violationResponse->assertJson([
            'status'          => 'warning',
            'violation_count' => 1,
        ]);
    }

    public function test_student_cannot_request_resume_when_exam_is_not_locked(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'jenjang' => 'MA', 'kelas' => 'Kelas 10']);

        $exam = $this->makeExam($guru);

        ExamAttempt::create([
            'exam_id'    => $exam->id,
            'student_id' => $siswa->id,
            'status'     => 'in_progress',
            'started_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($siswa)
            ->postJson(route('student.exams.resume_request', $exam->id))
            ->assertStatus(422);

        $this->assertSame(0, ExamResumeRequest::count());
    }
}
