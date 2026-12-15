@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna — MIC')

@section('content')
<div class="max-w-2xl mx-auto py-6">
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-slate-200/80">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-2xl font-bold text-pesantren-primary font-serif">Tambah Akun Pengguna Baru</h2>
                <p class="text-xs text-slate-500 mt-0.5">Buat akun Guru (NIP) atau Siswa (NIS &amp; Kelas 7–12) lengkap dengan password akses.</p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-slate-500 hover:text-pesantren-primary">
                &larr; Kembali
            </a>
        </div>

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

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role *</label>
                <select name="role" id="role-select" required class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                    <option value="">Pilih Role...</option>
                    <option value="siswa" {{ old('role') === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    <option value="guru" {{ old('role') === 'guru' ? 'selected' : '' }}>Guru</option>
                </select>
                @error('role') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div id="nis-container" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">NIS Siswa *</label>
                <input type="text" name="nis" id="nis-input" value="{{ old('nis') }}"
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary font-mono" placeholder="Nomor Induk Siswa">
                @error('nis') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div id="nip-container" class="hidden space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">NIP Guru *</label>
                    <input type="text" name="nip" id="nip-input" value="{{ old('nip') }}"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary font-mono" placeholder="Nomor Induk Pegawai">
                    @error('nip') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                @php
                    $oldTaught = \App\Models\Exam::normalizeClassList((array) old('taught_classes', []));
                @endphp
                <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-3">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Kelas Ajar yang Diampu (Opsional)
                    </label>
                    <div>
                        <span class="text-[11px] font-bold text-emerald-800 block mb-1.5">Unit MTs</span>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach(\App\Models\Exam::CLASSES_MTS as $cls)
                                <label class="inline-flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="taught_classes[]" value="{{ $cls }}" class="guru-taught-cb rounded text-pesantren-primary"
                                           {{ in_array($cls, $oldTaught, true) ? 'checked' : '' }}>
                                    <span>{{ $cls }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <span class="text-[11px] font-bold text-amber-800 block mb-1.5">Unit MA</span>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach(\App\Models\Exam::CLASSES_MA as $cls)
                                <label class="inline-flex items-center gap-2 p-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold cursor-pointer">
                                    <input type="checkbox" name="taught_classes[]" value="{{ $cls }}" class="guru-taught-cb rounded text-amber-600"
                                           {{ in_array($cls, $oldTaught, true) ? 'checked' : '' }}>
                                    <span>{{ $cls }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @error('taught_classes.*') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div id="siswa-extra-fields" class="hidden space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenjang *</label>
                    <select name="jenjang" id="jenjang-select" class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                        <option value="">Pilih Jenjang...</option>
                        <option value="MTs" {{ old('jenjang') === 'MTs' ? 'selected' : '' }}>MTs (Madrasah Tsanawiyah)</option>
                        <option value="MA" {{ old('jenjang') === 'MA' ? 'selected' : '' }}>MA (Madrasah Aliyah)</option>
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
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" placeholder="Contoh: Samarinda"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary bg-white">
                        <option value="">-- Pilih --</option>
                        <option value="Laki-laki" {{ old('jenis_kelamin') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-gray-400 font-normal">(opsional, otomatis dibuat jika kosong)</span></label>
                <input type="email" name="email" value="{{ old('email') }}"
                       class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                @error('email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password * <span class="text-xs text-gray-400 font-normal">(min. 6 karakter)</span></label>
                    <input type="password" name="password" required minlength="6"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                    @error('password') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password *</label>
                    <input type="password" name="password_confirmation" required minlength="6"
                           class="rounded-lg border border-gray-300 px-3 py-2 w-full focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="bg-pesantren-primary text-white font-bold rounded-lg px-5 py-2.5 hover:bg-pesantren-primary/90 transition">
                    Simpan Akun
                </button>
                <a href="{{ route('admin.users.index') }}" class="bg-gray-200 text-gray-700 font-semibold rounded-lg px-5 py-2.5 hover:bg-gray-300 transition">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const roleSelect = document.getElementById('role-select');
const nisContainer = document.getElementById('nis-container');
const nipContainer = document.getElementById('nip-container');
const siswaExtraFields = document.getElementById('siswa-extra-fields');
const nisInput = document.getElementById('nis-input');
const nipInput = document.getElementById('nip-input');
const jenjangSelect = document.getElementById('jenjang-select');
const kelasSelect = document.getElementById('kelas-select');

const kelasOptions = {
    'MTs': @json(\App\Models\Exam::CLASSES_MTS),
    'MA': @json(\App\Models\Exam::CLASSES_MA)
};

function syncKelasOptions(jenjangValue, selectedKelas) {
    if (!kelasSelect) return;
    const list = kelasOptions[jenjangValue] || [];
    kelasSelect.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = list.length ? '-- Pilih Kelas --' : 'Pilih Jenjang dahulu...';
    kelasSelect.appendChild(placeholder);

    list.forEach(function(k) {
        const opt = document.createElement('option');
        opt.value = k;
        opt.textContent = k;
        if (selectedKelas && String(selectedKelas) === k) {
            opt.selected = true;
        }
        kelasSelect.appendChild(opt);
    });
}

function handleRoleChange() {
    const role = roleSelect.value;
    nipContainer.classList.add('hidden');
    nisContainer.classList.add('hidden');
    siswaExtraFields.classList.add('hidden');

    if (nisInput) nisInput.required = false;
    if (nipInput) nipInput.required = false;
    if (jenjangSelect) jenjangSelect.required = false;
    if (kelasSelect) kelasSelect.required = false;

    if (role === 'siswa') {
        nisContainer.classList.remove('hidden');
        siswaExtraFields.classList.remove('hidden');
        if (nisInput) nisInput.required = true;
        if (jenjangSelect) jenjangSelect.required = true;
        if (kelasSelect) kelasSelect.required = true;
    } else if (role === 'guru') {
        nipContainer.classList.remove('hidden');
        if (nipInput) nipInput.required = true;
    }
}

roleSelect.addEventListener('change', handleRoleChange);
jenjangSelect.addEventListener('change', function() {
    syncKelasOptions(this.value, '');
});

const initialJenjang = @json(old('jenjang', ''));
const initialKelas = @json(\App\Models\Exam::normalizeClassName(old('kelas', '')) ?? '');

if (roleSelect.value) {
    handleRoleChange();
}
if (initialJenjang) {
    jenjangSelect.value = initialJenjang;
    syncKelasOptions(initialJenjang, initialKelas);
}
</script>
@endpush
@endsection
