<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JenjangAndTargetClassAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Siswa MA otomatis diarahkan ke /dashboard/ma saat mengakses /dashboard.
     */
    public function test_siswa_ma_is_redirected_to_ma_dashboard(): void
    {
        $siswaMA = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $response = $this->actingAs($siswaMA)->get('/dashboard');
        $response->assertRedirect(route('dashboard.ma'));

        $maDashboard = $this->actingAs($siswaMA)->get('/dashboard/ma');
        $maDashboard->assertStatus(200);
        $maDashboard->assertSee('Madrasah Aliyah (MA)');
    }

    /**
     * Siswa MTs otomatis diarahkan ke /dashboard/mts saat mengakses /dashboard.
     */
    public function test_siswa_mts_is_redirected_to_mts_dashboard(): void
    {
        $siswaMTs = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 7',
        ]);

        $response = $this->actingAs($siswaMTs)->get('/dashboard');
        $response->assertRedirect(route('dashboard.mts'));

        $mtsDashboard = $this->actingAs($siswaMTs)->get('/dashboard/mts');
        $mtsDashboard->assertStatus(200);
        $mtsDashboard->assertSee('Madrasah Tsanawiyah (MTs)');
    }

    /**
     * Siswa hanya melihat ujian yang sesuai dengan Jenjang dan Target Kelas-nya.
     */
    public function test_siswa_only_sees_exams_matching_jenjang_and_target_class(): void
    {
        $guru = User::factory()->create([
            'role'           => 'guru',
            'taught_classes' => ['Kelas 7', 'Kelas 8', 'Kelas 10', 'Kelas 11'],
        ]);

        // Ujian 1: Khusus MA - Target Kelas 10
        Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Biologi Kelas 10',
            'subject'          => 'Biologi',
            'duration_minutes' => 60,
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 10'],
            'is_active'        => true,
        ]);

        // Ujian 2: Khusus MA - Target Kelas 11
        Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Sosiologi Kelas 11',
            'subject'          => 'Sosiologi',
            'duration_minutes' => 60,
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 11'],
            'is_active'        => true,
        ]);

        // Ujian 3: Khusus MTs - Target Kelas 7
        Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian IPA MTs Kelas 7',
            'subject'          => 'IPA',
            'duration_minutes' => 60,
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 7'],
            'is_active'        => true,
        ]);

        // Siswa login: Siswa MA Kelas 10
        $siswaMA = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $response = $this->actingAs($siswaMA)->get('/dashboard/ma');
        $response->assertStatus(200);
        $response->assertSee('Ujian Biologi Kelas 10');
        $response->assertDontSee('Ujian Sosiologi Kelas 11');
        $response->assertDontSee('Ujian IPA MTs Kelas 7');

        // Siswa login: Siswa MTs Kelas 7
        $siswaMTs = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 7',
        ]);

        $responseMTs = $this->actingAs($siswaMTs)->get('/dashboard/mts');
        $responseMTs->assertStatus(200);
        $responseMTs->assertSee('Ujian IPA MTs Kelas 7');
        $responseMTs->assertDontSee('Ujian Biologi Kelas 10');
        $responseMTs->assertDontSee('Ujian Sosiologi Kelas 11');
    }

    /**
     * Siswa dilarang mengerjakan ujian jika jenjang atau target kelas tidak cocok.
     */
    public function test_siswa_cannot_take_exam_if_class_or_jenjang_mismatches(): void
    {
        $guru = User::factory()->create([
            'role'           => 'guru',
            'taught_classes' => ['Kelas 11'],
        ]);

        $examMA11 = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Geografi Kelas 11',
            'subject'          => 'Geografi',
            'duration_minutes' => 60,
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 11'],
            'is_active'        => true,
        ]);

        // Siswa Kelas 10 mencoba mengerjakan ujian Kelas 11
        $siswa10 = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $response = $this->actingAs($siswa10)->get(route('student.exams.take', $examMA11));
        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /**
     * Guru dapat melihat halaman ujian MA dan MTs terpisah.
     */
    public function test_guru_can_access_ma_and_mts_exam_pages(): void
    {
        $guru = User::factory()->create([
            'role' => 'guru',
        ]);

        Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Fikih MA',
            'subject'          => 'Fikih',
            'duration_minutes' => 60,
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 11'],
            'is_active'        => true,
        ]);

        Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Bahasa Arab MTs',
            'subject'          => 'Bahasa Arab',
            'duration_minutes' => 60,
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 8'],
            'is_active'        => true,
        ]);

        // Akses route /exams/ma
        $respMA = $this->actingAs($guru)->get('/exams/ma');
        $respMA->assertStatus(200);
        $respMA->assertSee('Daftar Ujian - Unit Madrasah Aliyah (MA)');
        $respMA->assertSee('Ujian Fikih MA');
        $respMA->assertDontSee('Ujian Bahasa Arab MTs');

        // Akses route /exams/mts
        $respMTs = $this->actingAs($guru)->get('/exams/mts');
        $respMTs->assertStatus(200);
        $respMTs->assertSee('Daftar Ujian - Unit Madrasah Tsanawiyah (MTs)');
        $respMTs->assertSee('Ujian Bahasa Arab MTs');
        $respMTs->assertDontSee('Ujian Fikih MA');
    }

    /**
     * Guru dapat membuat ujian baru dengan memilih Jenjang dan Target Kelas standar,
     * serta sistem menolak kelas lama atau lintas jenjang.
     */
    public function test_guru_can_create_exam_with_standard_target_classes_and_rejects_invalid(): void
    {
        $guru = User::factory()->create([
            'role'           => 'guru',
            'taught_classes' => ['Kelas 7', 'Kelas 8'],
        ]);

        $response = $this->actingAs($guru)->post('/exams', [
            'title'            => 'Ujian Hadits MTs 7-8',
            'subject'          => 'Hadits',
            'duration_minutes' => 90,
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 7', 'Kelas 8'],
            'is_active'        => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('exams', [
            'teacher_id' => $guru->id,
            'title'      => 'Ujian Hadits MTs 7-8',
            'jenjang'    => 'MTs',
        ]);

        $exam = Exam::where('title', 'Ujian Hadits MTs 7-8')->first();
        $this->assertEquals(['Kelas 7', 'Kelas 8'], $exam->target_classes);

        // Tolak kelas lama (7B / 12 IPS) atau lintas jenjang
        $invalidResp = $this->actingAs($guru)->post('/exams', [
            'title'            => 'Ujian Tidak Valid',
            'subject'          => 'Hadits',
            'duration_minutes' => 60,
            'jenjang'          => 'MTs',
            'target_classes'   => ['Kelas 7B'],
        ]);
        $invalidResp->assertSessionHasErrors(['target_classes.0']);
    }

    /**
     * Form profil, buat ujian, dan edit ujian menampilkan tepat 6 kelas standar tanpa peminatan IPA/IPS.
     */
    public function test_profile_and_exam_forms_display_only_six_standard_classes(): void
    {
        $guru = User::factory()->create([
            'role' => 'guru',
            'taught_classes' => [],
        ]);

        $exam = Exam::create([
            'teacher_id'       => $guru->id,
            'title'            => 'Ujian Akidah',
            'subject'          => 'Akidah',
            'duration_minutes' => 60,
            'jenjang'          => 'MA',
            'target_classes'   => ['Kelas 12'],
            'is_active'        => true,
        ]);

        foreach ([route('profile.edit'), route('exams.create'), route('exams.edit', $exam)] as $url) {
            $resp = $this->actingAs($guru)->get($url);
            $resp->assertStatus(200);
            foreach (['Kelas 7', 'Kelas 8', 'Kelas 9', 'Kelas 10', 'Kelas 11', 'Kelas 12'] as $cls) {
                $resp->assertSee($cls);
            }
            $resp->assertDontSee('Kelas 7A');
            $resp->assertDontSee('Kelas 7B');
            $resp->assertDontSee('Kelas 10 IPA');
            $resp->assertDontSee('Kelas 12 IPS');
        }

        // Validasi profile siswa menolak kelas lama & menerima kelas standar
        $siswa = User::factory()->create([
            'role'    => 'siswa',
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 10',
        ]);

        $badProfile = $this->actingAs($siswa)->put(route('profile.update'), [
            'name'    => $siswa->name,
            'email'   => $siswa->email,
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 12 IPS',
        ]);
        $badProfile->assertSessionHasErrors(['kelas']);

        $goodProfile = $this->actingAs($siswa)->put(route('profile.update'), [
            'name'    => $siswa->name,
            'email'   => $siswa->email,
            'jenjang' => 'MA',
            'kelas'   => 'Kelas 12',
        ]);
        $goodProfile->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'id'    => $siswa->id,
            'kelas' => 'Kelas 12',
        ]);
    }
}
