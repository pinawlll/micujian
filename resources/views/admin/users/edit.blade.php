@extends('layouts.app')

@section('title', 'Edit Akun Pengguna — MIC')

@section('content')
<div class="max-w-3xl mx-auto space-y-6 py-2">
    @include('admin._hero', [
        'badgeText' => 'Manajemen Akun',
        'icon' => 'fa-solid fa-user-pen',
        'title' => 'Edit Akun Pengguna',
        'subtitle' => "Perbarui identitas, kelas, dan pengaturan akun {$user->name}.",
        'backUrl' => route($user->role === 'guru' ? 'admin.users.gurus' : ($user->role === 'siswa' ? 'admin.users.siswas' : 'admin.users.index')),
        'backLabel' => $user->role === 'guru' ? 'Kembali ke Daftar Guru' : ($user->role === 'siswa' ? 'Kembali ke Daftar Siswa' : 'Kembali ke Dashboard Admin'),
    ])

    <div class="bg-pesantren-ivory/95 rounded-3xl shadow-sm p-6 border border-pesantren-sage">

        @if ($errors->any())
            <div class="mb-4 p-4 bg-rose-50 border-l-4 border-rose-600 rounded-r-xl text-xs text-rose-900 space-y-1">
                <div class="font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                    <span>Terjadi kesalahan validasi input:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.users.update', $user) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-gray-400 font-normal">(opsional)</span></label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}"
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                <select name="role" id="edit-role-select" required class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                    <option value="siswa" {{ old('role', $user->role) === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    <option value="guru" {{ old('role', $user->role) === 'guru' ? 'selected' : '' }}>Guru</option>
                </select>
                @error('role') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div id="guru-fields" class="hidden space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">NIP Guru *</label>
                    <input type="text" name="nip" id="edit-nip-input" value="{{ old('nip', $user->nip) }}"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary font-mono">
                    @error('nip') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                @php
                    $editedTaught = \App\Models\Exam::normalizeClassList((array) old('taught_classes', $user->taught_classes ?? []));
                @endphp
                <div class="p-4 bg-pesantren-sage/60 rounded-xl border border-pesantren-primary/20 space-y-3">
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider">
                        Kelas Ajar yang Diampu
                    </label>
                    <div>
                        <span class="text-[11px] font-bold text-pesantren-primary block mb-1.5">Unit MTs</span>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach(\App\Models\Exam::CLASSES_MTS as $cls)
                                <label class="inline-flex items-center gap-2 p-2 rounded-lg bg-pesantren-ivory border border-pesantren-primary/20 text-xs font-semibold text-pesantren-charcoal cursor-pointer">
                                    <input type="checkbox" name="taught_classes[]" value="{{ $cls }}" class="rounded text-pesantren-primary"
                                           {{ in_array($cls, $editedTaught, true) ? 'checked' : '' }}>
                                    <span>{{ $cls }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold text-pesantren-primary block mb-1.5">Unit MA</span>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach(\App\Models\Exam::CLASSES_MA as $cls)
                                <label class="inline-flex items-center gap-2 p-2 rounded-lg bg-pesantren-ivory border border-pesantren-primary/20 text-xs font-semibold text-pesantren-charcoal cursor-pointer">
                                    <input type="checkbox" name="taught_classes[]" value="{{ $cls }}" class="rounded text-pesantren-primary"
                                           {{ in_array($cls, $editedTaught, true) ? 'checked' : '' }}>
                                    <span>{{ $cls }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @error('taught_classes.*') <p class="text-xs text-rose-700 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div id="siswa-fields" class="hidden space-y-3">
                @if($user->participant_number)
                <div class="p-3 bg-pesantren-sage/60 rounded-lg border border-pesantren-primary/20 flex items-center justify-between">
                    <span class="text-xs font-bold text-pesantren-charcoal">Nomor Peserta Ujian</span>
                    <span class="font-mono text-sm font-extrabold text-pesantren-primary">{{ $user->participant_number }}</span>
                </div>
                @endif
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">NIS Siswa *</label>
                    <input type="text" name="nis" id="edit-nis-input" value="{{ old('nis', $user->nis) }}"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary font-mono">
                    @error('nis') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenjang *</label>
                    <select name="jenjang" id="edit-jenjang-select" class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                        <option value="">Pilih Jenjang...</option>
                        <option value="MTs" {{ old('jenjang', $user->jenjang) === 'MTs' ? 'selected' : '' }}>MTs (Madrasah Tsanawiyah)</option>
                        <option value="MA" {{ old('jenjang', $user->jenjang) === 'MA' ? 'selected' : '' }}>MA (Madrasah Aliyah)</option>
                    </select>
                    @error('jenjang') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kelas *</label>
                    <select name="kelas" id="kelas-select" class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                        <option value="">Pilih Jenjang dahulu...</option>
                    </select>
                    @error('kelas') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $user->tempat_lahir) }}"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir"
                           value="{{ old('tanggal_lahir', $user->tanggal_lahir ? \Carbon\Carbon::parse($user->tanggal_lahir)->format('Y-m-d') : '') }}"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                        <option value="">-- Pilih --</option>
                        <option value="Laki-laki" {{ old('jenis_kelamin', $user->jenis_kelamin) === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin', $user->jenis_kelamin) === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>
            </div>

            <div class="p-4 bg-pesantren-sage/60 rounded-xl border border-pesantren-primary/20 space-y-2">
                <label class="block text-sm font-semibold text-pesantren-charcoal">Ubah Password (Opsional)</label>
                <p class="text-xs text-pesantren-charcoal/80">
                    <em>Biarkan kosong jika tidak ingin mengubah password. Jika mengisi, pastikan mengisi kedua kolom (minimal 6 karakter).</em>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <input type="password" name="password" placeholder="Password baru"
                           class="rounded-lg border border-pesantren-primary/30 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white text-pesantren-charcoal">
                    <input type="password" name="password_confirmation" placeholder="Konfirmasi password baru"
                           class="rounded-lg border border-pesantren-primary/30 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white text-pesantren-charcoal">
                </div>
                @error('password') <p class="text-xs text-rose-700 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="bg-pesantren-primary text-white font-bold rounded-lg px-5 py-2.5 hover:bg-pesantren-primary/90 transition">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.users.index') }}" class="bg-pesantren-sage text-pesantren-charcoal font-semibold rounded-lg px-5 py-2.5 hover:bg-pesantren-sage/80 transition">
                    Kembali
                </a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const editRoleSelect = document.getElementById('edit-role-select');
const guruFields = document.getElementById('guru-fields');
const siswaFields = document.getElementById('siswa-fields');
const editNipInput = document.getElementById('edit-nip-input');
const editNisInput = document.getElementById('edit-nis-input');
const editJenjangSelect = document.getElementById('edit-jenjang-select');
const editKelasSelect = document.getElementById('kelas-select');

const kelasOptions = {
    'MTs': @json(\App\Models\Exam::CLASSES_MTS),
    'MA': @json(\App\Models\Exam::CLASSES_MA)
};
const initialKelas = @json(\App\Models\Exam::normalizeClassName(old('kelas', $user->kelas ?? '')) ?? '');

function syncKelasOptions(jenjangValue, selectedKelas) {
    if (!editKelasSelect) return;
    const list = kelasOptions[jenjangValue] || [];
    editKelasSelect.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = list.length ? '-- Pilih Kelas --' : 'Pilih Jenjang dahulu...';
    editKelasSelect.appendChild(placeholder);

    list.forEach(function(k) {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k;
        if (selectedKelas && String(selectedKelas) === k) {
            opt.selected = true;
        }
        editKelasSelect.appendChild(opt);
    });
}

function handleEditRoleChange() {
    const role = editRoleSelect.value;
    guruFields.classList.add('hidden');
    siswaFields.classList.add('hidden');

    if (editNipInput) editNipInput.required = false;
    if (editNisInput) editNisInput.required = false;
    if (editJenjangSelect) editJenjangSelect.required = false;
    if (editKelasSelect) editKelasSelect.required = false;

    if (role === 'guru') {
        guruFields.classList.remove('hidden');
        if (editNipInput) editNipInput.required = true;
    } else if (role === 'siswa') {
        siswaFields.classList.remove('hidden');
        if (editNisInput) editNisInput.required = true;
        if (editJenjangSelect) editJenjangSelect.required = true;
        if (editKelasSelect) editKelasSelect.required = true;
    }
}

editRoleSelect.addEventListener('change', handleEditRoleChange);
editJenjangSelect.addEventListener('change', function() {
    syncKelasOptions(this.value, '');
});

(function init() {
    handleEditRoleChange();
    syncKelasOptions(editJenjangSelect.value, initialKelas);
})();
</script>
@endpush
@endsection
