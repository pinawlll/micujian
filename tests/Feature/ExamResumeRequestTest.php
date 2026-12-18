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

class ExamResumeRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_request_resume_and_owning_teacher_can_approve_preserving_answers(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $guruLain = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'name'    => 'Ahmad Siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Fiqih',
            'subject'          => 'Fiqih',
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 10'],
            'duration_minutes' => 60,
            'is_active'        => true,
            'show_result'      => true,
            'token'            => 'ABC12',
        ]);

        $question = Question::create([
            'exam_id'        => $exam->id,
            'type'           => 'multiple_choice',
            'question'       => 'Apa rukun Islam pertama?',
            'options'        => ['A' => 'Syahadat', 'B' => 'Sholat'],
            'correct_answer' => 'A',
            'order'          => 1,
        ]);

        $attempt = ExamAttempt::create([
            'exam_id'            => $exam->id,
            'student_id'         => $siswa->id,
            'status'             => 'blocked',
            'started_at'         => now()->subMinutes(10),
            'violation_count'    => 3,
            'tab_switches_count' => 3,
        ]);

        $answer = Answer::create([
            'exam_attempt_id' => $attempt->id,
            'question_id'     => $question->id,
            'answer'          => 'A',
            'points_awarded'  => 1,
        ]);

        // Halaman siswa yang terkena penguncian menampilkan tombol pengajuan.
        $dashboard = $this->actingAs($siswa)->get(route('dashboard.ma'));
        $dashboard->assertOk();
        $dashboard->assertSee('Ajukan Melanjutkan Ujian');

        $examList = $this->actingAs($siswa)->get(route('exams.ma'));
        $examList->assertOk();
        $examList->assertSee('Ajukan Melanjutkan Ujian');

        // Halaman ujian yang terkunci menampilkan tombol pengajuan dan tidak membocorkan soal.
        $lockedPage = $this->actingAs($siswa)->get(route('student.exams.take', $exam->id));
        $lockedPage->assertOk();
        $lockedPage->assertSee('Ujian Terkunci');
        $lockedPage->assertSee('Ajukan Melanjutkan Ujian');
        $lockedPage->assertDontSee('Apa rukun Islam pertama?');

        // Ajukan permintaan dari halaman terkunci -> tetap blocked, request menunggu.
        $this->actingAs($siswa)
            ->post(route('student.exams.resume-request', $exam->id), ['redirect_to' => 'locked'])
            ->assertRedirect(route('student.exams.take', $exam->id));

        $attempt->refresh();
        $this->assertSame('blocked', $attempt->status);

        $resumeRequest = ExamResumeRequest::firstOrFail();
        $this->assertSame('pending', $resumeRequest->status);
        $this->assertNotNull($resumeRequest->requested_at);

        $lockedPending = $this->actingAs($siswa)->get(route('student.exams.take', $exam->id));
        $lockedPending->assertOk();
        $lockedPending->assertSee('Menunggu Persetujuan');

        // Pengajuan kedua tidak membuat duplikat dan tetap menunggu.
        $this->actingAs($siswa)
            ->post(route('student.exams.resume-request', $exam->id));
        $this->assertSame(1, ExamResumeRequest::count());

        $dashboardPending = $this->actingAs($siswa)->get(route('dashboard.ma'));
        $dashboardPending->assertSee('Menunggu Persetujuan');

        // Halaman guru menampilkan identitas siswa, ujian, dan tombol ACC.
        $teacherDashboard = $this->actingAs($guru)->get(route('dashboard.guru'));
        $teacherDashboard->assertOk();
        $teacherDashboard->assertSee('Ahmad Siswa');
        $teacherDashboard->assertSee('Ujian Fiqih');
        $teacherDashboard->assertSee('Setujui (ACC)');

        $monitoring = $this->actingAs($guru)->get(route('exams.monitoring', $exam->id));
        $monitoring->assertOk();
        $monitoring->assertSee('Ahmad Siswa');
        $monitoring->assertSee('Setujui (ACC)');

        // Guru lain tidak berhak menyetujui.
        $this->actingAs($guruLain)
            ->post(route('teacher.resume-requests.approve', $resumeRequest->id))
            ->assertForbidden();
        $this->assertSame('pending', $resumeRequest->fresh()->status);
        $this->assertSame('blocked', $attempt->fresh()->status);

        // Guru pemilik ujian menyetujui (ACC).
        $this->actingAs($guru)
            ->post(route('teacher.resume-requests.approve', $resumeRequest->id))
            ->assertRedirect();

        $this->assertSame('approved', $resumeRequest->fresh()->status);
        $this->assertNotNull($resumeRequest->fresh()->approved_at);
        $this->assertEquals($guru->id, $resumeRequest->fresh()->approved_by);
        $this->assertSame('in_progress', $attempt->fresh()->status);

        // Jawaban siswa tetap tersimpan.
        $this->assertDatabaseHas('answers', [
            'id'      => $answer->id,
            'answer'  => 'A',
        ]);

        // Siswa dapat melanjutkan pengerjaan dan melihat informasi persetujuan.
        $dashboardAfter = $this->actingAs($siswa)->get(route('dashboard.ma'));
        $dashboardAfter->assertSee('Lanjutkan Ujian');
        $dashboardAfter->assertSee('telah disetujui');

        $examListAfter = $this->actingAs($siswa)->get(route('exams.ma'));
        $examListAfter->assertSee('telah disetujui');

        $take = $this->actingAs($siswa)->get(route('student.exams.take', $exam->id));
        $take->assertOk();
        $take->assertSee('Apa rukun Islam pertama?');
        $take->assertSee('value="A"', false);
        $take->assertSee('checked', false);
        $take->assertSee('telah disetujui');
    }
}
