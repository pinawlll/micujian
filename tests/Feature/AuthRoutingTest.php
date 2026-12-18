<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRoutingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Unauthenticated guest diarahkan ke /login saat mengakses root (/).
     */
    public function test_guest_is_redirected_to_login_from_root(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }

    /**
     * Unauthenticated guest tidak bisa mengakses dashboard dan diarahkan ke /login.
     */
    public function test_guest_cannot_access_dashboards(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/dashboard/guru')->assertRedirect('/login');
        $this->get('/dashboard/siswa')->assertRedirect('/login');
    }

    /**
     * Siswa yang sudah login diarahkan ke dashboard siswa dari root (/).
     */
    public function test_authenticated_siswa_is_redirected_to_siswa_dashboard(): void
    {
        $siswa = User::create([
            'name' => 'Siswa Test',
            'role' => 'siswa',
            'nis' => '99990001',
            'email' => 'siswa@test.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($siswa)->get('/');
        $response->assertRedirect(route('dashboard.siswa'));

        $dashboardResponse = $this->actingAs($siswa)->get('/dashboard/siswa');
        $dashboardResponse->assertStatus(200);
    }

    /**
     * Guru yang sudah login diarahkan ke dashboard guru dari root (/).
     */
    public function test_authenticated_guru_is_redirected_to_guru_dashboard(): void
    {
        $guru = User::create([
            'name' => 'Guru Test',
            'role' => 'guru',
            'username' => 'testguru',
            'email' => 'guru@test.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($guru)->get('/');
        $response->assertRedirect(route('dashboard.guru'));

        $dashboardResponse = $this->actingAs($guru)->get('/dashboard/guru');
        $dashboardResponse->assertStatus(200);
    }

    /**
     * Siswa tidak boleh mengakses halaman guru (403 Forbidden).
     */
    public function test_siswa_cannot_access_guru_dashboard(): void
    {
        $siswa = User::create([
            'name' => 'Siswa Test',
            'role' => 'siswa',
            'nis' => '99990001',
            'email' => 'siswa@test.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($siswa)->get('/dashboard/guru');
        $response->assertStatus(403);
    }

    /**
     * Guru tidak boleh mengakses halaman pengerjaan soal siswa (403 Forbidden).
     */
    public function test_guru_cannot_access_siswa_dashboard(): void
    {
        $guru = User::create([
            'name' => 'Guru Test',
            'role' => 'guru',
            'username' => 'testguru',
            'email' => 'guru@test.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->actingAs($guru)->get('/dashboard/siswa');
        $response->assertStatus(403);
    }

    /**
     * Role di luar siswa, guru, dan admin ditolak oleh validasi login.
     */
    public function test_role_other_than_siswa_and_guru_is_rejected(): void
    {
        $response = $this->post('/login', [
            'role' => 'operator',
            'login' => 'admin01',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertGuest();
    }

    /**
     * Admin dapat login dan diarahkan ke halaman manajemen pengguna.
     */
    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'role' => 'admin',
            'username' => 'admin01',
            'email' => 'admin@test.com',
            'password' => Hash::make('password'),
        ]);

        $response = $this->post('/login', [
            'role' => 'admin',
            'login' => 'admin01',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticatedAs($admin);
    }

    /**
     * Siswa dan Guru dapat login dan logout dengan benar.
     */
    public function test_siswa_and_guru_can_login_and_logout(): void
    {
        // Test Login Siswa
        $siswa = User::create([
            'name' => 'Siswa Demo',
            'role' => 'siswa',
            'nis' => '20260001',
            'email' => 'siswa@demo.test',
            'password' => Hash::make('password'),
        ]);

        $loginSiswa = $this->post('/login', [
            'role' => 'siswa',
            'login' => '20260001',
            'password' => 'password',
        ]);
        $loginSiswa->assertRedirect(route('dashboard.siswa'));
        $this->assertAuthenticatedAs($siswa);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();

        // Test Login Guru
        $guru = User::create([
            'name' => 'Guru Demo',
            'role' => 'guru',
            'username' => 'guru01',
            'email' => 'guru@demo.test',
            'password' => Hash::make('password'),
        ]);

        $loginGuru = $this->post('/login', [
            'role' => 'guru',
            'login' => 'guru01',
            'password' => 'password',
        ]);
        $loginGuru->assertRedirect(route('dashboard.guru'));
        $this->assertAuthenticatedAs($guru);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
