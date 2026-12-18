<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    /**
     * Menampilkan form pendaftaran akun siswa atau guru.
     */
    public function showRegisterForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        $allClasses = Exam::getAllClasses();

        return view('auth.register', compact('allClasses'));
    }

    /**
     * Memproses pendaftaran akun siswa atau guru baru.
     */
    public function register(Request $request)
    {
        $role = strtolower(trim((string) $request->input('role', 'siswa')));
        if (!in_array($role, ['siswa', 'guru'], true)) {
            $role = 'siswa';
        }

        $rules = [
            'role'           => ['required', Rule::in(['siswa', 'guru'])],
            'name'           => ['required', 'string', 'max:255'],
            'login'          => [
                'required',
                'string',
                'max:255',
                function (string $attribute, $value, $fail) {
                    $login = trim((string) $value);
                    $exists = User::where('nis', $login)
                        ->orWhere('nip', $login)
                        ->orWhere('username', $login)
                        ->orWhere('email', $login)
                        ->exists();

                    if ($exists) {
                        $fail('Identitas login tersebut sudah terdaftar.');
                    }
                },
            ],
            'password'       => ['required', 'string', 'min:8', 'confirmed'],
            'tempat_lahir'   => ['nullable', 'string', 'max:100'],
            'tanggal_lahir'  => ['nullable', 'date'],
            'jenis_kelamin'  => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
        ];

        if ($role === 'siswa') {
            $rules['jenjang'] = ['required', Rule::in(['MA', 'MTs'])];
            $rules['kelas'] = [
                'required',
                'string',
                Rule::in(Exam::getClassesByJenjang((string) $request->input('jenjang'))),
            ];
        } else {
            $rules['taught_classes'] = ['required', 'array', 'min:1'];
            $rules['taught_classes.*'] = ['string', Rule::in(Exam::getAllClasses())];
        }

        $messages = [
            'role.required'        => 'Pilih role akun terlebih dahulu.',
            'role.in'              => 'Role pendaftaran tidak valid.',
            'name.required'        => 'Nama lengkap wajib diisi.',
            'login.required'       => $role === 'guru' ? 'NIP wajib diisi.' : 'NIS wajib diisi.',
            'password.required'    => 'Password wajib diisi.',
            'password.min'         => 'Password minimal 8 karakter.',
            'password.confirmed'   => 'Konfirmasi password tidak cocok.',
            'jenjang.required'     => 'Jenjang pendidikan wajib dipilih.',
            'jenjang.in'           => 'Jenjang pendidikan harus MA atau MTs.',
            'kelas.required'       => 'Kelas wajib dipilih.',
            'kelas.in'             => 'Kelas tidak sesuai dengan jenjang pendidikan yang dipilih.',
            'taught_classes.required' => 'Pilih minimal satu kelas ajar yang diampu.',
            'taught_classes.min'   => 'Pilih minimal satu kelas ajar yang diampu.',
            'taught_classes.*.in'  => 'Kelas ajar yang dipilih tidak valid.',
        ];

        $validated = $request->validate($rules, $messages);

        $login = trim((string) $validated['login']);
        $safeLocal = preg_replace('/[^A-Za-z0-9._-]/', '', $login) ?: 'user';
        $email = strtolower($role . '-' . $safeLocal . '-' . Str::lower(Str::random(6)) . '@mic.local');

        $data = [
            'name'          => trim((string) $validated['name']),
            'role'          => $role,
            'email'         => $email,
            'password'      => Hash::make($validated['password']),
            'tempat_lahir'  => $validated['tempat_lahir'] ?? null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
        ];

        if ($role === 'siswa') {
            $data['nis'] = $login;
            $data['jenjang'] = $validated['jenjang'];
            $data['kelas'] = $validated['kelas'];
        } else {
            $data['nip'] = $login;
            $data['username'] = $login;
            $data['taught_classes'] = array_values(array_unique($validated['taught_classes']));
        }

        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        if ($role === 'siswa') {
            $target = $user->jenjang === 'MTs'
                ? route('dashboard.mts')
                : route('dashboard.ma');

            return redirect($target)->with('success', "Pendaftaran berhasil. Selamat datang, {$user->name}!");
        }

        return redirect()->route('dashboard')
            ->with('success', "Pendaftaran berhasil. Selamat datang, {$user->name}!");
    }

    protected function redirectByRole(User $user)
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
