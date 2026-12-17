@extends('layouts.app')

@section('title', 'Profil Pengguna')

@php
    $dashboardRoute = match ($user->role) {
        'admin' => route('admin.users.index'),
        'guru'  => route('dashboard.guru'),
        default => match ($user->jenjang) {
            'MTs'   => route('dashboard.mts'),
            'MA'    => route('dashboard.ma'),
            default => route('dashboard.siswa'),
        },
    };
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Tombol Navigasi Kembali ke Dashboard -->
    <div class="flex items-center">
        <a href="{{ $dashboardRoute }}" class="inline-flex items-center gap-2.5 bg-white/95 hover:bg-pesantren-sage text-pesantren-primary border border-slate-200/80 hover:border-pesantren-primary/40 px-5 py-2.5 rounded-2xl text-xs font-black transition shadow-sm group">
            <i class="fa-solid fa-arrow-left text-xs group-hover:-translate-x-1 transition duration-200"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

    <!-- Header Banner Profil -->
    <div class="bg-pesantren-primary rounded-3xl p-6 md:p-8 text-white shadow-xl flex flex-col sm:flex-row items-center justify-between gap-6 border-b-4 border-pesantren-gold relative overflow-hidden">
        <div class="space-y-1.5 text-center sm:text-left z-10">
            <div class="flex flex-wrap items-center gap-2 justify-center sm:justify-start">
                <span class="px-3 py-1 bg-pesantren-gold/20 border border-pesantren-gold/40 rounded-xl text-[10px] font-extrabold uppercase tracking-wider text-pesantren-gold inline-block">
                    {{ strtoupper($user->role) }} {{ $user->role === 'siswa' && $user->kelas ? '— ' . $user->kelas : '' }}
                </span>
                @if($user->jenis_kelamin)
                    <span class="px-2.5 py-1 bg-white/10 border border-white/20 rounded-xl text-[10px] font-bold text-pesantren-sage inline-flex items-center gap-1">
                        <i class="fa-solid {{ $user->jenis_kelamin === 'Laki-laki' ? 'fa-mars text-sky-400' : 'fa-venus text-pink-400' }}"></i>
                        <span>{{ $user->jenis_kelamin }}</span>
                    </span>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-extrabold font-serif">{{ $user->name }}</h1>
            
            <p class="text-xs text-pesantren-sage max-w-md">
                @if($user->role === 'siswa')
                    Nomor Induk Siswa: {{ $user->nis ?? '-' }}
                @elseif($user->role === 'guru')
                    NIP: {{ $user->nip ?? $user->username ?? '-' }}
                @else
                    Username Admin: {{ $user->username ?? '-' }}
                @endif
            </p>
        </div>

        <!-- Foto Banner Preview -->
        <div class="z-10">
            @php
                $profileAvatar = $user->avatar ?: $user->profile_photo;
            @endphp
            @if($profileAvatar)
                <img id="banner-avatar-img" 
                     src="{{ asset('storage/' . $profileAvatar) }}" 
                     alt="Foto Profil" 
                     class="w-20 h-20 rounded-3xl object-cover shadow-lg border-2 border-pesantren-gold"
                     onerror="this.style.display='none'; document.getElementById('banner-avatar-init').classList.remove('hidden');">
                <div id="banner-avatar-init" class="hidden w-20 h-20 rounded-3xl bg-pesantren-gold text-pesantren-primary font-black text-3xl flex items-center justify-center shadow-lg">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            @else
                <img id="banner-avatar-img" src="" alt="Foto Profil" class="hidden w-20 h-20 rounded-3xl object-cover shadow-lg border-2 border-pesantren-gold">
                <div id="banner-avatar-init" class="w-20 h-20 rounded-3xl bg-pesantren-gold text-pesantren-primary font-black text-3xl flex items-center justify-center shadow-lg">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            @endif
        </div>
    </div>

    <!-- Ringkasan Informasi Profil (Display Card) -->
    <div class="bg-white/95 rounded-2xl p-5 border border-slate-200/80 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs">
            <!-- Tempat, Tanggal Lahir (Digabung 1 Baris) -->
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60 flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-800 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-cake-candles"></i>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Tempat, Tanggal Lahir</span>
                    <strong class="text-slate-800 font-extrabold text-xs block mt-0.5">
                        @if(!empty($user->tempat_lahir) && !empty($user->tanggal_lahir))
                            {{ $user->tempat_lahir }}, {{ \Carbon\Carbon::parse($user->tanggal_lahir)->locale('id')->translatedFormat('d F Y') }}
                        @elseif(!empty($user->tanggal_lahir))
                            {{ \Carbon\Carbon::parse($user->tanggal_lahir)->locale('id')->translatedFormat('d F Y') }}
                        @elseif(!empty($user->tempat_lahir))
                            {{ $user->tempat_lahir }}
                        @else
                            <span class="text-slate-400 font-medium italic">Belum diisi</span>
                        @endif
                    </strong>
                </div>
            </div>

            <!-- Jenis Kelamin -->
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60 flex items-start gap-3">
                <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-800 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-venus-mars"></i>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Jenis Kelamin</span>
                    <div class="text-slate-800 font-extrabold text-xs block mt-0.5">
                        @if($user->jenis_kelamin)
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-xs {{ $user->jenis_kelamin === 'Laki-laki' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-pink-50 text-pink-700 border border-pink-200' }}">
                                <i class="fa-solid {{ $user->jenis_kelamin === 'Laki-laki' ? 'fa-mars' : 'fa-venus' }}"></i>
                                <span>{{ $user->jenis_kelamin }}</span>
                            </span>
                        @else
                            <span class="text-slate-400 font-medium italic">Belum dipilih</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Nomor Induk (NIS/NIP) & Kelas/Status -->
            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/60 flex items-start gap-3 sm:col-span-2 md:col-span-1">
                <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <div>
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">
                        {{ $user->role === 'siswa' ? 'NIS / Kelas' : ($user->role === 'guru' ? 'NIP / Status' : 'Username / Status') }}
                    </span>
                    <strong class="text-slate-800 font-extrabold text-xs block mt-0.5">
                        @if($user->role === 'siswa')
                            {{ ($user->nis ?? '-') . ($user->kelas ? ' (' . $user->kelas . ')' : '') }}
                        @elseif($user->role === 'guru')
                            {{ $user->nip ?? $user->username ?? '-' }}
                        @else
                            {{ $user->username ?? '-' }} (Administrator)
                        @endif
                    </strong>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Data Diri Form -->
        <div class="bg-white/95 rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5">
            <h2 class="text-base font-bold text-pesantren-charcoal flex items-center gap-2 border-b border-slate-100 pb-3 font-serif">
                <i class="fa-solid fa-user-pen text-pesantren-primary"></i> 
                <span>Informasi Data Diri</span>
            </h2>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Upload & Preview Foto Profil -->
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80">
                    <label class="block text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-2">
                        Foto Profil
                    </label>

                    <div class="flex items-center gap-4">
                        <div class="relative group">
                            @if($profileAvatar)
                                <img id="preview-avatar" 
                                     src="{{ asset('storage/' . $profileAvatar) }}" 
                                     alt="Foto Profil" 
                                     class="w-16 h-16 rounded-2xl object-cover border-2 border-pesantren-primary shadow-sm"
                                     onerror="this.style.display='none'; document.getElementById('preview-placeholder').classList.remove('hidden');">
                                <div id="preview-placeholder" class="hidden w-16 h-16 rounded-2xl bg-pesantren-sage text-pesantren-primary font-black text-xl flex items-center justify-center border-2 border-slate-200 shadow-sm">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @else
                                <div id="preview-placeholder" class="w-16 h-16 rounded-2xl bg-pesantren-sage text-pesantren-primary font-black text-xl flex items-center justify-center border-2 border-slate-200 shadow-sm">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <img id="preview-avatar" src="" alt="Preview" class="hidden w-16 h-16 rounded-2xl object-cover border-2 border-pesantren-primary shadow-sm">
                            @endif
                        </div>

                        <div class="flex-1 space-y-1.5">
                            <label for="avatar" class="inline-flex items-center gap-2 bg-pesantren-primary hover:bg-[#123c2d] text-white text-xs font-bold px-3.5 py-2 rounded-xl cursor-pointer transition shadow-sm">
                                <i class="fa-solid fa-cloud-arrow-up text-xs"></i>
                                <span>Pilih Foto Baru</span>
                            </label>
                            <input type="file" name="avatar" id="avatar" class="hidden" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="previewImage(this)">
                            
                            <p class="text-[11px] text-slate-400">Format JPG, PNG, atau WEBP. Maks 5MB.</p>

                            @if($profileAvatar)
                                <div class="pt-1">
                                    <label class="inline-flex items-center gap-1.5 text-xs text-rose-600 font-bold cursor-pointer">
                                        <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                        <span>Hapus foto profil saat ini</span>
                                    </label>
                                </div>
                            @endif
                        </div>
                    </div>
                    @error('avatar') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    @error('profile_photo') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm" required>
                    @error('name') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <!-- Tempat & Tanggal Lahir (Grid 2 Kolom) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $user->tempat_lahir) }}" 
                               placeholder="Contoh: Samarinda"
                               class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm">
                        @error('tempat_lahir') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" 
                               value="{{ old('tanggal_lahir', $user->tanggal_lahir ? (\Carbon\Carbon::parse($user->tanggal_lahir)->format('Y-m-d')) : '') }}" 
                               class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm bg-white">
                        @error('tanggal_lahir') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Jenis Kelamin -->
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm bg-white">
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="Laki-laki" {{ old('jenis_kelamin', $user->jenis_kelamin) === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin', $user->jenis_kelamin) === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                    @error('jenis_kelamin') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                @if($user->role === 'siswa')
                    <!-- NIS Siswa (Readonly) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">NIS (Nomor Induk Siswa)</label>
                        <input type="text" value="{{ $user->nis }}" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-500 cursor-not-allowed font-mono" readonly>
                    </div>

                    <!-- Jenjang Pendidikan Siswa -->
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                        <select name="jenjang" id="profile_jenjang" onchange="onProfileJenjangChange()" 
                                class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm bg-white" required>
                            <option value="MTs" {{ old('jenjang', $user->jenjang) === 'MTs' ? 'selected' : '' }}>Madrasah Tsanawiyah (MTs)</option>
                            <option value="MA" {{ old('jenjang', $user->jenjang) === 'MA' ? 'selected' : '' }}>Madrasah Aliyah (MA)</option>
                        </select>
                        @error('jenjang') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <!-- Kelas Siswa (Dropdown Dinamis) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Kelas <span class="text-rose-500">*</span></label>
                        <select name="kelas" id="profile_kelas"
                                class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm bg-white" required>
                            <option value="">-- Pilih Kelas --</option>
                        </select>
                        <span class="text-[11px] text-slate-400 mt-0.5 block">Pilih kelas tempat Anda belajar sesuai jenjang yang dipilih.</span>
                        @error('kelas') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>
                @elseif($user->role === 'guru')
                    <!-- NIP Guru (Nomor Induk Pegawai) -->
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">NIP (Nomor Induk Pegawai)</label>
                        <input type="text" name="nip" value="{{ old('nip', $user->nip ?? $user->username) }}" 
                               placeholder="Masukkan Nomor Induk Pegawai Guru"
                               class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm font-mono">
                        <span class="text-[11px] text-slate-400 mt-0.5 block">NIP ini digunakan untuk masuk/login ke dalam sistem.</span>
                        @error('nip') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                    </div>

                    <!-- Kelas Ajar Guru (Multi-select Checkboxes) -->
                    <div class="space-y-2 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                        <label class="block text-xs font-bold text-slate-700">
                            <i class="fa-solid fa-chalkboard-user mr-1 text-pesantren-primary"></i> Kelas yang Diampu (Kelas Ajar)
                        </label>
                        <p class="text-[11px] text-slate-500">Centang kelas-kelas yang Anda ajar untuk mempermudah penentuan Target Kelas Ujian.</p>

                        @php
                            $taught = \App\Models\Exam::normalizeClassList(
                                (array) old('taught_classes', $user->taught_classes ?? [])
                            );
                            $mtsList = \App\Models\Exam::CLASSES_MTS;
                            $maList  = \App\Models\Exam::CLASSES_MA;
                        @endphp

                        <!-- MTs Section -->
                        <div class="pt-2">
                            <span class="text-[11px] font-extrabold text-emerald-800 uppercase tracking-wide block mb-1.5">
                                Unit MTs (Madrasah Tsanawiyah)
                            </span>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach($mtsList as $c)
                                    <label class="inline-flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold cursor-pointer hover:border-emerald-500 transition">
                                        <input type="checkbox" name="taught_classes[]" value="{{ $c }}" 
                                               class="rounded border-slate-300 text-pesantren-primary focus:ring-pesantren-primary"
                                               {{ in_array($c, $taught) ? 'checked' : '' }}>
                                        <span>{{ $c }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- MA Section -->
                        <div class="pt-3">
                            <span class="text-[11px] font-extrabold text-amber-800 uppercase tracking-wide block mb-1.5">
                                Unit MA (Madrasah Aliyah)
                            </span>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach($maList as $c)
                                    <label class="inline-flex items-center gap-2 p-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold cursor-pointer hover:border-amber-500 transition">
                                        <input type="checkbox" name="taught_classes[]" value="{{ $c }}" 
                                               class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                                               {{ in_array($c, $taught) ? 'checked' : '' }}>
                                        <span>{{ $c }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Role Akun</label>
                    <input type="text" value="{{ strtoupper($user->role) }}" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-500 cursor-not-allowed" readonly>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary shadow-sm" required>
                    @error('email') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-pesantren-primary hover:bg-[#123c2d] text-white px-5 py-3 rounded-xl text-xs font-bold transition shadow-md flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Perubahan Profil</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Ganti Password -->
        <div class="bg-white/95 rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-pesantren-charcoal flex items-center gap-2">
                <i class="fa-solid fa-lock text-pesantren-primary"></i> Ganti Password
            </h2>

            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary" required>
                    @error('current_password') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Password Baru</label>
                    <input type="password" name="password" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary" required>
                    @error('password') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="w-full text-sm px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:border-pesantren-primary" required>
                </div>

                <button type="submit" class="w-full bg-pesantren-primary hover:bg-[#123c2d] text-white px-5 py-3 rounded-xl text-xs font-bold transition shadow-md flex items-center justify-center gap-2">
                    <i class="fa-solid fa-key"></i>
                    <span>Perbarui Password</span>
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            
            // Validasi format file foto di sisi client
            const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            if (!allowedTypes.includes(file.type.toLowerCase())) {
                input.value = '';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Format File Tidak Didukung!',
                        html: '<div style="font-size: 13px; color: #475569; line-height: 1.5;">Format file <strong>' + (file.name.split('.').pop() || 'tidak dikenal') + '</strong> tidak didukung.<br>Harap unggah file foto berformat <strong>JPG, JPEG, PNG, atau WEBP</strong>.</div>',
                        icon: 'error',
                        iconColor: '#e11d48',
                        confirmButtonColor: '#174D3A',
                        confirmButtonText: '<i class="fa-solid fa-check mr-1"></i> Saya Mengerti',
                        customClass: {
                            popup: 'pesantren-swal',
                            confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-xs shadow-md'
                        }
                    });
                } else {
                    window.micDialog.alert({
                        type: 'error',
                        title: 'Format File Tidak Didukung',
                        message: 'Harap unggah foto dengan format JPG, JPEG, PNG, atau WEBP.'
                    });
                }
                return;
            }

            // Validasi ukuran maksimal 5MB (5 * 1024 * 1024 bytes) di sisi client
            if (file.size > 5 * 1024 * 1024) {
                const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                input.value = '';

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Ukuran Foto Terlalu Besar!',
                        html: '<div style="font-size: 13px; color: #475569; line-height: 1.5;">Ukuran file foto Anda adalah <strong>' + fileSizeMB + ' MB</strong>.<br>Batas maksimal yang diizinkan sistem adalah <strong>5MB</strong>.</div>',
                        icon: 'warning',
                        iconColor: '#f59e0b',
                        confirmButtonColor: '#174D3A',
                        confirmButtonText: '<i class="fa-solid fa-check mr-1"></i> Saya Mengerti',
                        customClass: {
                            popup: 'pesantren-swal',
                            confirmButton: 'px-5 py-2.5 rounded-xl font-bold text-xs shadow-md'
                        }
                    });
                } else {
                    window.micDialog.alert({
                        type: 'warning',
                        title: 'Ukuran Foto Terlalu Besar',
                        message: 'Ukuran file foto terlalu besar! Maksimal adalah 5MB.'
                    });
                }
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                const previewAvatar = document.getElementById('preview-avatar');
                const previewPlaceholder = document.getElementById('preview-placeholder');
                const bannerAvatarImg = document.getElementById('banner-avatar-img');
                const bannerAvatarInit = document.getElementById('banner-avatar-init');

                if (previewAvatar) {
                    previewAvatar.src = e.target.result;
                    previewAvatar.style.display = 'block';
                    previewAvatar.classList.remove('hidden');
                }
                if (previewPlaceholder) {
                    previewPlaceholder.classList.add('hidden');
                }
                if (bannerAvatarImg) {
                    bannerAvatarImg.src = e.target.result;
                    bannerAvatarImg.style.display = 'block';
                    bannerAvatarImg.classList.remove('hidden');
                }
                if (bannerAvatarInit) {
                    bannerAvatarInit.classList.add('hidden');
                }
            };
            reader.readAsDataURL(file);
        }
    }

    const classesByJenjang = {
        'MTs': @json(\App\Models\Exam::CLASSES_MTS),
        'MA': @json(\App\Models\Exam::CLASSES_MA)
    };
    const currentSavedClass = @json(\App\Models\Exam::normalizeClassName(old('kelas', $user->kelas ?? '')) ?? '');

    function onProfileJenjangChange() {
        const jenjangSelect = document.getElementById('profile_jenjang');
        const kelasSelect = document.getElementById('profile_kelas');
        if (!jenjangSelect || !kelasSelect) return;

        const selectedJenjang = jenjangSelect.value;
        const options = classesByJenjang[selectedJenjang] || [];

        kelasSelect.innerHTML = '<option value="">-- Pilih Kelas --</option>';
        options.forEach(cls => {
            const opt = document.createElement('option');
            opt.value = cls;
            opt.textContent = cls;
            if (cls === currentSavedClass) {
                opt.selected = true;
            }
            kelasSelect.appendChild(opt);
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        onProfileJenjangChange();
    });
</script>
@endpush
@endsection