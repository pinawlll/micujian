<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login.
     * Jika pengguna sudah login, langsung arahkan ke dashboard sesuai role masing-masing (Siswa atau Guru).
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectUserByRole(Auth::user());
        }

        return view('auth.login');
    }

    /**
     * Memproses autentikasi masuk (Login).
     */
    public function login(Request $request)
    {
        // Validasi input: menerima role siswa, guru, atau admin
        $request->validate([
            'role'     => 'required|in:siswa,guru,admin',
            'login'    => 'required|string',
            'password' => 'required|string',
        ], [
            'role.required'     => 'Pilih role akun terlebih dahulu (Siswa, Guru, atau Admin).',
            'role.in'           => 'Pilihan role tidak valid.',
            'login.required'    => ($request->role === 'admin') ? 'Username Admin wajib diisi.' : (($request->role === 'guru') ? 'NIP Guru wajib diisi.' : 'NIS Siswa wajib diisi.'),
            'password.required' => 'Password wajib diisi.',
        ]);

        $roleInput  = strtolower(trim($request->role));
        $loginInput = trim($request->login);
        $password   = $request->password;

        // Cari user yang sesuai dengan role dan identitas
        $user = User::where('role', $roleInput)
            ->where(function ($query) use ($loginInput, $roleInput) {
                if ($roleInput === 'admin') {
                    $query->where('username', $loginInput)
                          ->orWhere('email', $loginInput);
                } elseif ($roleInput === 'guru') {
                    $query->where('nip', $loginInput)
                          ->orWhere('username', $loginInput)
                          ->orWhere('email', $loginInput);
                } else {
                    $query->where('nis', $loginInput)
                          ->orWhere('username', $loginInput)
                          ->orWhere('email', $loginInput);
                }
            })
            ->first();

        // Jika user tidak ditemukan
        if (!$user) {
            $roleLabel = ($roleInput === 'admin') ? 'Admin (Username)' : (($roleInput === 'siswa') ? 'Siswa (NIS)' : 'Guru (NIP)');

            return back()
                ->withInput($request->only('role', 'login'))
                ->withErrors([
                    'login' => "Akun tidak ditemukan. Pastikan role {$roleLabel} dan identitas sudah benar.",
                ]);
        }

        // Cek kecocokan password
        if (!Hash::check($password, $user->password)) {
            return back()
                ->withInput($request->only('role', 'login'))
                ->withErrors([
                    'password' => 'Password yang Anda masukkan salah.',
                ]);
        }

        // Jika verifikasi berhasil, lakukan login dan regenerasi session
        Auth::login($user, $request->has('remember'));
        $request->session()->regenerate();

        // Tentukan URL tujuan sesuai role dan jenjang
        $roleDashboard = route('dashboard.guru');
        if ($user->role === 'admin') {
            $roleDashboard = route('admin.users.index');
        } elseif ($user->role === 'siswa') {
            if ($user->jenjang === 'MTs') {
                $roleDashboard = route('dashboard.mts');
            } elseif ($user->jenjang === 'MA') {
                $roleDashboard = route('dashboard.ma');
            } else {
                $roleDashboard = route('dashboard.siswa');
            }
        }

        // Bersihkan url.intended jika URL tersebut milik role lain agar tidak memicu 403 atau redirect loop
        $intended = $request->session()->get('url.intended');
        if ($intended) {
            $isMismatch = ($user->role === 'siswa' && (str_contains($intended, '/exams/create') || str_contains($intended, '/teacher') || str_contains($intended, '/dashboard/guru') || str_contains($intended, '/admin')))
                || ($user->role === 'guru' && (str_contains($intended, '/dashboard/siswa') || str_contains($intended, '/dashboard/ma') || str_contains($intended, '/dashboard/mts') || str_contains($intended, '/take') || str_contains($intended, '/admin')))
                || ($user->role === 'admin' && (str_contains($intended, '/dashboard/siswa') || str_contains($intended, '/dashboard/ma') || str_contains($intended, '/dashboard/mts') || str_contains($intended, '/take') || str_contains($intended, '/dashboard/guru') || str_contains($intended, '/exams')));

            if ($isMismatch) {
                $request->session()->forget('url.intended');
                return redirect($roleDashboard)->with('success', "Selamat datang kembali, {$user->name}!");
            }
        }

        return redirect()->intended($roleDashboard)
            ->with('success', "Selamat datang kembali, {$user->name}!");
    }

    /**
     * Memproses keluar sistem (Logout).
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    /**
     * Helper redirect berdasarkan role pengguna.
     */
    protected function redirectUserByRole($user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index');
        }

        if ($user->role === 'siswa') {
            if ($user->jenjang === 'MTs') {
                return redirect()->route('dashboard.mts');
            }
            if ($user->jenjang === 'MA') {
                return redirect()->route('dashboard.ma');
            }
            return redirect()->route('dashboard.siswa');
        }

        return redirect()->route('dashboard.guru');
    }
}