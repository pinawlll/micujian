@extends('layouts.app')

@section('title', 'Dashboard Guru')

@push('styles')
<style>
    /* CSS Animasi Gradasi Gerak Aesthetic */
    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .animated-banner {
        /* Campuran Hijau Pesantren (#174D3A), Hijau Sage (#DCE8DF), & Hijau Arang (#27352F) */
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
<div class="space-y-6">

    <!-- Header Banner Guru (Animasi Gradasi Keren) -->
    <div class="animated-banner relative overflow-hidden rounded-3xl p-6 md:p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-6 border-b-4 border-pesantren-gold">
        
        <!-- Ornamen Glow Background Aesthetic -->
        <div class="glow-orb absolute -top-16 -right-16 w-64 h-64 bg-pesantren-sage/30 rounded-full blur-3xl pointer-events-none"></div>
        <div class="glow-orb absolute -bottom-16 -left-16 w-64 h-64 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 space-y-2 max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-sage">
                <span class="w-2 h-2 rounded-full bg-pesantren-gold animate-ping"></span>
                MICXAM MIC Examination System
            </span>
            <h1 class="text-2xl md:text-3xl font-extrabold font-serif tracking-tight">
                Selamat Datang, {{ $user->name ?? Auth::user()->name }}! 👨‍🏫
            </h1>
            <p class="text-xs text-pesantren-sage/90 font-medium leading-relaxed">
                Kelola ujian, buat soal, dan pantau hasil pengerjaan siswa secara real-time.
            </p>
        </div>

        <a href="{{ route('exams.create') }}" class="relative z-10 bg-pesantren-gold hover:bg-yellow-600 text-pesantren-primary font-black px-6 py-3.5 rounded-2xl shadow-lg transition duration-200 flex items-center space-x-2.5 text-xs hover:scale-105">
            <i class="fa-solid fa-plus text-sm"></i>
            <span>Buat Ujian Baru</span>
        </a>
    </div>

    @php
        $targetExam = $targetExam ?? ($ujianTerbaru->firstWhere('is_active', true) ?? $ujianTerbaru->first());
        $monitoringUrl = $monitoringUrl ?? ($targetExam ? route('exams.monitoring', $targetExam->id) : route('monitoring.index'));
    @endphp

    <!-- Ringkasan Statistik Guru (Clickable Cards dengan Hover Animation) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Card 1: Total Ujian -> Daftar Seluruh Ujian -->
        <a href="{{ route('exams.index') }}" 
           class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer block"
           title="Klik untuk melihat Daftar Seluruh Ujian (Termasuk Riwayat Ujian Lalu)">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-pesantren-sage text-pesantren-primary rounded-xl flex items-center justify-center text-xl group-hover:scale-110 group-hover:bg-pesantren-primary group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-500 font-semibold group-hover:text-pesantren-primary transition-colors">Jumlah Ujian</div>
                    <div class="text-2xl font-black text-pesantren-charcoal">{{ $jumlahUjian ?? 0 }}</div>
                </div>
            </div>
            <div class="w-7 h-7 rounded-lg bg-slate-50 flex items-center justify-center text-slate-300 group-hover:bg-pesantren-sage/50 group-hover:text-pesantren-primary transition-all">
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
            </div>
        </a>

        <!-- Card 2: Ujian Aktif -> Filter Ujian Aktif & Tab Aktif -->
        <a href="{{ route('exams.index', ['filter' => 'active', 'tab' => 'active']) }}" 
           class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-emerald-500 hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer block"
           title="Klik untuk melihat Ujian yang Sedang Aktif">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-500 font-semibold group-hover:text-emerald-700 transition-colors">Ujian Aktif</div>
                    <div class="text-2xl font-black text-pesantren-charcoal">{{ $ujianAktif ?? 0 }}</div>
                </div>
            </div>
            <div class="w-7 h-7 rounded-lg bg-slate-50 flex items-center justify-center text-slate-300 group-hover:bg-emerald-50 group-hover:text-emerald-700 transition-all">
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
            </div>
        </a>

        <!-- Card 3: Total Soal -> Kelola Ujian & Soal -->
        <a href="{{ route('exams.index') }}" 
           class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-amber-400 hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer block"
           title="Klik untuk mengelola Bank Soal & Ujian">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl group-hover:scale-110 group-hover:bg-amber-500 group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-list-ol"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-500 font-semibold group-hover:text-amber-700 transition-colors">Total Soal</div>
                    <div class="text-2xl font-black text-pesantren-charcoal">{{ $jumlahSoal ?? 0 }}</div>
                </div>
            </div>
            <div class="w-7 h-7 rounded-lg bg-slate-50 flex items-center justify-center text-slate-300 group-hover:bg-amber-50 group-hover:text-amber-700 transition-all">
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
            </div>
        </a>

        <!-- Card 4: Siswa Mengerjakan -> Monitoring Pengerjaan Siswa (Sinkron dengan Total Peserta di Halaman Monitoring) -->
        <a href="{{ $monitoringUrl }}" 
           class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-xl hover:border-purple-400 hover:-translate-y-1.5 transition-all duration-300 group cursor-pointer block"
           title="{{ $targetExam ? 'Klik untuk memantau pengerjaan siswa pada ujian: ' . $targetExam->title . ' (Total Peserta: ' . ($jumlahPeserta ?? 0) . ')' : 'Klik untuk memantau Siswa yang Sedang Mengerjakan Ujian' }}">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center text-xl group-hover:scale-110 group-hover:bg-purple-600 group-hover:text-white transition-all duration-300">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <div class="text-xs text-slate-500 font-semibold group-hover:text-purple-700 transition-colors flex items-center gap-1.5">
                        <span>Siswa Mengerjakan</span>
                        @if($targetExam)
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" title="Ujian Terpantau: {{ $targetExam->title }}"></span>
                        @endif
                    </div>
                    <div class="text-2xl font-black text-pesantren-charcoal">{{ $jumlahPeserta ?? 0 }}</div>
                    @if($targetExam)
                        <div class="text-[10px] text-purple-700 font-bold truncate max-w-[130px]" title="{{ $targetExam->title }}">
                            {{ $targetExam->title }}
                        </div>
                    @endif
                </div>
            </div>
            <div class="w-7 h-7 rounded-lg bg-slate-50 flex items-center justify-center text-slate-300 group-hover:bg-purple-50 group-hover:text-purple-700 transition-all">
                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
            </div>
        </a>
    </div>

    <!-- Daftar Permintaan Melanjutkan Ujian Siswa yang Terkunci -->
    <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-wrap justify-between items-center gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-pesantren-charcoal flex items-center gap-2 font-serif">
                    <i class="fa-solid fa-unlock-keyhole text-pesantren-primary"></i>
                    <span>Permintaan Melanjutkan Ujian</span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Daftar permintaan siswa yang terkunci dan menunggu persetujuan Anda.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                <i class="fa-solid fa-hourglass-half"></i>
                <span>{{ count($pendingResumeRequests ?? []) }} Menunggu</span>
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-6">Nama Siswa</th>
                        <th class="py-3.5 px-6">Ujian yang Diminta</th>
                        <th class="py-3.5 px-6 text-center">Waktu Pengajuan</th>
                        <th class="py-3.5 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pendingResumeRequests ?? [] as $resumeRequest)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-6 font-bold text-pesantren-charcoal">
                                <div>{{ $resumeRequest->student->name ?? ('Siswa (ID: ' . $resumeRequest->student_id . ')') }}</div>
                                <span class="text-xs text-slate-400 font-normal block">NIS/Email: {{ $resumeRequest->student->nis ?? ($resumeRequest->student->email ?? '-') }}</span>
                            </td>
                            <td class="py-4 px-6">
                                <div class="font-bold text-pesantren-charcoal">{{ $resumeRequest->exam->title ?? '-' }}</div>
                                <span class="text-xs text-slate-400">{{ $resumeRequest->exam->subject ?? 'Umum' }}</span>
                            </td>
                            <td class="py-4 px-6 text-center text-xs font-semibold text-slate-600">
                                {{ $resumeRequest->created_at ? $resumeRequest->created_at->format('d/m/Y H:i') : '-' }}
                            </td>
                            <td class="py-4 px-6 text-center">
                                <form method="POST" action="{{ route('teacher.resume_requests.approve', $resumeRequest->id) }}"
                                      data-mic-confirm="Setujui permintaan {{ $resumeRequest->student->name ?? 'siswa' }} untuk melanjutkan ujian {{ $resumeRequest->exam->title ?? '' }}?"
                                      data-mic-confirm-title="Setujui Permintaan"
                                      data-mic-confirm-type="warning"
                                      data-mic-confirm-ok="Ya, Setujui (ACC)">
                                    @csrf
                                    <button type="submit"
                                            class="bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold text-xs px-4 py-2.5 rounded-xl shadow-sm transition inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-check"></i>
                                        <span>Setujui (ACC)</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-slate-400">
                                <i class="fa-regular fa-circle-check text-2xl mb-1.5 block text-slate-300"></i>
                                <p class="text-xs font-semibold">Tidak ada permintaan yang menunggu persetujuan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel Ujian Terbaru (Otomatis memfilter ujian aktif/mendatang/baru selesai <= 1 hari) -->
    <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex flex-wrap justify-between items-center gap-4">
            <div>
                <h2 class="text-lg font-extrabold text-pesantren-charcoal flex items-center gap-2 font-serif">
                    <i class="fa-solid fa-clock-rotate-left text-pesantren-primary"></i> 
                    <span>Daftar Ujian Terbaru</span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Menampilkan ujian aktif, jadwal mendatang, dan ujian yang baru selesai dalam 24 jam terakhir.</p>
            </div>
            <a href="{{ route('exams.index') }}" class="text-xs font-extrabold text-pesantren-primary hover:text-emerald-900 flex items-center gap-1.5 bg-pesantren-sage/50 hover:bg-pesantren-sage px-3.5 py-2 rounded-xl transition">
                <span>Lihat Semua Ujian (Riwayat)</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-6">Nama Ujian</th>
                        <th class="py-3.5 px-6">Mata Pelajaran</th>
                        <th class="py-3.5 px-6 text-center">Durasi</th>
                        <th class="py-3.5 px-6 text-center">Peserta</th>
                        <th class="py-3.5 px-6 text-center">Status</th>
                        <th class="py-3.5 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($ujianTerbaru as $exam)
                        @php
                            $now = now();
                            $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
                            $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;

                            $isUpcoming = $exam->is_active && $waktuMulai && $now->lt($waktuMulai);
                            $isEnded = $exam->is_active && $waktuSelesai && $now->gt($waktuSelesai);
                            $isOngoing = $exam->is_active && (!$waktuMulai || $now->gte($waktuMulai)) && (!$waktuSelesai || $now->lte($waktuSelesai));
                            $pesertaCount = $exam->attempts_count ?? ($exam->attempts ? $exam->attempts->count() : 0);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-6 font-bold text-pesantren-charcoal">
                                <div>{{ $exam->title }}</div>
                                @if($waktuMulai || $waktuSelesai)
                                    <div class="text-[11px] font-normal text-slate-400 mt-1 flex items-center gap-2">
                                        @if($waktuMulai)
                                            <span><i class="fa-regular fa-calendar text-[10px] mr-1"></i>{{ $waktuMulai->format('d/m/Y H:i') }}</span>
                                        @endif
                                        @if($waktuSelesai)
                                            <span>&rarr; {{ $waktuSelesai->format('H:i') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-6">
                                <span class="bg-pesantren-sage text-pesantren-primary px-2.5 py-1 rounded-md text-xs font-bold">
                                    {{ $exam->subject ?? 'Umum' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center font-semibold text-slate-600">
                                <i class="fa-regular fa-clock text-slate-400 mr-1"></i>{{ $exam->duration_minutes ?? $exam->duration }} menit
                            </td>
                            <td class="py-4 px-6 text-center font-bold text-pesantren-charcoal">
                                <a href="{{ route('exams.monitoring', $exam->id) }}" 
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold transition {{ $pesertaCount > 0 ? 'bg-purple-100 text-purple-700 hover:bg-purple-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}"
                                   title="Lihat Pemantauan (Total {{ $pesertaCount }} Peserta)">
                                    <i class="fa-solid fa-users text-[11px]"></i>
                                    <span>{{ $pesertaCount }} Siswa</span>
                                </a>
                            </td>
                            <td class="py-4 px-6 text-center">
                                @if(!$exam->is_active)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 bg-slate-400 rounded-full mr-1.5"></span> Nonaktif
                                    </span>
                                @elseif($isUpcoming)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 shadow-sm" title="Ujian baru aktif pada {{ $waktuMulai ? $waktuMulai->format('d/m/Y H:i') : '-' }}">
                                        <i class="fa-regular fa-clock text-[10px] mr-1.5 text-amber-600"></i> Belum Dimulai
                                    </span>
                                @elseif($isEnded)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 shadow-sm" title="Waktu ujian berakhir pada {{ $waktuSelesai ? $waktuSelesai->format('d/m/Y H:i') : '-' }}">
                                        <i class="fa-solid fa-hourglass-end text-[10px] mr-1.5 text-rose-500"></i> Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-sm">
                                        <span class="w-2 h-2 bg-emerald-500 rounded-full mr-1.5 animate-pulse"></span> Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center space-x-1.5">
                                    <!-- Tombol Pemantauan / Monitoring Real-time -->
                                    <a href="{{ route('exams.monitoring', $exam->id) }}" 
                                       class="bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 text-xs px-2.5 py-1.5 rounded-lg font-bold transition flex items-center gap-1 shadow-sm"
                                       title="Pantau Peserta & Integritas Ujian">
                                        <i class="fa-solid fa-eye text-purple-600"></i>
                                        <span class="hidden xl:inline">Pantau</span>
                                    </a>

                                    <!-- Toggle Cepat Status Aktif/Nonaktif -->
                                    <form action="{{ route('exams.toggle', $exam->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" 
                                                title="{{ $exam->is_active ? 'Klik untuk Menonaktifkan Ujian' : 'Klik untuk Mengaktifkan Ujian' }}"
                                                class="{{ $exam->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-200' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border-emerald-200' }} border text-xs px-2.5 py-1.5 rounded-lg font-bold transition flex items-center gap-1 shadow-sm">
                                            <i class="fa-solid {{ $exam->is_active ? 'fa-toggle-on text-emerald-600 text-sm' : 'fa-toggle-off text-slate-400 text-sm' }}"></i>
                                            <span class="hidden sm:inline">{{ $exam->is_active ? 'Matikan' : 'Aktifkan' }}</span>
                                        </button>
                                    </form>

                                    <a href="{{ route('exams.edit', $exam->id) }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs px-2.5 py-1.5 rounded-lg font-bold transition flex items-center space-x-1 shadow-sm" title="Kelola Ujian & Soal">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                        <span class="hidden xl:inline">Kelola</span>
                                    </a>
                                    <a href="{{ route('exams.results', $exam->id) }}" class="bg-pesantren-sage hover:bg-emerald-200 text-pesantren-primary text-xs px-2.5 py-1.5 rounded-lg font-bold transition flex items-center space-x-1 shadow-sm" title="Lihat Rekap Hasil Ujian">
                                        <i class="fa-solid fa-chart-simple"></i>
                                        <span class="hidden xl:inline">Hasil</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                <i class="fa-regular fa-folder-open text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-sm font-semibold text-slate-600">Tidak ada ujian aktif, mendatang, atau yang baru selesai dalam 24 jam terakhir.</p>
                                <p class="text-xs text-slate-400 mt-1">Ujian lama yang telah selesai lebih dari 1 hari tersimpan aman di database.</p>
                                <a href="{{ route('exams.index') }}" class="inline-flex items-center gap-1.5 mt-3 px-3.5 py-1.5 rounded-xl bg-pesantren-sage text-pesantren-primary font-bold text-xs hover:bg-emerald-200 transition">
                                    <i class="fa-solid fa-list-check"></i>
                                    <span>Buka Daftar Semua Ujian & Riwayat</span>
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
