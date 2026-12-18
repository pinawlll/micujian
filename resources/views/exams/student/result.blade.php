@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6 py-6">

    <!-- Header Banner Ujian -->
    <div class="bg-pesantren-primary text-white rounded-3xl p-8 shadow-xl border-b-4 border-pesantren-gold text-center relative overflow-hidden">
        <div class="absolute -top-12 -right-12 w-40 h-40 bg-pesantren-sage/20 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10 space-y-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-sage">
                <i class="fa-solid fa-circle-check text-pesantren-gold"></i>
                Ujian Berhasil Dikumpulkan
            </span>
            <h1 class="text-3xl font-black font-serif tracking-tight pt-2">Hasil Ujian</h1>
            <p class="text-xs text-pesantren-sage">Ujian: <strong class="text-white">{{ $attempt->exam->title ?? 'Ujian' }}</strong> ({{ $attempt->exam->subject ?? '-' }})</p>
            <p class="text-xs text-white/80 font-bold pt-1">Siswa: {{ Auth::user()->name }}</p>
        </div>
    </div>

    <!-- Card Nilai Akhir / Status Hasil -->
    @php
        $exam = $attempt->exam;
        $showResult = $exam ? ($exam->show_result ?? true) : true;
        $statusLabel = $attempt->final_status_label;
        $statusBadgeClass = $attempt->final_status_badge_class;
        $statusIcon = $attempt->final_status_icon;
        $teacherNote = trim((string) ($attempt->teacher_note ?? ''));

        // Tampilkan status "Selesai" untuk hasil valid tanpa keputusan manual guru,
        // sambil tetap mempertahankan istilah "Sah / Valid" pada rincian status.
        $displayStatusLabel = $statusLabel === 'Sah / Valid'
            ? 'Selesai (Sah / Valid)'
            : $statusLabel;
    @endphp

    @if($showResult)
        <!-- Card Nilai Akhir Tunggal (Jika show_result = true) -->
        <div class="bg-white/95 rounded-3xl p-8 border border-slate-200/80 shadow-lg text-center space-y-4">
            <span class="text-xs font-extrabold text-slate-400 uppercase tracking-wider block">Nilai Akhir Ujian</span>
            
            <div class="py-2">
                <span class="text-6xl font-black text-pesantren-primary tracking-tight">
                    {{ $attempt->score ?? 0 }}
                </span>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2">
                <span class="inline-block px-4 py-1.5 rounded-full bg-slate-100 text-xs font-bold text-slate-500">
                    Skala 0 - 100
                </span>

                <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-extrabold border {{ $statusBadgeClass }}">
                    <i class="fa-solid {{ $statusIcon }}"></i>
                    <span>Status: {{ $displayStatusLabel }}</span>
                </span>
            </div>

            @if($attempt->needs_manual_review)
                <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold max-w-md mx-auto flex items-center gap-2 text-left">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                    <span>Masih ada jawaban esai yang menunggu pemeriksaan guru. Nilai akhir dapat berubah setelah seluruh koreksi selesai.</span>
                </div>
            @endif

            @if($teacherNote !== '')
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-left max-w-md mx-auto">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-comment-dots text-pesantren-primary"></i>
                        <span>Catatan Guru</span>
                    </div>
                    <p class="text-xs text-slate-700 font-medium leading-relaxed">{{ $teacherNote }}</p>
                </div>
            @endif

            <hr class="border-slate-100 my-4">

            <p class="text-xs text-slate-500 leading-relaxed max-w-md mx-auto">
                Nilai di atas merupakan <strong>skor akhir gabungan</strong> dari seluruh bentuk soal yang telah dikerjakan. Rincian per nomor dan kunci jawaban disembunyikan.
            </p>
        </div>
    @else
        <!-- Card Nilai Disembunyikan Guru (Jika show_result = false) -->
        <div class="bg-white/95 rounded-3xl p-8 sm:p-10 border border-amber-200 shadow-lg text-center space-y-4">
            <div class="w-16 h-16 bg-amber-50 text-amber-600 rounded-3xl flex items-center justify-center mx-auto text-3xl shadow-xs border border-amber-200">
                <i class="fa-solid fa-lock"></i>
            </div>
            
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-extrabold border border-amber-200">
                        <i class="fa-solid fa-clock-rotate-left text-amber-700"></i> Menunggu Rilis Nilai
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold border {{ $statusBadgeClass }}">
                        <i class="fa-solid {{ $statusIcon }}"></i>
                        <span>{{ $statusLabel }}</span>
                    </span>
                </div>
                <h2 class="text-lg font-extrabold text-pesantren-charcoal font-serif">
                    Ujian Berhasil Dikumpulkan
                </h2>
                <p class="text-xs text-slate-600 leading-relaxed max-w-md mx-auto font-medium">
                    Nilai akhir saat ini disembunyikan oleh Guru pengampu dan menunggu pemeriksaan/rilis nilai.
                </p>
            </div>

            @if($teacherNote !== '')
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-left max-w-md mx-auto">
                    <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-comment-dots text-pesantren-primary"></i>
                        <span>Catatan Guru</span>
                    </div>
                    <p class="text-xs text-slate-700 font-medium leading-relaxed">{{ $teacherNote }}</p>
                </div>
            @endif

            <hr class="border-slate-100 my-4">

            <p class="text-[11px] text-slate-400 leading-relaxed max-w-sm mx-auto">
                Jawaban Anda telah tersimpan dengan aman di sistem. Anda dapat memantau kembali halaman dashboard untuk melihat pengumuman nilai dari guru yang bersangkutan.
            </p>
        </div>
    @endif

    <!-- Tombol Kembali ke Dashboard -->
    <div class="text-center pt-4">
        <a href="{{ route('dashboard') }}" class="px-8 py-3.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold rounded-2xl text-xs transition shadow-lg inline-flex items-center gap-2 hover:scale-105">
            <i class="fa-solid fa-house"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

</div>
@endsection
