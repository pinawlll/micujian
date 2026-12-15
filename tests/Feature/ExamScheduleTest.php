<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExamScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;
    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::create([
            'name' => 'Guru Penguji',
            'role' => 'guru',
            'username' => 'gurutes',
            'email' => 'gurutes@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->siswa = User::create([
            'name' => 'Siswa Penguji',
            'role' => 'siswa',
            'nis' => '12345678',
            'email' => 'siswates@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * Test 1: Store ujian otomatis menghitung ends_at = starts_at + duration_minutes.
     */
    public function test_store_exam_automatically_calculates_ends_at_from_starts_at_and_duration(): void
    {
        $startTime = now()->addHour()->startOfMinute();
        $duration = 90;

        $response = $this->actingAs($this->guru)->post(route('exams.store'), [
            'title' => 'Ujian Fiqih',
            'subject' => 'Fiqih',
            'duration_minutes' => $duration,
            'starts_at' => $startTime->format('Y-m-d\TH:i'),
            'description' => 'Kerjakan dengan teliti',
            'is_active' => '1',
        ]);

        $exam = Exam::where('title', 'Ujian Fiqih')->first();
        $this->assertNotNull($exam);
        $response->assertRedirect(route('exams.edit', $exam->id));

        $expectedEndTime = $startTime->copy()->addMinutes($duration);
        $this->assertEquals($expectedEndTime->format('Y-m-d H:i'), $exam->ends_at->format('Y-m-d H:i'));
    }

    /**
     * Test 2: Update ujian otomatis menghitung ends_at = starts_at + duration_minutes.
     */
    public function test_update_exam_automatically_calculates_ends_at_from_starts_at_and_duration(): void
    {
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian SKI',
            'subject' => 'SKI',
            'duration_minutes' => 60,
            'starts_at' => now()->startOfMinute(),
            'ends_at' => now()->addMinutes(60)->startOfMinute(),
            'is_active' => true,
        ]);

        $newStartTime = now()->addDays(2)->setTime(10, 0, 0);
        $newDuration = 120;

        $response = $this->actingAs($this->guru)->put(route('exams.update', $exam->id), [
            'title' => 'Ujian SKI Diperbarui',
            'subject' => 'SKI',
            'duration_minutes' => $newDuration,
            'starts_at' => $newStartTime->format('Y-m-d\TH:i'),
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('exams.index'));

        $exam->refresh();
        $this->assertEquals('Ujian SKI Diperbarui', $exam->title);
        $this->assertEquals($newStartTime->format('Y-m-d H:i'), $exam->starts_at->format('Y-m-d H:i'));
        $this->assertEquals($newStartTime->copy()->addMinutes(120)->format('Y-m-d H:i'), $exam->ends_at->format('Y-m-d H:i'));
    }

    /**
     * Test 3: Siswa tidak dapat mengakses ujian jika belum dimulai (starts_at di masa depan).
     */
    public function test_student_cannot_take_upcoming_exam_before_starts_at(): void
    {
        $futureStart = now()->addHours(2);
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Nahwu Masa Depan',
            'subject' => 'Nahwu',
            'duration_minutes' => 60,
            'starts_at' => $futureStart,
            'ends_at' => $futureStart->copy()->addMinutes(60),
            'is_active' => true,
        ]);

        $this->assertTrue($exam->isUpcoming());
        $this->assertFalse($exam->isOpen());

        $response = $this->actingAs($this->siswa)->get(route('student.exams.take', $exam->id));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
    }

    /**
     * Test 4: Siswa tidak dapat mengakses ujian jika sudah melewati ends_at (ujian ditutup).
     */
    public function test_student_cannot_take_expired_exam_after_ends_at(): void
    {
        $pastStart = now()->subHours(3);
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Hadits Kedaluwarsa',
            'subject' => 'Hadits',
            'duration_minutes' => 60,
            'starts_at' => $pastStart,
            'ends_at' => $pastStart->copy()->addMinutes(60), // Berakhir 2 jam lalu
            'is_active' => true,
        ]);

        $this->assertTrue($exam->isEnded());
        $this->assertFalse($exam->isOpen());

        $response = $this->actingAs($this->siswa)->get(route('student.exams.take', $exam->id));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');
    }

    /**
     * Test 5: Siswa dapat mengakses ujian saat ini jika berada dalam rentang starts_at dan ends_at.
     */
    public function test_student_can_take_exam_when_currently_active_and_open(): void
    {
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Tauhid Sedang Berlangsung',
            'subject' => 'Tauhid',
            'duration_minutes' => 60,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addMinutes(50),
            'is_active' => true,
        ]);

        $this->assertFalse($exam->isUpcoming());
        $this->assertFalse($exam->isEnded());
        $this->assertTrue($exam->isOpen());

        $response = $this->actingAs($this->siswa)->get(route('student.exams.take', $exam->id));

        $response->assertOk();
        $response->assertViewHas('remainingSeconds');
        $response->assertViewHas('targetEndTime');
        $this->assertGreaterThan(0, $response->viewData('remainingSeconds'));
    }

    /**
     * Test 6: Dashboard Siswa menampilkan ujian dengan status dan tombol yang tepat.
     */
    public function test_student_dashboard_displays_correct_statuses_and_controls(): void
    {
        // Ujian 1: Mendatang
        Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Mendatang',
            'subject' => 'Bahasa Arab',
            'duration_minutes' => 45,
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addMinutes(105),
            'is_active' => true,
        ]);

        // Ujian 2: Berlangsung
        Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Sedang Buka',
            'subject' => 'Tajwid',
            'duration_minutes' => 60,
            'starts_at' => now()->subMinutes(10),
            'ends_at' => now()->addMinutes(50),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->siswa)->get(route('dashboard.siswa'));

        $response->assertOk();
        $response->assertSee('Ujian Mendatang');
        $response->assertSee('Belum Dimulai');
        $response->assertSee('Ujian Sedang Buka');
        $response->assertSee('Berlangsung');
        $response->assertSee('Mulai Kerjakan');
    }

    /**
     * Test 7: Countdown timer menghitung sisa waktu berdasarkan started_at asli (tahan refresh browser).
     */
    public function test_countdown_timer_calculates_remaining_seconds_based_on_original_started_at(): void
    {
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Tajwid Countdown',
            'subject' => 'Tajwid',
            'duration_minutes' => 30, // 30 menit = 1800 detik
            'is_active' => true,
        ]);

        // Simulasi: Siswa sudah mulai ujian 10 menit yang lalu (600 detik yang lalu)
        \App\Models\ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $this->siswa->id,
            'status' => 'in_progress',
            'started_at' => now()->subMinutes(10),
        ]);

        $response = $this->actingAs($this->siswa)->get(route('student.exams.take', $exam->id));

        $response->assertOk();
        $remainingSeconds = $response->viewData('remainingSeconds');

        // Sisa waktu harus sekitar 20 menit (~1200 detik), bukan ter-reset kembali ke 30 menit (1800 detik)
        $this->assertLessThanOrEqual(1205, $remainingSeconds);
        $this->assertGreaterThan(1190, $remainingSeconds);
    }

    /**
     * Test 8: Siswa dapat mengirim AJAX log pelanggaran integritas dan increment violation_count secara real-time.
     */
    public function test_student_can_log_violation_via_ajax_endpoint(): void
    {
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Pelanggaran',
            'subject' => 'Fiqih',
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        $attempt = \App\Models\ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $this->siswa->id,
            'status' => 'in_progress',
            'started_at' => now(),
            'violation_count' => 0,
            'tab_switches_count' => 0,
        ]);

        $response = $this->actingAs($this->siswa)
            ->postJson(route('student.exams.violation', $exam->id), [
                'event_type' => 'tab_switched',
                'violation_count' => 1,
            ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'violation_count' => 1,
            ]);

        $attempt->refresh();
        $this->assertEquals(1, $attempt->violation_count);
        $this->assertEquals(1, $attempt->tab_switches_count);
        $this->assertCount(1, $attempt->activity_log);
    }

    /**
     * Test 9: Halaman Guru menampilkan jumlah pelanggaran siswa.
     */
    public function test_teacher_can_view_student_violation_count_in_results_and_show_result(): void
    {
        $exam = Exam::create([
            'teacher_id' => $this->guru->id,
            'title' => 'Ujian Hasil Integritas',
            'subject' => 'Tahfidz',
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        $attempt = \App\Models\ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $this->siswa->id,
            'status' => 'submitted',
            'score' => 85,
            'started_at' => now()->subMinutes(25),
            'submitted_at' => now(),
            'violation_count' => 3,
            'tab_switches_count' => 3,
            'activity_log' => [
                [
                    'event' => 'tab_switched',
                    'timestamp' => now()->toIso8601String(),
                    'message' => 'Siswa berpindah tab / membuka aplikasi lain (Pelanggaran #1)',
                ],
            ],
        ]);

        // Guru buka monitoring
        $monitoringResponse = $this->actingAs($this->guru)->get(route('exams.monitoring', $exam->id));
        $monitoringResponse->assertOk();
        $monitoringResponse->assertSee('3 kali');

        // Guru buka show-result siswa
        $showResultResponse = $this->actingAs($this->guru)->get(route('teacher.exams.result', $attempt->id));
        $showResultResponse->assertOk();
        $showResultResponse->assertSee('Jumlah Pelanggaran: 3 kali');
        $showResultResponse->assertSee('Catatan Integritas');

        // Guru buka daftar hasil ujian
        $resultsResponse = $this->actingAs($this->guru)->get(route('exams.results', $exam->id));
        $resultsResponse->assertOk();
        $resultsResponse->assertSee('3 kali');
    }
}
