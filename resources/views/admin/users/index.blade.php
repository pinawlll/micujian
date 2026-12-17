@extends('layouts.app')

@section('title', 'Dashboard Admin — MIC')

@section('content')
<div class="space-y-6 py-2">

    <!-- Hero Banner Admin -->
    <div class="animated-banner relative overflow-hidden rounded-3xl p-6 md:p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-6 border-b-4 border-pesantren-gold">
        <div class="glow-orb absolute -top-16 -right-16 w-64 h-64 bg-pesantren-sage/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="glow-orb absolute -bottom-16 -left-16 w-64 h-64 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-2 max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-sage">
                <span class="w-2 h-2 rounded-full bg-pesantren-gold animate-ping"></span>
                <span>Panel Administrasi Pondok Pesantren MIC</span>
            </span>
            <h1 class="text-2xl md:text-3xl font-extrabold font-serif tracking-tight">
                Selamat Datang, {{ Auth::user()->name ?? 'Administrator' }}!
            </h1>
            <p class="text-xs text-pesantren-sage/90 font-medium leading-relaxed">
                Pusat kendali akun Guru &amp; Siswa, administrasi akademik, kartu peserta ujian, pengumuman resmi, dan pengaturan identitas instansi MIC.
            </p>
        </div>

        <div class="relative z-10 flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.users.create') }}"
               class="bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-black px-5 py-3 rounded-2xl shadow-lg transition duration-200 flex items-center gap-2 text-xs hover:scale-105">
                <i class="fa-solid fa-user-plus text-sm"></i>
                <span>Tambah Akun Baru</span>
            </a>
            <span class="px-4 py-3 bg-white/10 border border-pesantren-gold/40 backdrop-blur-md rounded-2xl text-xs font-extrabold tracking-wider uppercase text-pesantren-gold">
                Administrator
            </span>
        </div>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Akun -->
        <div class="bg-pesantren-ivory/95 p-5 rounded-2xl border border-pesantren-sage shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-pesantren-sage text-pesantren-primary rounded-xl flex items-center justify-center text-xl shrink-0">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <div class="text-xs text-pesantren-charcoal/75 font-bold uppercase tracking-wider">Total Akun</div>
                    <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $totalUsers }}</div>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-pesantren-sage/60 text-pesantren-primary text-[11px] font-bold">Terdaftar</span>
        </div>

        <!-- Akun Guru -->
        <a href="{{ route('admin.users.gurus') }}"
           class="bg-pesantren-ivory/95 p-5 rounded-2xl border border-pesantren-sage shadow-sm flex items-center justify-between hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1 transition-all duration-300 group cursor-pointer"
           title="Buka Daftar Akun Guru">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-pesantren-sage text-pesantren-primary rounded-xl flex items-center justify-center text-xl shrink-0 group-hover:scale-110 group-hover:bg-pesantren-primary group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
                <div>
                    <div class="text-xs text-pesantren-charcoal/75 font-bold uppercase tracking-wider group-hover:text-pesantren-primary transition-colors">Akun Guru</div>
                    <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $totalGurus }}</div>
                </div>
            </div>
            <div class="w-8 h-8 rounded-xl bg-pesantren-sage/60 flex items-center justify-center text-pesantren-primary group-hover:bg-pesantren-primary group-hover:text-white transition-all">
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
            </div>
        </a>

        <!-- Akun Siswa -->
        <a href="{{ route('admin.users.siswas') }}"
           class="bg-pesantren-ivory/95 p-5 rounded-2xl border border-pesantren-sage shadow-sm flex items-center justify-between hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1 transition-all duration-300 group cursor-pointer"
           title="Buka Daftar Akun Siswa">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-pesantren-sage text-pesantren-primary rounded-xl flex items-center justify-center text-xl shrink-0 group-hover:scale-110 group-hover:bg-pesantren-primary group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div>
                    <div class="text-xs text-pesantren-charcoal/75 font-bold uppercase tracking-wider group-hover:text-pesantren-primary transition-colors">Akun Siswa</div>
                    <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $totalSiswa }}</div>
                </div>
            </div>
            <div class="w-8 h-8 rounded-xl bg-pesantren-sage/60 flex items-center justify-center text-pesantren-primary group-hover:bg-pesantren-primary group-hover:text-white transition-all">
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
            </div>
        </a>

        <!-- Administrator -->
        <div class="bg-pesantren-ivory/95 p-5 rounded-2xl border border-pesantren-sage shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-pesantren-gold/25 text-pesantren-charcoal rounded-xl flex items-center justify-center text-xl shrink-0 border border-pesantren-gold/50">
                    <i class="fa-solid fa-user-shield"></i>
                </div>
                <div>
                    <div class="text-xs text-pesantren-charcoal/75 font-bold uppercase tracking-wider">Admin</div>
                    <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $totalAdmins }}</div>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-pesantren-gold/25 text-pesantren-charcoal text-[11px] font-bold">Aktif</span>
        </div>
    </div>

    <!-- A. Manajemen Akun -->
    <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-pesantren-sage">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 shadow-xs">
                    <i class="fa-solid fa-users-gear text-sm"></i>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-pesantren-charcoal font-serif leading-tight">Manajemen Akun</h2>
                    <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Pencarian cepat akun, tambah akun, impor massal Excel, serta ekspor data per kategori.</p>
                </div>
            </div>
        </div>

        <!-- Baris 1: Pencarian, Tambah Akun, & Import -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.users.siswas') }}" id="quick-search-form" class="flex-1 w-full">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <select id="quick-search-target"
                            onchange="document.getElementById('quick-search-form').action = this.value;"
                            class="rounded-xl border border-pesantren-primary/30 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-bold text-pesantren-charcoal focus:outline-none focus:ring-2 focus:ring-pesantren-primary">
                        <option value="{{ route('admin.users.siswas') }}">Siswa</option>
                        <option value="{{ route('admin.users.gurus') }}">Guru</option>
                    </select>
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-pesantren-charcoal/60 pointer-events-none">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text"
                               name="search"
                               class="w-full rounded-xl border border-pesantren-primary/30 bg-white pl-10 pr-4 py-2.5 text-sm text-pesantren-charcoal focus:outline-none focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary transition"
                               placeholder="Cari NIS / NIP / No. Peserta / Nama / Email...">
                    </div>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl px-5 py-2.5 hover:bg-pesantren-primary/90 transition shrink-0 shadow-xs">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>Cari</span>
                    </button>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('admin.users.create') }}"
                   class="inline-flex items-center justify-center gap-2 bg-pesantren-gold text-pesantren-charcoal text-xs sm:text-sm font-bold rounded-xl px-4 py-2.5 hover:bg-pesantren-gold/90 shadow-xs transition">
                    <i class="fa-solid fa-user-plus text-xs"></i>
                    <span>Tambah Akun</span>
                </a>
                <a href="{{ route('admin.users.import') }}"
                   class="inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl px-4 py-2.5 hover:bg-pesantren-primary/90 shadow-xs transition">
                    <i class="fa-solid fa-file-import text-xs"></i>
                    <span>Impor Massal</span>
                </a>
            </div>
        </div>

        <!-- Baris 2: Kategori Daftar Akun & Export Terpisah -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-pesantren-sage">
            <!-- Kategori Guru -->
            <div class="rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:border-pesantren-primary/40 transition p-5 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <span class="w-11 h-11 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 shadow-xs">
                            <i class="fa-solid fa-chalkboard-user text-base"></i>
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-pesantren-charcoal">Akun Guru</h3>
                            <p class="text-xs text-pesantren-charcoal/80 mt-0.5">{{ $totalGurus }} akun guru terdaftar</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.users.gurus') }}"
                       class="inline-flex items-center gap-1.5 bg-pesantren-primary text-white text-xs font-bold rounded-xl px-4 py-2 hover:bg-pesantren-primary/90 transition shrink-0">
                        <span>Buka Daftar</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
                <div class="flex items-center justify-between gap-2 pt-3 border-t border-pesantren-sage">
                    <span class="text-xs font-bold text-pesantren-charcoal/80">Export Data Guru</span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.users.export.excel', ['role' => 'guru']) }}"
                           class="inline-flex items-center gap-1.5 bg-pesantren-ivory border border-pesantren-primary/30 text-pesantren-charcoal text-xs font-bold rounded-xl px-3.5 py-1.5 hover:bg-pesantren-sage transition">
                            <i class="fa-solid fa-file-excel text-pesantren-primary"></i>
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('admin.users.export.pdf', ['role' => 'guru']) }}"
                           target="_blank"
                           class="inline-flex items-center gap-1.5 bg-pesantren-ivory border border-pesantren-primary/30 text-pesantren-charcoal text-xs font-bold rounded-xl px-3.5 py-1.5 hover:bg-pesantren-sage transition">
                            <i class="fa-solid fa-file-pdf text-pesantren-primary"></i>
                            <span>PDF</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Kategori Siswa -->
            <div class="rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:border-pesantren-primary/40 transition p-5 flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <span class="w-11 h-11 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 shadow-xs">
                            <i class="fa-solid fa-user-graduate text-base"></i>
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold text-pesantren-charcoal">Akun Siswa</h3>
                            <p class="text-xs text-pesantren-charcoal/80 mt-0.5">{{ $totalSiswa }} akun siswa MTs &amp; MA</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.users.siswas') }}"
                       class="inline-flex items-center gap-1.5 bg-pesantren-primary text-white text-xs font-bold rounded-xl px-4 py-2 hover:bg-pesantren-primary/90 transition shrink-0">
                        <span>Buka Daftar</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
                <div class="flex items-center justify-between gap-2 pt-3 border-t border-pesantren-sage">
                    <span class="text-xs font-bold text-pesantren-charcoal/80">Export Data Siswa</span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.users.export.excel', ['role' => 'siswa']) }}"
                           class="inline-flex items-center gap-1.5 bg-pesantren-ivory border border-pesantren-primary/30 text-pesantren-charcoal text-xs font-bold rounded-xl px-3.5 py-1.5 hover:bg-pesantren-sage transition">
                            <i class="fa-solid fa-file-excel text-pesantren-primary"></i>
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('admin.users.export.pdf', ['role' => 'siswa']) }}"
                           target="_blank"
                           class="inline-flex items-center gap-1.5 bg-pesantren-ivory border border-pesantren-primary/30 text-pesantren-charcoal text-xs font-bold rounded-xl px-3.5 py-1.5 hover:bg-pesantren-sage transition">
                            <i class="fa-solid fa-file-pdf text-pesantren-primary"></i>
                            <span>PDF</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- B, C, D: Administrasi Akademik, Informasi & Komunikasi, Pengaturan Sistem -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-5">
        <!-- B. Administrasi Akademik -->
        <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 md:col-span-2 lg:col-span-6 flex flex-col justify-between">
            <div class="flex items-center gap-3.5 mb-4 pb-3 border-b border-pesantren-sage">
                <div class="w-10 h-10 rounded-xl bg-pesantren-sage text-pesantren-primary flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-graduation-cap text-base"></i>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Administrasi Akademik</h2>
                    <p class="text-xs text-pesantren-charcoal/80">Pengelolaan tingkat kelas dan cetak kartu peserta ujian.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <a href="{{ route('admin.users.promote') }}"
                   class="group flex items-start gap-3 p-4 rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:bg-pesantren-sage/75 hover:border-pesantren-primary/40 hover:-translate-y-0.5 transition-all">
                    <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 mt-0.5 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-level-up-alt text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-pesantren-charcoal group-hover:text-pesantren-primary transition">Kenaikan Kelas</span>
                        <span class="block text-xs text-pesantren-charcoal/80 mt-0.5 leading-snug">Tentukan siswa naik kelas atau tetap per kelas secara selektif.</span>
                    </span>
                </a>
                <a href="{{ route('admin.users.cards.preview') }}"
                   class="group flex items-start gap-3 p-4 rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:bg-pesantren-sage/75 hover:border-pesantren-primary/40 hover:-translate-y-0.5 transition-all">
                    <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 mt-0.5 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-id-card text-xs"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-bold text-pesantren-charcoal group-hover:text-pesantren-primary transition">Kartu Peserta PDF</span>
                        <span class="block text-xs text-pesantren-charcoal/80 mt-0.5 leading-snug">Preview desain, cetak, atau unduh kartu peserta ujian siswa.</span>
                    </span>
                </a>
            </div>
        </section>

        <!-- C. Informasi dan Komunikasi -->
        <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 lg:col-span-3 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3.5 mb-3 pb-3 border-b border-pesantren-sage">
                    <div class="w-10 h-10 rounded-xl bg-pesantren-sage text-pesantren-primary flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-bullhorn text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Informasi</h2>
                        <p class="text-xs text-pesantren-charcoal/80">Komunikasi ujian</p>
                    </div>
                </div>
                <p class="text-xs text-pesantren-charcoal/80 leading-relaxed mb-4">
                    Publikasikan pengumuman resmi agar tampil di dashboard Guru dan Siswa.
                </p>
            </div>
            <a href="{{ route('admin.announcements') }}"
               class="w-full inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl px-4 py-2.5 hover:bg-pesantren-primary/90 shadow-xs transition">
                <i class="fa-solid fa-bullhorn text-xs"></i>
                <span>Kelola Pengumuman</span>
            </a>
        </section>

        <!-- D. Pengaturan Sistem -->
        <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 lg:col-span-3 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3.5 mb-3 pb-3 border-b border-pesantren-sage">
                    <div class="w-10 h-10 rounded-xl bg-pesantren-sage text-pesantren-primary flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-cog text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Pengaturan</h2>
                        <p class="text-xs text-pesantren-charcoal/80">Sistem &amp; instansi</p>
                    </div>
                </div>
                <p class="text-xs text-pesantren-charcoal/80 leading-relaxed mb-4">
                    Atur data pimpinan, identitas pondok, dan tanda tangan dokumen PDF.
                </p>
            </div>
            <a href="{{ route('admin.settings') }}"
               class="w-full inline-flex items-center justify-center gap-2 bg-pesantren-sage text-pesantren-charcoal border border-pesantren-primary/30 text-xs sm:text-sm font-bold rounded-xl px-4 py-2.5 hover:bg-pesantren-sage/75 transition">
                <i class="fa-solid fa-cog text-xs text-pesantren-primary"></i>
                <span>Pengaturan Instansi</span>
            </a>
        </section>
    </div>

</div>
@endsection
