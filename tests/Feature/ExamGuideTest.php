<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamGuideTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, string $username): User
    {
        return User::create([
            'name'     => ucfirst($role) . ' Panduan',
            'username' => $username,
            'email'    => $username . '@test.local',
            'role'     => $role,
            'password' => 'secret123',
        ]);
    }

    public function test_create_exam_page_has_guide_button_next_to_back_button(): void
    {
        $guru = $this->createUser('guru', 'guru-panduan');

        $response = $this->actingAs($guru)->get(route('exams.create'));

        $response->assertOk()
            ->assertSee('Panduan Membuat Soal')
            ->assertSee(route('exams.guide'), false)
            ->assertSeeInOrder(['Kembali', 'Panduan Membuat Soal']);
    }

    public function test_guru_can_open_dedicated_question_guide_page(): void
    {
        $guru = $this->createUser('guru', 'guru-guide');

        $response = $this->actingAs($guru)->get(route('exams.guide'));

        $response->assertOk()
            ->assertSee('Panduan Membuat Soal')
            ->assertSee('Membuat Ujian Baru')
            ->assertSee('Menambahkan Pilihan Jawaban')
            ->assertSee('Jumlah Pilihan Jawaban')
            ->assertSee('5 Pilihan (A&ndash;E)', false)
            ->assertSee('Menentukan Kunci Jawaban')
            ->assertSee('Mengatur Bobot dan Nilai')
            ->assertSee('Menggunakan Gambar Jika Tersedia')
            ->assertSee('Menyimpan dan Mengelola Soal')
            ->assertSee('Memasukkan Soal ke Ujian')
            ->assertSee('Contoh Soal')
            ->assertSee('Apa nama kitab suci umat Islam');
    }

    public function test_non_guru_cannot_open_question_guide_page(): void
    {
        $siswa = $this->createUser('siswa', 'siswa-guide');

        $this->actingAs($siswa)
            ->get(route('exams.guide'))
            ->assertForbidden();
    }
}
