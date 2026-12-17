<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentDeleteRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'     => 'Admin Hapus',
            'username' => 'admin-hapus',
            'email'    => 'admin-hapus@test.local',
            'role'     => 'admin',
            'password' => 'secret123',
        ]);
    }

    private function createStudent(string $name, string $nis, string $jenjang = 'MTs', string $kelas = 'Kelas 7'): User
    {
        return User::create([
            'name'     => $name,
            'username' => strtolower(str_replace(' ', '-', $name)),
            'nis'      => $nis,
            'email'    => strtolower(str_replace(' ', '-', $name)) . '@test.local',
            'role'     => 'siswa',
            'jenjang'  => $jenjang,
            'kelas'    => $kelas,
            'password' => 'secret123',
        ]);
    }

    public function test_deleting_student_keeps_jenjang_and_kelas_filters(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent('Siswa Hapus', '2026001');

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', [
            'user'    => $student->id,
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 7',
        ]));

        $response->assertRedirect(route('admin.users.siswas', [
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 7',
        ]));
        $response->assertSessionHas('success', 'Akun Siswa Hapus berhasil dihapus.');

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    public function test_class_page_stays_visible_with_empty_state_after_last_student_is_deleted(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent('Siswa Terakhir', '2026002');

        $this->actingAs($admin)->delete(route('admin.users.destroy', [
            'user'    => $student->id,
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 7',
        ]));

        $page = $this->actingAs($admin)->get(route('admin.users.siswas', [
            'jenjang' => 'MTs',
            'kelas'   => 'Kelas 7',
        ]));

        $page->assertOk();
        $page->assertSee('MTs');
        $page->assertSee('Kelas 7');
        $page->assertSee('Belum ada siswa');
        $page->assertDontSee('2026002');
    }

    public function test_deleting_student_without_valid_filter_redirects_to_student_list(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent('Siswa Biasa', '2026003');

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', [
            'user'    => $student->id,
            'jenjang' => 'Tidak Valid',
            'kelas'   => 'Kelas 99',
        ]));

        $response->assertRedirect(route('admin.users.siswas'));
    }
}
