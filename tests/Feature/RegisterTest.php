<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Halaman registrasi dapat dimuat dengan sukses dan menampilkan 6 kelas standar.
     */
    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
        $response->assertSee('Daftar Akun Baru');
        $response->assertSee('Jenjang Pendidikan *');
        $response->assertSee('Kelas *');
        $response->assertSee('Kelas Ajar yang Diampu');
        $response->assertSee('autocomplete="new-password"', false);

        foreach (['Kelas 7', 'Kelas 8', 'Kelas 9', 'Kelas 10', 'Kelas 11', 'Kelas 12'] as $standardClass) {
            $response->assertSee($standardClass);
        }

        $response->assertDontSee('Kelas 7A');
        $response->assertDontSee('Kelas 7B');
        $response->assertDontSee('Kelas 10 IPA');
        $response->assertDontSee('Kelas 12 IPS');
    }

    /**
     * Pendaftaran siswa MA berhasil dan menyimpan jenjang serta kelas standar ke database.
     */
    public function test_siswa_ma_registration_stores_jenjang_and_kelas(): void
    {
        $response = $this->post('/register', [
            'role' => 'siswa',
            'name' => 'Ahmad Santri MA',
            'login' => '20261101',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2009-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'jenjang' => 'MA',
            'kelas' => 'Kelas 10',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard.ma'));

        $this->assertDatabaseHas('users', [
            'name' => 'Ahmad Santri MA',
            'nis' => '20261101',
            'role' => 'siswa',
            'jenjang' => 'MA',
            'kelas' => 'Kelas 10',
        ]);

        $this->assertAuthenticated();
    }

    /**
     * Pendaftaran siswa MTs berhasil dan mengarahkan ke dashboard MTs.
     */
    public function test_siswa_mts_registration_stores_jenjang_and_kelas(): void
    {
        $response = $this->post('/register', [
            'role' => 'siswa',
            'name' => 'Fatimah MTs',
            'login' => '20261102',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2012-05-10',
            'jenis_kelamin' => 'Perempuan',
            'jenjang' => 'MTs',
            'kelas' => 'Kelas 7',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard.mts'));

        $this->assertDatabaseHas('users', [
            'name' => 'Fatimah MTs',
            'nis' => '20261102',
            'role' => 'siswa',
            'jenjang' => 'MTs',
            'kelas' => 'Kelas 7',
        ]);

        $this->assertAuthenticated();
    }

    /**
     * Pendaftaran siswa gagal jika menggunakan kelas lama (IPA/IPS/7A) atau lintas jenjang.
     */
    public function test_siswa_registration_rejects_legacy_or_mismatched_classes(): void
    {
        $legacyResponse = $this->post('/register', [
            'role' => 'siswa',
            'name' => 'Siswa Kelas Lama',
            'login' => '20261104',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2009-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'jenjang' => 'MA',
            'kelas' => 'Kelas 10 IPA',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $legacyResponse->assertSessionHasErrors(['kelas']);

        $mismatchResponse = $this->post('/register', [
            'role' => 'siswa',
            'name' => 'Siswa Lintas Jenjang',
            'login' => '20261105',
            'tempat_lahir' => 'Samarinda',
            'tanggal_lahir' => '2012-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'jenjang' => 'MTs',
            'kelas' => 'Kelas 10',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $mismatchResponse->assertSessionHasErrors(['kelas']);
    }

    /**
     * Pendaftaran siswa gagal jika jenjang atau kelas kosong.
     */
    public function test_siswa_registration_fails_without_jenjang_or_kelas(): void
    {
        $response = $this->post('/register', [
            'role' => 'siswa',
            'name' => 'Santri Tanpa Kelas',
            'login' => '20261103',
            'jenjang' => '',
            'kelas' => '',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors(['jenjang', 'kelas']);
        $this->assertDatabaseMissing('users', [
            'name' => 'Santri Tanpa Kelas',
            'nis' => '20261103',
        ]);
    }

    /**
     * Pendaftaran guru berhasil dan menyimpan taught_classes standar.
     */
    public function test_guru_registration_stores_taught_classes(): void
    {
        $response = $this->post('/register', [
            'role' => 'guru',
            'name' => 'Ustadz Abdullah',
            'login' => '198501012026011001',
            'taught_classes' => ['Kelas 7', 'Kelas 8', 'Kelas 10'],
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));

        $guru = User::where('nip', '198501012026011001')->first();
        $this->assertNotNull($guru);
        $this->assertEquals('guru', $guru->role);
        $this->assertEquals(['Kelas 7', 'Kelas 8', 'Kelas 10'], $guru->taught_classes);

        $this->assertAuthenticated();
    }
}
