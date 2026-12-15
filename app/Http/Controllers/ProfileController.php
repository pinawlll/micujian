<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        return view('profile.show', compact('user'));
    }

    public function index()
    {
        return $this->show();
    }

    public function edit()
    {
        return $this->show();
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|max:255|unique:users,email,' . $user->id,
            'tempat_lahir'  => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            'avatar'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ];

        if ($user->role === 'siswa') {
            $effectiveJenjang = $request->input('jenjang', $user->jenjang);
            $allowedClasses = $effectiveJenjang
                ? Exam::getClassesByJenjang($effectiveJenjang)
                : Exam::getAllClasses();
            $rules['jenjang'] = 'nullable|in:MA,MTs';
            $rules['kelas']   = ['nullable', 'string', 'max:100', Rule::in($allowedClasses)];
        } elseif ($user->role === 'guru') {
            $rules['nip'] = 'nullable|string|max:50|unique:users,nip,' . $user->id;
            $rules['taught_classes'] = 'nullable|array';
            $rules['taught_classes.*'] = ['string', 'max:50', Rule::in(Exam::getAllClasses())];
        }

        $messages = [
            'name.required'       => 'Nama lengkap wajib diisi.',
            'email.required'      => 'Alamat email wajib diisi.',
            'email.email'         => 'Format alamat email tidak valid.',
            'email.unique'        => 'Alamat email sudah digunakan oleh pengguna lain.',
            'kelas.in'            => 'Pilihan kelas tidak valid untuk jenjang yang dipilih (gunakan Kelas 7-9 untuk MTs atau Kelas 10-12 untuk MA).',
            'taught_classes.*.in' => 'Pilihan kelas ajar harus menggunakan daftar kelas standar (Kelas 7 s.d. Kelas 12).',
            'tanggal_lahir.date'  => 'Format tanggal lahir tidak valid.',
            'jenis_kelamin.in'    => 'Pilihan jenis kelamin harus Laki-laki atau Perempuan.',
            'avatar.image'        => 'File yang diunggah harus berupa gambar.',
            'avatar.mimes'        => 'Format file foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'avatar.max'          => 'Ukuran file foto maksimal adalah 5MB.',
            'profile_photo.image' => 'File yang diunggah harus berupa gambar.',
            'profile_photo.mimes' => 'Format file foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'profile_photo.max'   => 'Ukuran file foto maksimal adalah 5MB.',
            'nip.unique'          => 'NIP sudah digunakan oleh guru lain.',
        ];

        $validated = $request->validate($rules, $messages);

        $data = [
            'name'          => $validated['name'],
            'email'         => $validated['email'],
            'tempat_lahir'  => $request->filled('tempat_lahir') ? trim($request->input('tempat_lahir')) : null,
            'tanggal_lahir' => $request->filled('tanggal_lahir') ? $request->input('tanggal_lahir') : null,
            'jenis_kelamin' => $request->filled('jenis_kelamin') ? $request->input('jenis_kelamin') : null,
        ];

        if ($user->role === 'siswa') {
            if ($request->filled('jenjang')) {
                $data['jenjang'] = $request->input('jenjang');
            }
            $data['kelas'] = $validated['kelas'] ?? null;
        } elseif ($user->role === 'guru') {
            if (isset($validated['nip']) && trim((string) $validated['nip']) !== '') {
                $nipClean = trim((string) $validated['nip']);
                $data['nip'] = $nipClean;
                if (!User::where('username', $nipClean)->where('id', '!=', $user->id)->exists()) {
                    $data['username'] = $nipClean;
                }
            }
            $data['taught_classes'] = Exam::normalizeClassList($request->input('taught_classes', []));
        }

        // Upload Foto Profil / Avatar jika ada file baru diunggah
        $uploadedFile = $request->file('avatar') ?? $request->file('profile_photo');
        if ($uploadedFile) {
            // Hapus foto lama jika ada di storage
            $oldPath = $user->getRawOriginal('avatar') ?: $user->getRawOriginal('profile_photo');
            if ($oldPath) {
                $cleanOld = ltrim(preg_replace('/^(public\/|storage\/)+/', '', $oldPath), '/');
                if (Storage::disk('public')->exists($cleanOld)) {
                    Storage::disk('public')->delete($cleanOld);
                }
            }

            // Simpan foto ke disk 'public' di folder 'avatars'
            $path = $uploadedFile->store('avatars', 'public');
            // Pastikan format path bersih seperti 'avatars/namafile.jpg' (tanpa diawali 'public/')
            $cleanPath = ltrim(preg_replace('/^(public\/|storage\/)+/', '', $path), '/');
            $data['avatar'] = $cleanPath;
            $data['profile_photo'] = $cleanPath;
        }

        // Opsi jika pengguna ingin menghapus foto profil
        if ($request->boolean('remove_avatar') || $request->boolean('remove_photo')) {
            $oldPath = $user->getRawOriginal('avatar') ?: $user->getRawOriginal('profile_photo');
            if ($oldPath) {
                $cleanOld = ltrim(preg_replace('/^(public\/|storage\/)+/', '', $oldPath), '/');
                if (Storage::disk('public')->exists($cleanOld)) {
                    Storage::disk('public')->delete($cleanOld);
                }
            }
            $data['avatar'] = null;
            $data['profile_photo'] = null;
        }

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required'         => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required'                 => 'Password baru wajib diisi.',
            'password.min'                      => 'Password baru minimal harus 6 karakter.',
            'password.confirmed'                => 'Konfirmasi password baru tidak cocok.',
        ]);

        Auth::user()->update([
            'password'       => Hash::make($request->password),
            'plain_password' => $request->password,
        ]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
