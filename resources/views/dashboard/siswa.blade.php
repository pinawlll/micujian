@extends('layouts.app')

@section('title', $pageTitle ?? 'Dashboard Siswa')

@push('styles')
<style>
    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .animated-banner {
        background: linear-gradient(-45deg, #174D3A, #27352F, #3b6b57, #6e9885, #174D3A);
        background-size: 300% 300%;
        animation: gradientShift 10s ease infinite;
    }

    @keyframes pulseGlow {
        0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.35; }
        50% { transform: scale(1.2) rotate(15deg); opacity: 0.6; }
    }

    .glow-orb {
        animation: pulseGlow 8s ease-in-out infinite;
    }
</style>
@endpush

@section('content')
<div class="space-y-8 py-2">

    <!-- Banner Welcoming Siswa -->
    <div class="animated-banner relative overflow-hidden rounded-3xl p-6 md:p-10 text-white shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-6 border-b-4 border-pesantren-gold">
        <div class="glow-orb absolute -top-16 -right-16 w-64 h-64 bg-pesantren-sage/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="glow-orb absolute -bottom-16 -left-16 w-64 h-64 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-2">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-gold tracking-wide">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>{{ $unitLabel ?? 'Unit Pesantren MIC' }} &bull; {{ $user->kelas ?? 'Kelas Siswa' }}</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight font-serif">Selamat Datang, {{ $user->name }}! 👋</h1>
            <p class="text-xs text-pesantren-sage/90 font-medium max-w-2xl leading-relaxed">
                Persiapkan diri Anda sebelum memulai ujian untuk {{ $unitLabel ?? 'jenjang Anda' }} ({{ $user->kelas ?? 'Kelas' }}). Pastikan koneksi internet stabil dan perangkat Anda dalam kondisi baik.
            </p>
        </div>

        <div class="relative z-10 flex flex-wrap items-center gap-3">
            <a href="{{ route('student.card') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal rounded-2xl text-xs font-extrabold shadow-md transition">
                <i class="fa-solid fa-id-card"></i>
                <span>Kartu Peserta</span>
            </a>
            <span class="px-4 py-2 bg-pesantren-gold/20 border border-pesantren-gold/40 backdrop-blur-md rounded-2xl text-xs font-extrabold tracking-wider uppercase text-pesantren-gold">
                {{ $user->jenjang ? 'Unit ' . $user->jenjang : 'Siswa Aktif' }} &bull; {{ $user->kelas ?? 'Siswa' }}
            </span>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Card 1: Ujian Berlangsung -> Scroll ke Section Ujian -->
        <div onclick="document.getElementById('section-ujian-berlangsung')?.scrollIntoView({ behavior: 'smooth' });" 
             class="bg-white/95 rounded-3xl p-6 border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer"
             title="Lihat Ujian yang Sedang Berlangsung">
            <div class="flex items-center gap-5">
                <div class="w-14 h-14 rounded-2xl bg-pesantren-sage text-pesantren-primary flex items-center justify-center text-2xl group-hover:scale-110 group-hover:bg-pesantren-primary group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-play"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-400 font-extrabold uppercase tracking-wider group-hover:text-pesantren-primary transition-colors">Ujian Berlangsung</div>
                    <div class="text-3xl font-black text-pesantren-charcoal mt-1">{{ $ujianTersedia->count() }}</div>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1">
                <span class="text-[11px] font-bold text-pesantren-primary bg-pesantren-sage/50 px-2.5 py-1 rounded-xl flex items-center gap-1 group-hover:bg-pesantren-primary group-hover:text-white transition-all">
                    <span>Lihat Ujian</span>
                    <i class="fa-solid fa-arrow-down text-[10px] group-hover:translate-y-0.5 transition-transform"></i>
                </span>
            </div>
        </div>

        <!-- Card 2: Ujian Selesai -> Buka Halaman Riwayat Ujian -->
        <a href="{{ route('student.exams.history') }}" 
           class="bg-white/95 rounded-3xl p-6 border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-emerald-500 hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer"
           title="Buka Halaman Riwayat Ujian yang Sudah Selesai">
            <div class="flex items-center gap-5">
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-400 font-extrabold uppercase tracking-wider group-hover:text-emerald-700 transition-colors">Ujian Selesai</div>
                    <div class="text-3xl font-black text-pesantren-charcoal mt-1">{{ $ujianSelesai }}</div>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1">
                <span class="text-[11px] font-bold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-xl flex items-center gap-1 group-hover:bg-emerald-600 group-hover:text-white transition-all">
                    <span>Buka Riwayat</span>
                    <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-0.5 transition-transform"></i>
                </span>
            </div>
        </a>

        <!-- Card 3: Nilai Rata-rata -> Buka Halaman Riwayat Ujian -->
        <a href="{{ route('student.exams.history') }}" 
           class="bg-white/95 rounded-3xl p-6 border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-amber-400 hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer"
           title="Lihat seluruh riwayat nilai ujian">
            <div class="flex items-center gap-5">
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center text-2xl group-hover:scale-110 group-hover:bg-amber-500 group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-trophy"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-400 font-extrabold uppercase tracking-wider group-hover:text-amber-700 transition-colors">Nilai Rata-rata</div>
                    <div class="text-3xl font-black text-pesantren-charcoal mt-1">{{ number_format($nilaiRataRata, 1) }}</div>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1">
                <span class="text-[11px] font-bold text-amber-800 bg-amber-50 px-2.5 py-1 rounded-xl flex items-center gap-1 group-hover:bg-amber-500 group-hover:text-white transition-all">
                    <span>Lihat Nilai</span>
                    <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-0.5 transition-transform"></i>
                </span>
            </div>
        </a>
    </div>

    <!-- Section Ujian Sedang Berlangsung -->
    <div id="section-ujian-berlangsung" class="bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-6 md:p-10 space-y-6 scroll-mt-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-100 pb-4">
            <h2 class="font-extrabold text-pesantren-charcoal text-xl flex items-center gap-3 font-serif">
                <i class="fa-solid fa-play text-pesantren-primary text-2xl"></i>
                <span>Ujian Sedang Berlangsung</span>
            </h2>

            <!-- Tombol Pintasan ke Halaman Riwayat Ujian -->
            <a href="{{ route('student.exams.history') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl font-bold text-xs transition-all bg-pesantren-sage/50 text-pesantren-primary hover:bg-pesantren-primary hover:text-white border border-pesantren-primary/20 shadow-xs hover:scale-102">
                <i class="fa-solid fa-clock-rotate-left text-pesantren-gold"></i>
                <span>Riwayat Ujian ({{ $ujianSelesai }})</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <!-- Grid Kartu Ujian Aktif Siap Dikerjakan -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8">
            @forelse($ujianTersedia as $exam)
                @include('dashboard._student_exam_card', ['exam' => $exam])
            @empty
                <div class="col-span-full py-16 text-center text-slate-400 bg-slate-50/70 rounded-3xl border border-dashed border-slate-200 p-8 shadow-xs">
                    <div class="w-16 h-16 bg-white text-pesantren-primary rounded-3xl flex items-center justify-center mx-auto mb-3 text-3xl shadow-xs border border-slate-100">
                        <i class="fa-solid fa-calendar-check text-pesantren-sage"></i>
                    </div>
                    <p class="text-base font-extrabold text-pesantren-charcoal font-serif">Tidak ada ujian yang sedang berlangsung saat ini.</p>
                    <p class="text-xs text-slate-500 mt-1.5 max-w-md mx-auto leading-relaxed">
                        Ujian akan muncul secara otomatis saat waktu mulai ujian telah tiba dan belum melewati batas waktu selesai.
                    </p>
                    @if($ujianSelesai > 0)
                        <div class="pt-4">
                            <a href="{{ route('student.exams.history') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white text-pesantren-primary border border-slate-200 rounded-xl text-xs font-bold shadow-xs hover:border-pesantren-primary transition">
                                <i class="fa-solid fa-clock-rotate-left text-pesantren-gold"></i>
                                <span>Lihat Riwayat Ujian Selesai ({{ $ujianSelesai }})</span>
                            </a>
                        </div>
                    @endif
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
