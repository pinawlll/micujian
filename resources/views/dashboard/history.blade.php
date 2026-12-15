@extends('layouts.app')

@section('title', 'Riwayat Ujian Siswa')

@section('content')
<div class="space-y-6">

    <!-- Tombol Navigasi Kembali ke Dashboard -->
    <div class="flex items-center justify-between">
        <a href="{{ route($dashboardRoute) }}" 
           class="inline-flex items-center gap-2 text-xs font-bold text-pesantren-primary hover:text-emerald-950 bg-white/90 hover:bg-white px-4 py-2.5 rounded-2xl border border-slate-200 shadow-xs transition hover:-translate-x-0.5 duration-200">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Dashboard</span>
        </a>

        <div class="text-xs text-slate-500 font-medium hidden sm:block">
            <span>{{ $user->jenjang ? 'Unit ' . $user->jenjang : 'Santri MIC' }}</span>
            <span class="mx-1.5">&bull;</span>
            <span class="font-bold text-pesantren-charcoal">{{ $user->kelas ?? 'Kelas Siswa' }}</span>
        </div>
    </div>

    <!-- Header Banner Halaman Riwayat Ujian -->
    <div class="bg-gradient-to-r from-pesantren-primary via-[#1c5d46] to-pesantren-charcoal rounded-3xl p-6 sm:p-8 text-white shadow-xl relative overflow-hidden border-b-4 border-pesantren-gold">
        <!-- Glow Ornaments -->
        <div class="absolute -top-12 -right-12 w-56 h-56 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-12 -left-12 w-56 h-56 bg-pesantren-sage/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-5">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-gold">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>{{ $user->jenjang ? 'Unit ' . $user->jenjang : 'Pesantren MIC' }} &bull; {{ $user->kelas ?? 'Siswa' }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold font-serif tracking-tight">
                    Riwayat Ujian Siswa
                </h1>
                <p class="text-xs text-pesantren-sage/90 font-medium leading-relaxed">
                    Daftar seluruh ujian yang telah selesai Anda kerjakan maupun sesi ujian yang telah berakhir pada {{ $user->kelas ? 'kelas ' . $user->kelas : 'kelas Anda' }}.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-4 py-2 bg-pesantren-gold/20 border border-pesantren-gold/40 backdrop-blur-md rounded-2xl text-xs font-extrabold tracking-wider uppercase text-pesantren-gold">
                    <i class="fa-solid fa-circle-check mr-1"></i> {{ $completedCount }} Ujian Selesai
                </span>
            </div>
        </div>
    </div>

    <!-- Statistik Ringkasan Riwayat Ujian -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 bg-pesantren-sage/60 text-pesantren-primary rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-list-check"></i>
            </div>
            <div>
                <div class="text-xs text-slate-400 font-extrabold uppercase tracking-wider">Total Riwayat</div>
                <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $historyExams->count() }} Ujian</div>
            </div>
        </div>

        <div class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-700 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <div class="text-xs text-slate-400 font-extrabold uppercase tracking-wider">Selesai Dikerjakan</div>
                <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ $completedCount }} Ujian</div>
            </div>
        </div>

        <div class="bg-white/95 p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 bg-amber-50 text-amber-700 rounded-xl flex items-center justify-center text-xl">
                <i class="fa-solid fa-trophy"></i>
            </div>
            <div>
                <div class="text-xs text-slate-400 font-extrabold uppercase tracking-wider">Nilai Rata-rata</div>
                <div class="text-2xl font-black text-pesantren-charcoal mt-0.5">{{ number_format($nilaiRataRata, 1) }}</div>
            </div>
        </div>
    </div>

    <!-- Filter Pencarian Riwayat Ujian -->
    <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col sm:flex-row justify-between items-center gap-3">
        <div class="text-xs font-bold text-pesantren-charcoal flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-pesantren-primary text-base"></i>
            <span>Daftar Riwayat Ujian ({{ $historyExams->count() }})</span>
        </div>

        <form method="GET" action="{{ route('student.exams.history') }}" class="w-full sm:w-auto flex items-center gap-2">
            <div class="relative w-full sm:w-72">
                <input type="text" 
                       name="search" 
                       value="{{ $search ?? '' }}" 
                       placeholder="Cari mata pelajaran atau judul ujian..." 
                       class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50/60">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
            </div>
            <button type="submit" class="px-4 py-2 bg-pesantren-primary hover:bg-emerald-950 text-white rounded-xl text-xs font-bold transition shadow-xs">
                Cari
            </button>
            @if(!empty($search))
                <a href="{{ route('student.exams.history') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition" title="Reset Pencarian">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Riwayat Ujian -->
    <div class="bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-5 text-center w-12">No</th>
                        <th class="py-3.5 px-5">Mata Pelajaran & Judul Ujian</th>
                        <th class="py-3.5 px-5">Waktu / Tanggal Pengerjaan</th>
                        <th class="py-3.5 px-5 text-center">Status</th>
                        <th class="py-3.5 px-5 text-center">Nilai Akhir</th>
                        <th class="py-3.5 px-5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($historyExams as $idx => $exam)
                        @php
                            $attempt = $userAttempts[$exam->id] ?? null;
                            $isSubmitted = $attempt && (
                                in_array($attempt->status, ['submitted', 'completed']) || 
                                !empty($attempt->submitted_at) || 
                                !empty($attempt->completed_at)
                            );
                            $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
                            $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;
                            $showResult = $exam->show_result ?? true;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-5 text-center font-bold text-xs text-slate-400">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-4 px-5">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="bg-pesantren-sage text-pesantren-primary text-[10px] font-black px-2.5 py-0.5 rounded-lg">
                                            {{ $exam->subject ?? 'Umum' }}
                                        </span>
                                        <span class="text-[10px] text-slate-400 font-bold">
                                            &bull; {{ $exam->questions_count }} Soal &bull; {{ $exam->duration_minutes ?? 60 }} Menit
                                        </span>
                                    </div>
                                    <h3 class="font-extrabold text-xs text-pesantren-charcoal">
                                        {{ $exam->title }}
                                    </h3>
                                    @if(!empty($exam->target_classes) && is_array($exam->target_classes))
                                        <div class="text-[10px] text-slate-400">
                                            Target: {{ implode(', ', $exam->target_classes) }}
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-5 text-xs text-slate-600">
                                @if($isSubmitted && !empty($attempt->submitted_at))
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-800">
                                        <i class="fa-solid fa-calendar-check text-[11px] text-emerald-600"></i>
                                        <span>{{ \Carbon\Carbon::parse($attempt->submitted_at)->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Diserahkan tepat waktu</div>
                                @elseif($waktuSelesai)
                                    <div class="flex items-center gap-1.5 text-slate-500">
                                        <i class="fa-regular fa-calendar-xmark text-[11px] text-rose-500"></i>
                                        <span>Selesai: {{ \Carbon\Carbon::parse($waktuSelesai)->format('d/m/Y H:i') }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($isSubmitted)
                                    @php
                                        $hasTeacherStatus = !empty($attempt->teacher_status) && trim((string) $attempt->teacher_status) !== '';
                                        $teacherStatusText = $hasTeacherStatus ? trim((string) $attempt->teacher_status) : 'Selesai';
                                        $teacherNote = trim((string) ($attempt->teacher_note ?? ''));
                                    @endphp
                                    <div class="inline-flex flex-col items-center gap-1.5">
                                        @if($hasTeacherStatus)
                                            <span class="inline-flex items-center gap-1.5 border text-[11px] font-extrabold px-3 py-1 rounded-xl shadow-xs {{ $attempt->final_status_badge_class }}">
                                                <i class="fa-solid {{ $attempt->final_status_icon }}"></i>
                                                <span>{{ $teacherStatusText }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 text-[11px] font-extrabold px-3 py-1 rounded-xl shadow-xs">
                                                <i class="fa-solid fa-circle-check text-emerald-600"></i> Selesai
                                            </span>
                                        @endif

                                        @if($teacherNote !== '')
                                            <div class="max-w-[230px] text-[10px] leading-snug text-slate-600 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-left">
                                                <span class="font-bold text-slate-700"><i class="fa-regular fa-comment-dots text-pesantren-primary mr-1"></i>Catatan Guru:</span>
                                                {{ $teacherNote }}
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 bg-rose-100 text-rose-800 text-[11px] font-extrabold px-3 py-1 rounded-xl shadow-xs">
                                        <i class="fa-solid fa-hourglass-end text-rose-600"></i> Waktu Habis
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($isSubmitted)
                                    @if($showResult)
                                        <span class="text-lg font-black text-emerald-700">
                                            {{ $attempt->score ?? 0 }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-800 bg-amber-50 px-2.5 py-1 rounded-xl border border-amber-200" title="Nilai akhir disembunyikan oleh Guru dan menunggu rilis">
                                            <i class="fa-solid fa-lock text-[10px] text-amber-600"></i> Menunggu Rilis
                                        </span>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-400 font-semibold italic">Tidak Mengerjakan</span>
                                @endif
                            </td>
                            <td class="py-4 px-5 text-center">
                                @if($isSubmitted)
                                    <a href="{{ route('student.exams.result', $attempt->id) }}" 
                                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl font-bold text-xs bg-pesantren-gold hover:bg-yellow-600 text-pesantren-primary transition shadow-2xs hover:scale-105">
                                        <i class="fa-solid fa-chart-column"></i>
                                        <span>Lihat Hasil</span>
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400 font-semibold" title="Sesi ujian telah ditutup">
                                        <i class="fa-solid fa-ban text-slate-300 mr-1"></i> Ditutup
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-16 text-center text-slate-400">
                                <div class="w-16 h-16 bg-slate-100 rounded-3xl flex items-center justify-center mx-auto mb-3 text-3xl text-slate-300">
                                    <i class="fa-solid fa-box-archive"></i>
                                </div>
                                <p class="text-base font-extrabold text-pesantren-charcoal font-serif">Belum Ada Riwayat Ujian</p>
                                <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                                    Ujian yang telah Anda kerjakan atau ujian yang jadwalnya telah berakhir akan otomatis terdata di halaman ini.
                                </p>
                                @if(!empty($search))
                                    <div class="pt-3">
                                        <a href="{{ route('student.exams.history') }}" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition">
                                            Reset Pencarian
                                        </a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

