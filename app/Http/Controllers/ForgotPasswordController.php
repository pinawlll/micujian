<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ForgotPasswordController extends Controller
{
    /**
     * Menampilkan form Lupa / Reset Password Mandiri.
     */
    public function showForgotPasswordForm()
    {
        // Jika pengguna sudah login, arahkan langsung ke dashboard sesuai role
        if (Auth::check()) {
            $user = Auth::user();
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

        return view('auth.forgot-password');
    }

    /**
     * Memproses verifikasi identitas & tanggal lahir serta memperbarui password akun.
     */
    public function resetPassword(Request $request)
    {
        // 1. Validasi Input Form
        $rules = [
            'role'          => 'required|in:siswa,guru',
            'login'         => 'required|string',
            'tanggal_lahir' => 'required|date',
            'password'      => 'required|string|min:6|confirmed',
        ];

        $messages = [
            'role.required'          => 'Pilih peran akun (Siswa atau Guru).',
            'role.in'                => 'Pilihan peran tidak valid. Pilih Siswa atau Guru.',
            'login.required'         => ($request->role === 'guru') ? 'NIP Guru wajib diisi.' : 'NIS Siswa wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi untuk verifikasi identitas.',
            'tanggal_lahir.date'     => 'Format tanggal lahir tidak valid.',
            'password.required'      => 'Password baru wajib diisi.',
            'password.min'           => 'Password baru minimal harus 6 karakter.',
            'password.confirmed'     => 'Konfirmasi password baru tidak cocok.',
        ];

        $request->validate($rules, $messages);

        $roleInput     = strtolower(trim($request->role));
        $identityInput = trim($request->login);
        $roleLabel     = ($roleInput === 'guru') ? 'Guru (NIP)' : 'Siswa (NIS)';

        // 2. Cari Akun Pengguna Berdasarkan Role dan Nomor Identitas
        $user = User::where('role', $roleInput)
            ->where(function ($query) use ($identityInput, $roleInput) {
                if ($roleInput === 'guru') {
                    $query->where('nip', $identityInput)
                          ->orWhere('username', $identityInput)
                          ->orWhere('email', $identityInput);
                } else {
                    $query->where('nis', $identityInput)
                          ->orWhere('username', $identityInput)
                          ->orWhere('email', $identityInput);
                }
            })
            ->first();

        // 3. Verifikasi Keberadaan Akun
        if (!$user) {
            return back()
                ->withInput($request->only('role', 'login', 'tanggal_lahir'))
                ->withErrors([
                    'login' => "Akun {$roleLabel} dengan nomor identitas '{$identityInput}' tidak ditemukan dalam sistem.",
                ]);
        }

        // 4. Verifikasi Keberadaan Data Tanggal Lahir pada Akun
        if (empty($user->tanggal_lahir)) {
            return back()
                ->withInput($request->only('role', 'login', 'tanggal_lahir'))
                ->withErrors([
                    'tanggal_lahir' => "Akun ini belum memiliki data tanggal lahir yang terdaftar. Silakan hubungi administrator atau wali kelas.",
                ]);
        }

        // 5. Verifikasi Kecocokan Tanggal Lahir
        try {
            $inputDob = Carbon::parse($request->tanggal_lahir)->format('Y-m-d');
            $userDob  = Carbon::parse($user->tanggal_lahir)->format('Y-m-d');

            if ($inputDob !== $userDob) {
                return back()
                    ->withInput($request->only('role', 'login', 'tanggal_lahir'))
                    ->withErrors([
                        'tanggal_lahir' => 'Tanggal lahir yang dimasukkan tidak sesuai dengan data akun terdaftar.',
                    ]);
            }
        } catch (\Exception $e) {
            return back()
                ->withInput($request->only('role', 'login', 'tanggal_lahir'))
                ->withErrors([
                    'tanggal_lahir' => 'Terjadi kesalahan saat memverifikasi tanggal lahir. Pastikan format tanggal benar.',
                ]);
        }

        // 6. Perbarui Password Akun
        $user->password = Hash::make($request->password);
        $user->plain_password = $request->password;
        $user->save();

        // 7. Redirect ke Halaman Login dengan Notifikasi Sukses SweetAlert2
        return redirect()->route('login')->with([
            'success'    => "Password untuk akun {$user->name} ({$roleLabel}) berhasil diperbarui! Silakan masuk menggunakan password baru.",
            'swal_reset' => true,
        ]);
    }
}

