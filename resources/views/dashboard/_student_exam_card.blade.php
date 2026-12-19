@php
    $attempt = $userAttempts[$exam->id] ?? null;
    $isBlocked = $attempt && $attempt->status === 'blocked';
    $resumeRequestPending = $isBlocked && $attempt->resume_request && $attempt->resume_request->status === 'pending';
    
    // Status utama attempt - gunakan status langsung, bukan derived dari timestamp/score
    $isSubmitted = $attempt && in_array($attempt->status, ['submitted', 'completed']);
    
    // Perlu Review hanya jika benar-benar sudah dikumpulkan DAN butuh review manual
    $needsManualReview = $isSubmitted && $attempt->needs_manual_review;
    
    $now = now();
    $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
    $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;

    $isUpcoming = $waktuMulai && $now->lt($waktuMulai);
    $isEnded = $waktuSelesai && $now->gt($waktuSelesai);
    $isOngoing = (!$waktuMulai || $now->gte($waktuMulai)) && (!$waktuSelesai || $now->lte($waktuSelesai));
    $isInProgress = $attempt && $attempt->status === 'in_progress';
@endphp

<div class="border {{ $isSubmitted ? 'border-emerald-200 bg-white hover:border-emerald-400' : 'border-slate-200/80 bg-pesantren-ivory/40 hover:border-pesantren-gold' }} rounded-3xl p-7 md:p-8 flex flex-col justify-between hover:shadow-xl transition-all duration-300 min-h-[320px] relative overflow-hidden group">
    @if($isSubmitted || $isInProgress || $resumeRequestPending)
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-emerald-500 to-pesantren-gold"></div>
    @endif

    <div class="space-y-4">
        <div class="flex justify-between items-center gap-2 flex-wrap">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="bg-pesantren-sage text-pesantren-primary text-xs font-black px-3.5 py-1.5 rounded-xl">
                    {{ $exam->subject ?? 'Umum' }} &bull; {{ $exam->questions_count }} Soal
                </span>
                @if($exam->jenjang)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold {{ $exam->jenjang === 'MA' ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-100 text-emerald-900 border border-emerald-200' }}">
                        <i class="fa-solid fa-school text-[10px]"></i>
                        {{ $exam->jenjang }}
                    </span>
                @endif
                @if(!empty($exam->target_classes) && is_array($exam->target_classes))
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200" title="Target: {{ implode(', ', $exam->target_classes) }}">
                        <i class="fa-solid fa-users text-[10px] text-slate-500"></i>
                        {{ implode(', ', $exam->target_classes) }}
                    </span>
                @endif
            </div>

            @if($isInProgress)
                <span class="border border-emerald-200/80 bg-white/40 text-emerald-600 text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                    <i class="fa-solid fa-play text-emerald-600"></i> Sedang Dikerjakan
                </span>
            @elseif($isSubmitted)
                <span class="border text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs {{ $attempt->final_status_badge_class }}">
                    <i class="fa-solid {{ $attempt->final_status_icon }}"></i> {{ $attempt->final_status_label }}
                </span>
            @elseif($resumeRequestPending)
                <span class="border border-amber-200 bg-amber-50/50 text-amber-700 text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                    <i class="fa-solid fa-clock text-amber-600"></i> Menunggu persetujuan guru
                </span>
            @elseif($isBlocked)
                <span class="bg-rose-100 text-rose-800 text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                    <i class="fa-solid fa-lock text-rose-600"></i> Terkunci
                </span>
            @elseif($isUpcoming)
                <span class="bg-amber-100 text-amber-800 text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                    <i class="fa-regular fa-clock text-amber-600"></i> Belum Dimulai
                </span>
            @elseif($isEnded)
                <span class="bg-rose-100 text-rose-800 text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                    <i class="fa-solid fa-hourglass-end text-rose-600"></i> Waktu Habis
                </span>
            @else
                <span class="bg-emerald-100 text-emerald-800 text-xs font-extrabold px-3 py-1.5 rounded-xl flex items-center gap-1.5 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span> Berlangsung
                </span>
            @endif
        </div>

        <h3 class="font-black text-pesantren-charcoal text-xl tracking-tight leading-snug group-hover:text-pesantren-primary transition-colors">
            {{ $exam->title }}
        </h3>
        
        <p class="text-sm text-slate-500 leading-relaxed min-h-[44px]">
            {{ $exam->description ?? 'Tidak ada petunjuk pengerjaan tambahan.' }}
        </p>

        <!-- Box Jadwal Ujian / Waktu Pengerjaan -->
        <div class="bg-white/90 rounded-2xl p-3.5 border border-slate-200/80 text-xs space-y-1.5 shadow-xs">
            @if($isSubmitted && !empty($attempt->submitted_at))
                <div class="flex items-center justify-between text-slate-600">
                    <span class="font-semibold text-slate-400 flex items-center gap-1">
                        <i class="fa-solid fa-calendar-check text-[10px] text-emerald-600"></i>
                        <span>Diserahkan:</span>
                    </span>
                    <span class="font-extrabold text-emerald-800">
                        {{ \Carbon\Carbon::parse($attempt->submitted_at)->format('d/m/Y H:i') }}
                    </span>
                </div>
            @endif

            @if($waktuMulai)
                <div class="flex items-center justify-between text-slate-600">
                    <span class="font-semibold text-slate-400 flex items-center gap-1">
                        <i class="fa-regular fa-calendar text-[10px]"></i>
                        <span>Waktu Mulai:</span>
                    </span>
                    <span class="font-extrabold {{ $isUpcoming ? 'text-amber-700' : 'text-pesantren-charcoal' }}">
                        {{ $waktuMulai->format('d/m/Y H:i') }}
                    </span>
                </div>
            @endif

            @if($waktuSelesai)
                <div class="flex items-center justify-between text-slate-600">
                    <span class="font-semibold text-slate-400 flex items-center gap-1">
                        <i class="fa-regular fa-calendar-xmark text-[10px]"></i>
                        <span>Waktu Selesai:</span>
                    </span>
                    <span class="font-extrabold {{ $isEnded ? 'text-rose-700' : 'text-pesantren-charcoal' }}">
                        {{ $waktuSelesai->format('d/m/Y H:i') }}
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- Baris Bawah: Durasi & Tombol Aksi -->
    <div class="pt-6 mt-6 border-t border-slate-200/60 flex flex-wrap items-center justify-between gap-4">
        <div class="text-xs text-slate-400 font-bold flex items-center gap-1.5">
            <i class="fa-regular fa-clock text-sm text-pesantren-gold"></i>
            <span>{{ $exam->duration_minutes ?? $exam->duration ?? 60 }} Menit</span>
        </div>

        @if($isSubmitted)
            <div class="flex items-center gap-3">
                @if($needsManualReview)
                    <span class="text-xs font-bold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-xl border border-amber-200" title="Butuh pemeriksaan guru">
                        <i class="fa-solid fa-pen-to-square text-[10px] mr-1 text-amber-600"></i> Perlu Review
                    </span>
                @endif
                @if($exam->show_result ?? true)
                    <span class="text-xs font-bold text-slate-500">
                        Nilai: <strong class="text-emerald-700 text-lg font-black ml-0.5">{{ $attempt->score ?? 0 }}</strong>
                    </span>
                @else
                    <span class="text-[11px] font-bold text-amber-800 bg-amber-50 px-2.5 py-1 rounded-xl border border-amber-200" title="Nilai akhir disembunyikan oleh Guru dan menunggu rilis">
                        <i class="fa-solid fa-lock text-[10px] mr-1 text-amber-600"></i> Menunggu Rilis
                    </span>
                @endif
                <a href="{{ route('student.exams.result', $attempt->id) }}" class="bg-pesantren-gold hover:bg-yellow-600 text-pesantren-primary font-black text-xs px-4 py-2.5 rounded-2xl transition shadow-sm flex items-center gap-1.5 hover:scale-102">
                    <i class="fa-solid fa-chart-column"></i>
                    <span>Lihat Hasil</span>
                </a>
            </div>
        @elseif($isInProgress)
            <a href="{{ route('student.exams.take', $exam->id) }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-6 py-3 rounded-2xl transition shadow-md flex items-center gap-2 hover:-translate-y-0.5 duration-200">
                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                <span>Lanjutkan Ujian</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </a>
        @elseif($resumeRequestPending)
            <span class="text-xs font-bold text-amber-700 bg-amber-50 px-3 py-1.5 rounded-xl border border-amber-200">
                <i class="fa-solid fa-clock text-[10px] mr-1"></i> Menunggu Persetujuan
            </span>
        @elseif($isBlocked)
            <form action="{{ route('student.exams.resume_request', $exam->id) }}" method="POST" onsubmit="return confirmResumeRequest('{{ $exam->title }}');">
                @csrf
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs px-6 py-3 rounded-2xl transition shadow-md flex items-center gap-2">
                    <i class="fa-solid fa-unlock-keyhole text-xs"></i>
                    <span>Ajukan Melanjutkan Ujian</span>
                </button>
            </form>
        @elseif($isUpcoming)
            <button disabled class="bg-amber-50 text-amber-700 border border-amber-200 cursor-not-allowed font-extrabold text-xs px-5 py-2.5 rounded-2xl flex items-center gap-2" title="Ujian belum dimulai. Tunggu hingga waktu mulai tercapai.">
                <i class="fa-solid fa-lock text-xs"></i>
                <span>Belum Dimulai</span>
            </button>
        @elseif($isEnded)
            <button disabled class="bg-rose-50 text-rose-500 border border-rose-200 cursor-not-allowed font-extrabold text-xs px-5 py-2.5 rounded-2xl flex items-center gap-2" title="Waktu pelaksanaan ujian telah berakhir.">
                <i class="fa-solid fa-ban text-xs"></i>
                <span>Waktu Habis</span>
            </button>
        @else
            @if(!empty($exam->token) && (!isset($attempt) || $attempt->status !== 'in_progress'))
                <button type="button" 
                        onclick="promptExamToken({{ $exam->id }}, '{{ addslashes($exam->title) }}', '{{ route('student.exams.take', $exam->id) }}')" 
                        class="bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold text-xs px-6 py-3 rounded-2xl transition shadow-md flex items-center gap-2 hover:-translate-y-0.5 duration-200">
                    <i class="fa-solid fa-key text-pesantren-gold text-xs"></i>
                    <span>Mulai Kerjakan</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            @else
                <a href="{{ route('student.exams.take', $exam->id) }}" class="bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold text-xs px-6 py-3 rounded-2xl transition shadow-md flex items-center gap-2 hover:-translate-y-0.5 duration-200">
                    <span>{{ isset($attempt) && $attempt->status === 'in_progress' ? 'Lanjutkan Ujian' : 'Mulai Kerjakan' }}</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            @endif
        @endif
    </div>
</div>
