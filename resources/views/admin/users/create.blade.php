@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna — MIC')

@section('content')
@php
    $importPreview = $importPreview ?? null;
    $importCompleted = session('import_completed');
    $initialTab = ($importPreview || session('import_error') || session('import_preview_ready') || $importCompleted || $errors->has('file'))
        ? 'import'
        : 'manual';
@endphp

<style>
    .mic-tab-btn {
        position: relative;
        transition: all .2s ease;
    }
    .mic-tab-btn.is-active {
        background: #174D3A;
        color: #ffffff;
        box-shadow: 0 10px 22px -12px rgba(23, 77, 58, .75);
    }
    .mic-tab-btn:not(.is-active) {
        color: #27352F;
        background: rgba(247, 245, 237, .7);
    }
    .mic-tab-btn:not(.is-active):hover {
        background: #ffffff;
    }
    .mic-dropzone.is-dragover {
        border-color: #174D3A;
        background: #DCE8DF;
    }
</style>

<div class="max-w-5xl mx-auto space-y-6 py-2">
    @include('admin._hero', [
        'badgeText' => 'Manajemen Akun',
        'icon' => 'fa-solid fa-user-plus',
        'title' => 'Tambah Akun Pengguna Baru',
        'subtitle' => 'Buat akun Guru (NIP) atau Siswa (NIS & Kelas 7–12) secara manual, atau impor data siswa massal dari Excel, Word, atau PDF.',
    ])

    <div class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage overflow-hidden">
        <!-- Tab Switcher -->
        <div class="p-3 sm:p-4 bg-pesantren-sage/40 border-b border-pesantren-sage">
            <div class="inline-flex w-full sm:w-auto p-1.5 rounded-2xl bg-white/70 border border-pesantren-sage gap-1.5" role="tablist" aria-label="Metode penambahan akun">
                <button type="button" role="tab" id="tab-btn-manual" data-tab-target="manual-panel"
                        aria-selected="{{ $initialTab === 'manual' ? 'true' : 'false' }}"
                        class="mic-tab-btn {{ $initialTab === 'manual' ? 'is-active' : '' }} flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Tambah Manual</span>
                </button>
                <button type="button" role="tab" id="tab-btn-import" data-tab-target="import-panel"
                        aria-selected="{{ $initialTab === 'import' ? 'true' : 'false' }}"
                        class="mic-tab-btn {{ $initialTab === 'import' ? 'is-active' : '' }} flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap">
                    <i class="fa-solid fa-file-arrow-up"></i>
                    <span>Impor Massal Siswa</span>
                    @if($importPreview)
                        <span class="inline-flex items-center justify-center min-w-[1.35rem] h-5 px-1.5 rounded-full bg-pesantren-gold text-pesantren-charcoal text-[10px] font-black">{{ count($importPreview['rows'] ?? []) }}</span>
                    @endif
                </button>
            </div>
        </div>

        <!-- Panel: Tambah Manual -->
        <div id="manual-panel" role="tabpanel" aria-labelledby="tab-btn-manual" class="{{ $initialTab === 'manual' ? '' : 'hidden' }} p-5 sm:p-6">
            <div class="max-w-3xl mx-auto">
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
                        <div class="p-4 bg-pesantren-sage/60 rounded-xl border border-pesantren-primary/20 space-y-3">
                            <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider">
                                Kelas Ajar yang Diampu (Opsional)
                            </label>
                            <div>
                                <span class="text-[11px] font-bold text-pesantren-primary block mb-1.5">Unit MTs</span>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach(\App\Models\Exam::CLASSES_MTS as $cls)
                                        <label class="inline-flex items-center gap-2 p-2 rounded-lg bg-pesantren-ivory border border-pesantren-primary/20 text-xs font-semibold text-pesantren-charcoal cursor-pointer">
                                            <input type="checkbox" name="taught_classes[]" value="{{ $cls }}" class="guru-taught-cb rounded text-pesantren-primary"
                                                   {{ in_array($cls, $oldTaught, true) ? 'checked' : '' }}>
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
                                            <input type="checkbox" name="taught_classes[]" value="{{ $cls }}" class="guru-taught-cb rounded text-pesantren-primary"
                                                   {{ in_array($cls, $oldTaught, true) ? 'checked' : '' }}>
                                            <span>{{ $cls }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            @error('taught_classes.*') <p class="text-xs text-rose-700 mt-1">{{ $message }}</p> @enderror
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
                        <a href="{{ route('admin.users.index') }}" class="bg-pesantren-sage text-pesantren-charcoal font-semibold rounded-lg px-5 py-2.5 hover:bg-pesantren-sage/80 transition">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Panel: Impor Massal Siswa -->
        <div id="import-panel" role="tabpanel" aria-labelledby="tab-btn-import" class="{{ $initialTab === 'import' ? '' : 'hidden' }} p-5 sm:p-6 space-y-6">

            {{-- Notifikasi hasil / error impor --}}
            @if(session('import_error'))
                <div class="p-4 bg-rose-50 border-l-4 border-rose-600 rounded-r-2xl text-xs text-rose-900 flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 text-base mt-0.5"></i>
                    <div>
                        <p class="font-bold">Impor belum berhasil diproses</p>
                        <p class="mt-0.5 leading-relaxed">{{ session('import_error') }}</p>
                    </div>
                </div>
            @endif

            @if(session('import_info'))
                <div class="p-4 bg-pesantren-sage/70 border-l-4 border-pesantren-primary rounded-r-2xl text-xs text-pesantren-charcoal flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-info text-pesantren-primary text-base mt-0.5"></i>
                    <p class="font-semibold leading-relaxed">{{ session('import_info') }}</p>
                </div>
            @endif

            @if($importCompleted)
                <div class="rounded-2xl border border-pesantren-primary/20 bg-white overflow-hidden shadow-sm">
                    <div class="p-4 sm:p-5 bg-pesantren-sage/60 border-b border-pesantren-primary/15 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shadow-sm shrink-0">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <div>
                                <p class="text-sm font-black text-pesantren-charcoal">{{ $importCompleted['imported'] }} siswa valid berhasil ditambahkan</p>
                                <p class="text-[11px] sm:text-xs text-pesantren-charcoal/70 mt-0.5">Seluruh akun siswa menggunakan NIS sebagai identitas utama dan siap digunakan.</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.users.siswas') }}" class="inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs font-bold px-4 py-2.5 rounded-xl hover:bg-pesantren-primary/90 transition shrink-0">
                            <i class="fa-solid fa-list-ol"></i>
                            <span>Ke Data Siswa</span>
                        </a>
                    </div>
                    @if(!empty($importCompleted['skipped']))
                        <div class="p-4 sm:p-5">
                            <p class="text-xs font-bold text-rose-700 mb-2 flex items-center gap-1.5">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>{{ count($importCompleted['skipped']) }} baris dilewati karena tidak valid:</span>
                            </p>
                            <ul class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                                @foreach($importCompleted['skipped'] as $skippedRow)
                                    <li class="text-[11px] text-rose-900 bg-rose-50 border border-rose-100 rounded-lg px-3 py-2">
                                        <span class="font-bold">Baris {{ $skippedRow['row'] ?? '-' }}{{ !empty($skippedRow['name']) ? ' — ' . $skippedRow['name'] : '' }}:</span>
                                        {{ implode(' ', $skippedRow['errors'] ?? []) }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Langkah 1: Template --}}
            <section class="space-y-3">
                <div class="flex items-start gap-3">
                    <span class="w-7 h-7 rounded-lg bg-pesantren-primary text-white text-xs font-black flex items-center justify-center shrink-0">1</span>
                    <div>
                        <h3 class="text-sm font-black text-pesantren-charcoal">Unduh Template Format</h3>
                        <p class="text-[11px] sm:text-xs text-pesantren-charcoal/65 mt-0.5">Gunakan template resmi agar kolom terbaca otomatis oleh sistem. Tersedia dalam Excel, Word, dan PDF.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:pl-10">
                    <a href="{{ route('admin.users.import.students.template', ['format' => 'xlsx']) }}"
                       class="group flex items-center gap-3 p-3.5 rounded-2xl bg-white border border-pesantren-sage hover:border-pesantren-primary hover:shadow-md transition">
                        <span class="w-10 h-10 rounded-xl bg-pesantren-primary/10 text-pesantren-primary flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-file-excel"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold text-pesantren-charcoal">Template Excel</span>
                            <span class="block text-[10px] text-pesantren-charcoal/55">.xlsx — siap diedit</span>
                        </span>
                        <i class="fa-solid fa-download ml-auto text-pesantren-gold group-hover:text-pesantren-primary transition text-xs"></i>
                    </a>
                    <a href="{{ route('admin.users.import.students.template', ['format' => 'docx']) }}"
                       class="group flex items-center gap-3 p-3.5 rounded-2xl bg-white border border-pesantren-sage hover:border-pesantren-primary hover:shadow-md transition">
                        <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-file-word"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold text-pesantren-charcoal">Template Word</span>
                            <span class="block text-[10px] text-pesantren-charcoal/55">.docx — tabel rapi</span>
                        </span>
                        <i class="fa-solid fa-download ml-auto text-pesantren-gold group-hover:text-pesantren-primary transition text-xs"></i>
                    </a>
                    <a href="{{ route('admin.users.import.students.template', ['format' => 'pdf']) }}"
                       class="group flex items-center gap-3 p-3.5 rounded-2xl bg-white border border-pesantren-sage hover:border-pesantren-primary hover:shadow-md transition">
                        <span class="w-10 h-10 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center text-lg shrink-0">
                            <i class="fa-solid fa-file-pdf"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold text-pesantren-charcoal">Template PDF</span>
                            <span class="block text-[10px] text-pesantren-charcoal/55">.pdf — contoh format</span>
                        </span>
                        <i class="fa-solid fa-download ml-auto text-pesantren-gold group-hover:text-pesantren-primary transition text-xs"></i>
                    </a>
                </div>
            </section>

            {{-- Langkah 2: Upload --}}
            <section class="space-y-3">
                <div class="flex items-start gap-3">
                    <span class="w-7 h-7 rounded-lg bg-pesantren-primary text-white text-xs font-black flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h3 class="text-sm font-black text-pesantren-charcoal">Unggah File Data Siswa</h3>
                        <p class="text-[11px] sm:text-xs text-pesantren-charcoal/65 mt-0.5">Format yang didukung: <span class="font-bold">.xlsx, .docx, .pdf</span> • Ukuran maksimal 5 MB. Data belum disimpan sebelum Anda mengonfirmasi preview.</p>
                    </div>
                </div>

                <form action="{{ route('admin.users.import.students.preview') }}" method="POST" enctype="multipart/form-data" class="sm:pl-10 space-y-3" id="student-import-form">
                    @csrf
                    <label id="student-import-dropzone"
                           class="mic-dropzone block cursor-pointer rounded-2xl border-2 border-dashed border-pesantren-sage bg-white/80 hover:bg-white hover:border-pesantren-primary transition p-6 sm:p-8 text-center">
                        <span class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-pesantren-sage/70 text-pesantren-primary flex items-center justify-center text-2xl shadow-sm">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </span>
                        <span class="block text-sm font-bold text-pesantren-charcoal">Klik untuk memilih file atau tarik ke sini</span>
                        <span id="student-import-filename" class="block text-[11px] sm:text-xs text-pesantren-charcoal/55 mt-1">Belum ada file dipilih</span>
                        <input type="file" name="file" id="student-import-file" accept=".xlsx,.docx,.pdf,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/pdf" class="sr-only" required>
                    </label>
                    @error('file')
                        <p class="text-xs text-rose-700 font-semibold flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <button type="submit" id="student-import-submit" class="inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-bold px-5 py-3 rounded-xl hover:bg-pesantren-primary/90 transition shadow-sm">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <span>Preview &amp; Validasi Data</span>
                        </button>
                        <span class="text-[11px] text-pesantren-charcoal/55">Sistem akan memeriksa data kosong, format salah, dan NIS duplikat.</span>
                    </div>
                </form>
            </section>

            {{-- Panduan kolom --}}
            <section class="sm:pl-10">
                <div class="rounded-2xl bg-white/75 border border-pesantren-sage p-4">
                    <p class="text-[11px] font-black uppercase tracking-wider text-pesantren-primary mb-2.5">
                        <i class="fa-solid fa-table-columns mr-1"></i> Kolom Wajib Template
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-1.5 text-[11px] sm:text-xs text-pesantren-charcoal/75">
                        <p><span class="font-bold text-pesantren-charcoal">Nama Lengkap</span> — wajib diisi</p>
                        <p><span class="font-bold text-pesantren-charcoal">NIS</span> — wajib, unik, tanpa duplikat</p>
                        <p><span class="font-bold text-pesantren-charcoal">Jenjang</span> — MTs atau MA</p>
                        <p><span class="font-bold text-pesantren-charcoal">Kelas</span> — Kelas 7–12 sesuai jenjang</p>
                        <p><span class="font-bold text-pesantren-charcoal">Tempat Lahir</span> — opsional</p>
                        <p><span class="font-bold text-pesantren-charcoal">Tanggal Lahir</span> — opsional, format YYYY-MM-DD</p>
                        <p><span class="font-bold text-pesantren-charcoal">Jenis Kelamin</span> — Laki-laki / Perempuan</p>
                    </div>
                </div>
            </section>

            {{-- Preview & Validasi --}}
            @if($importPreview)
                @php
                    $previewRows = $importPreview['rows'] ?? [];
                    $previewSummary = $importPreview['summary'] ?? ['total' => count($previewRows), 'valid' => 0, 'invalid' => 0, 'duplicate' => 0];
                    $validCount = (int) ($previewSummary['valid'] ?? 0);
                    $invalidCount = (int) ($previewSummary['invalid'] ?? 0);
                    $totalCount = (int) ($previewSummary['total'] ?? count($previewRows));
                @endphp

                <section class="space-y-3">
                    <div class="flex items-start gap-3">
                        <span class="w-7 h-7 rounded-lg bg-pesantren-primary text-white text-xs font-black flex items-center justify-center shrink-0">3</span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-black text-pesantren-charcoal">Preview &amp; Validasi Data</h3>
                            <p class="text-[11px] sm:text-xs text-pesantren-charcoal/65 mt-0.5 break-all">
                                File: <span class="font-bold text-pesantren-charcoal">{{ $importPreview['file_name'] ?? '-' }}</span>
                                <span class="uppercase">({{ $importPreview['file_type'] ?? '' }})</span>
                            </p>
                        </div>
                    </div>

                    <div class="sm:pl-10 space-y-4">
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
                            <div class="rounded-2xl bg-white border border-pesantren-sage p-3.5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-pesantren-charcoal/50">Total Baris</p>
                                <p class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $totalCount }}</p>
                            </div>
                            <div class="rounded-2xl bg-pesantren-sage/60 border border-pesantren-primary/15 p-3.5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-pesantren-primary/70">Data Valid</p>
                                <p class="text-2xl font-black text-pesantren-primary mt-0.5">{{ $validCount }}</p>
                            </div>
                            <div class="rounded-2xl bg-rose-50 border border-rose-200/70 p-3.5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700/70">Tidak Valid</p>
                                <p class="text-2xl font-black text-rose-700 mt-0.5">{{ $invalidCount }}</p>
                            </div>
                            <div class="rounded-2xl bg-amber-50 border border-amber-200/70 p-3.5">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700/80">Temuan NIS Duplikat</p>
                                <p class="text-2xl font-black text-amber-700 mt-0.5">{{ (int) ($previewSummary['duplicate'] ?? 0) }}</p>
                            </div>
                        </div>

                        @if($invalidCount > 0)
                            <div class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-[11px] sm:text-xs text-amber-900 flex items-start gap-2.5">
                                <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
                                <p class="leading-relaxed">
                                    <span class="font-bold">{{ $invalidCount }} baris bermasalah</span> ditandai merah dan tidak akan diimpor.
                                    @if($validCount > 0)
                                        Hanya <span class="font-bold">{{ $validCount }} data valid</span> yang akan disimpan saat Anda menekan tombol konfirmasi.
                                    @else
                                        Tidak ada data valid untuk diimpor. Perbaiki file lalu unggah ulang.
                                    @endif
                                </p>
                            </div>
                        @endif

                        <div class="rounded-2xl border border-pesantren-sage bg-white overflow-hidden">
                            <div class="max-h-[32rem] overflow-auto">
                                <table class="min-w-[860px] w-full text-left border-collapse">
                                    <thead class="sticky top-0 z-10 bg-pesantren-primary text-white">
                                        <tr class="text-[10px] sm:text-[11px] uppercase tracking-wider">
                                            <th class="px-3 py-3 font-bold whitespace-nowrap">Baris</th>
                                            <th class="px-3 py-3 font-bold">Nama Lengkap</th>
                                            <th class="px-3 py-3 font-bold whitespace-nowrap">NIS</th>
                                            <th class="px-3 py-3 font-bold whitespace-nowrap">Jenjang</th>
                                            <th class="px-3 py-3 font-bold whitespace-nowrap">Kelas</th>
                                            <th class="px-3 py-3 font-bold">Tempat, Tgl Lahir</th>
                                            <th class="px-3 py-3 font-bold whitespace-nowrap">Jenis Kelamin</th>
                                            <th class="px-3 py-3 font-bold">Status &amp; Validasi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-pesantren-sage/70">
                                        @foreach($previewRows as $row)
                                            @php $rowValid = !empty($row['is_valid']); @endphp
                                            <tr class="{{ $rowValid ? 'bg-white' : 'bg-rose-50/70' }} align-top">
                                                <td class="px-3 py-2.5 text-[11px] font-bold text-pesantren-charcoal/55 whitespace-nowrap">{{ $row['row'] ?? '-' }}</td>
                                                <td class="px-3 py-2.5 text-xs font-semibold text-pesantren-charcoal">
                                                    {{ ($row['name'] ?? '') !== '' ? $row['name'] : '—' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-xs font-mono text-pesantren-charcoal whitespace-nowrap">
                                                    {{ ($row['nis'] ?? '') !== '' ? $row['nis'] : '—' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-xs text-pesantren-charcoal whitespace-nowrap">
                                                    {{ ($row['jenjang'] ?? '') !== '' ? $row['jenjang'] : '—' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-xs text-pesantren-charcoal whitespace-nowrap">
                                                    {{ ($row['kelas'] ?? '') !== '' ? $row['kelas'] : '—' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-xs text-pesantren-charcoal">
                                                    <span class="block">{{ ($row['tempat_lahir'] ?? '') !== '' ? $row['tempat_lahir'] : '—' }}</span>
                                                    <span class="block text-[10px] text-pesantren-charcoal/50 mt-0.5">{{ ($row['tanggal_lahir'] ?? '') !== '' ? $row['tanggal_lahir'] : '—' }}</span>
                                                </td>
                                                <td class="px-3 py-2.5 text-xs text-pesantren-charcoal whitespace-nowrap">
                                                    {{ ($row['jenis_kelamin'] ?? '') !== '' ? $row['jenis_kelamin'] : '—' }}
                                                </td>
                                                <td class="px-3 py-2.5 text-[11px] min-w-[220px]">
                                                    @if($rowValid)
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-pesantren-sage text-pesantren-primary font-bold">
                                                            <i class="fa-solid fa-circle-check text-[10px]"></i> Valid
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 font-bold mb-1">
                                                            <i class="fa-solid fa-circle-xmark text-[10px]"></i> Perlu Perbaikan
                                                        </span>
                                                        <ul class="space-y-0.5 text-rose-800 list-disc list-inside">
                                                            @foreach(($row['errors'] ?? []) as $rowError)
                                                                <li>{{ $rowError }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-pesantren-sage/45 border border-pesantren-primary/15 p-4 flex items-start gap-2.5 text-[11px] sm:text-xs text-pesantren-charcoal/80">
                            <i class="fa-solid fa-id-card text-pesantren-primary mt-0.5"></i>
                            <p class="leading-relaxed">
                                Setiap siswa yang diimpor akan menggunakan <span class="font-bold">NIS</span> sebagai identitas utama akun dan kartu peserta ujian.
                            </p>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                            <form action="{{ route('admin.users.import.students.cancel') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white border border-pesantren-sage text-pesantren-charcoal text-xs font-bold px-5 py-3 rounded-xl hover:bg-pesantren-sage/50 transition">
                                    <i class="fa-solid fa-xmark"></i>
                                    <span>Batalkan Preview</span>
                                </button>
                            </form>

                            <form action="{{ route('admin.users.import.students.confirm') }}" method="POST"
                                  data-mic-confirm="Simpan {{ $validCount }} data siswa valid ke database?"
                                  data-mic-confirm-title="Konfirmasi Impor Siswa"
                                  data-mic-confirm-type="confirm"
                                  data-mic-confirm-ok="Ya, Impor Data">
                                @csrf
                                <input type="hidden" name="token" value="{{ $importPreview['token'] ?? '' }}">
                                <button type="submit" @disabled($validCount === 0)
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-black px-5 py-3 rounded-xl hover:bg-pesantren-primary/90 transition shadow-md disabled:opacity-40 disabled:cursor-not-allowed">
                                    <i class="fa-solid fa-circle-check"></i>
                                    <span>Konfirmasi Impor {{ $validCount }} Siswa Valid</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </section>
            @endif
        </div>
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

// Tab Manual <-> Impor Massal
(function() {
    const tabButtons = document.querySelectorAll('[data-tab-target]');
    const panels = {
        'manual-panel': document.getElementById('manual-panel'),
        'import-panel': document.getElementById('import-panel')
    };

    function activateTab(targetId) {
        tabButtons.forEach(function(btn) {
            const isActive = btn.getAttribute('data-tab-target') === targetId;
            btn.classList.toggle('is-active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });
        Object.keys(panels).forEach(function(panelId) {
            const panel = panels[panelId];
            if (!panel) return;
            panel.classList.toggle('hidden', panelId !== targetId);
        });
    }

    tabButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            activateTab(btn.getAttribute('data-tab-target'));
        });
    });

    // File picker: tampilkan nama file + dukungan drag & drop
    const fileInput = document.getElementById('student-import-file');
    const dropzone = document.getElementById('student-import-dropzone');
    const filenameEl = document.getElementById('student-import-filename');
    const importForm = document.getElementById('student-import-form');
    const submitBtn = document.getElementById('student-import-submit');

    function updateFilenameLabel() {
        if (!fileInput || !filenameEl) return;
        if (fileInput.files && fileInput.files.length > 0) {
            filenameEl.textContent = fileInput.files[0].name + ' (' + Math.max(1, Math.round(fileInput.files[0].size / 1024)) + ' KB)';
            filenameEl.classList.remove('text-pesantren-charcoal/55');
            filenameEl.classList.add('text-pesantren-primary', 'font-bold');
        } else {
            filenameEl.textContent = 'Belum ada file dipilih';
            filenameEl.classList.add('text-pesantren-charcoal/55');
            filenameEl.classList.remove('text-pesantren-primary', 'font-bold');
        }
    }

    if (fileInput) {
        fileInput.addEventListener('change', updateFilenameLabel);
    }

    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(function(eventName) {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function(eventName) {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', function(e) {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (files && files.length > 0) {
                fileInput.files = files;
                updateFilenameLabel();
            }
        });
    }

    if (importForm && submitBtn) {
        importForm.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-60', 'cursor-wait');
            const label = submitBtn.querySelector('span');
            if (label) label.textContent = 'Memeriksa file...';
        });
    }
})();
</script>
@endpush
@endsection
