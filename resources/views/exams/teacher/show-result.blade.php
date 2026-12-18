@extends('layouts.app')

@section('title', 'Detail Jawaban Siswa — ' . ($attempt->student->name ?? ($attempt->user->name ?? 'Siswa')))

@section('content')
<div class="max-w-5xl mx-auto space-y-6 py-4">

    <!-- Header Ujian & Nilai Akhir -->
    <div class="bg-pesantren-primary text-white rounded-3xl p-6 shadow-xl border-b-4 border-pesantren-gold flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('exams.results', $attempt->exam_id) }}" class="text-xs text-pesantren-sage hover:text-white transition flex items-center gap-1 font-bold">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Rekap Nilai</span>
                </a>
            </div>
            <h1 class="text-2xl font-black font-serif">Detail Jawaban Siswa</h1>
            <p class="text-xs text-pesantren-sage mt-1">
                Siswa: <strong class="text-white">{{ $attempt->student->name ?? ($attempt->user->name ?? 'Siswa') }}</strong> 
                @if(!empty($attempt->student->nis))
                    (NIS: <span class="text-white font-mono">{{ $attempt->student->nis }}</span>)
                @endif
                @if(!empty($attempt->student->kelas))
                    | Kelas: <span class="text-pesantren-gold font-bold">{{ $attempt->student->kelas }}</span>
                @endif
                | Ujian: <strong class="text-white">{{ $attempt->exam->title ?? '-' }}</strong>
            </p>
        </div>
        <div class="text-left md:text-right bg-emerald-950/40 px-5 py-3 rounded-2xl border border-emerald-700/50">
            <span class="text-[11px] text-slate-200 uppercase tracking-wider font-extrabold block">Nilai Akhir Ujian</span>
            <div class="flex items-baseline md:justify-end gap-1">
                <span id="header-final-score" class="text-3xl font-black text-pesantren-gold">
                    {{ $attempt->score ?? 0 }}
                </span>
                <span class="text-xs text-slate-300 font-bold">/ 100</span>
            </div>
            <div class="text-[10px] text-pesantren-sage mt-0.5 space-x-2">
                <span>PG: <strong>{{ $attempt->mcq_score ?? '-' }}%</strong> ({{ $attempt->mcq_contribution }} poin)</span>
                <span>•</span>
                <span>Essay: <strong id="header-essay-score">{{ $attempt->essay_score ?? '-' }}%</strong> ({{ $attempt->essay_contribution }} poin)</span>
            </div>
            <div class="text-[10px] text-pesantren-sage mt-0.5">
                Bobot {{ number_format($attempt->question_weight, 2) }} poin/soal
            </div>
        </div>
    </div>

    <!-- Alert Flash Message -->
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border-l-4 border-emerald-600 rounded-r-2xl shadow-sm text-emerald-900 text-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span class="font-bold">{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 bg-rose-50 border-l-4 border-rose-600 rounded-r-2xl shadow-sm text-rose-900 text-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-base"></i>
            <span class="font-bold">{{ session('error') }}</span>
        </div>
    @endif

    @php
        $violations = (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0);
        $rawLogs = is_array($attempt->activity_log) ? $attempt->activity_log : json_decode($attempt->activity_log ?? '[]', true);
        if (!is_array($rawLogs)) { $rawLogs = []; }

        // Deduplikasi log aktivitas: pastikan tiap nomor kejadian (switch_number) hanya dirender 1 kali sesuai violation_count
        $logs = [];
        $seenSwitches = [];
        foreach ($rawLogs as $logItem) {
            if (!is_array($logItem)) continue;
            $sw = $logItem['switch_number'] ?? null;
            if ($sw !== null) {
                if (!isset($seenSwitches[$sw])) {
                    $seenSwitches[$sw] = true;
                    $logs[] = $logItem;
                }
            } else {
                $logs[] = $logItem;
            }
        }
        if ($violations > 0 && count($logs) > $violations) {
            $logs = array_slice($logs, 0, $violations);
        }

        $hasEssayQuestions = false;
        $pendingReviewIdList = $pendingReviewIds ?? [];
        $needsCheckCount = count($pendingReviewIdList);
        foreach($questions as $qCheck) {
            if (\App\Models\ExamAttempt::isEssayType($qCheck->type)) {
                $hasEssayQuestions = true;
            }
        }
    @endphp

    <!-- Card Indikator Status Pelanggaran Integritas Ujian -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="space-y-1">
                <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved {{ $violations > 0 ? 'text-rose-600' : 'text-emerald-600' }} text-base"></i>
                    <span>Catatan Integritas & Pemantauan Tab</span>
                </h3>
                <p class="text-xs text-slate-500">
                    Rekaman otomatis aktivitas saat siswa berpindah tab atau meminimalkan browser selama ujian berlangsung.
                </p>
            </div>

            <div>
                @if($violations > 0)
                    <div class="px-4 py-2 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2 text-xs font-black shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
                        <span>Jumlah Pelanggaran: {{ $violations }} kali</span>
                    </div>
                @else
                    <div class="px-4 py-2 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-xs font-black shadow-sm">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                        <span>Jumlah Pelanggaran: 0 kali</span>
                    </div>
                @endif
            </div>
        </div>

        @if(count($logs) > 0)
            <div class="pt-3 border-t border-slate-100">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-2">Riwayat Log Aktivitas Siswa:</span>
                <div class="flex flex-wrap gap-2">
                    @foreach($logs as $logItem)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-700 font-medium">
                            <span class="font-bold text-rose-600">[{{ isset($logItem['timestamp']) ? \Carbon\Carbon::parse($logItem['timestamp'])->format('H:i:s') : '-' }}]</span>
                            <span>{{ $logItem['event_type'] ?? 'Aktivitas Tidak Wajar' }}</span>
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Card Keputusan Status Evaluasi Guru -->
    <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-black text-pesantren-charcoal flex items-center gap-2 font-serif">
                    <i class="fa-solid fa-gavel text-pesantren-gold text-lg"></i>
                    <span>Keputusan Status Evaluasi Guru</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    Tetapkan keputusan akhir untuk hasil ujian siswa ini setelah memeriksa lembar jawaban dan riwayat integritas.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs text-slate-400 font-bold uppercase tracking-wider text-[11px]">Status Saat Ini:</span>
                <span id="current-status-badge" class="px-3.5 py-1.5 rounded-full text-xs font-black border inline-flex items-center gap-1.5 shadow-2xs {{ $attempt->final_status_badge_class }}">
                    <i id="current-status-icon" class="fa-solid {{ $attempt->final_status_icon }}"></i>
                    <span id="current-status-text">{{ $attempt->final_status_label }}</span>
                </span>
            </div>
        </div>

        <form id="form-teacher-status" action="{{ route('teacher.exams.update_status', $attempt->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2.5">
                    Pilih Keputusan Status Hasil Ujian:
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" id="status-radio-group">
                    @php
                        $curStatus = $attempt->teacher_status ?? $attempt->final_status_label;
                    @endphp

                    <!-- 1. Sah / Valid (Badge Hijau) -->
                    <label class="status-option relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all {{ $curStatus === 'Sah / Valid' ? 'border-emerald-600 bg-emerald-50/50 shadow-xs' : 'border-slate-200 hover:border-emerald-300 hover:bg-slate-50' }}">
                        <input type="radio" name="teacher_status" value="Sah / Valid" class="mt-0.5 text-emerald-600 focus:ring-emerald-500" {{ $curStatus === 'Sah / Valid' ? 'checked' : '' }} required>
                        <div>
                            <div class="text-xs font-black text-emerald-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                <span>Sah / Valid</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Hasil ujian sah, jujur, & diterima.</p>
                        </div>
                    </label>

                    <!-- 2. Perlu Review (Badge Kuning / Amber) -->
                    <label class="status-option relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all {{ $curStatus === 'Perlu Review' ? 'border-amber-500 bg-amber-50/50 shadow-xs' : 'border-slate-200 hover:border-amber-300 hover:bg-slate-50' }}">
                        <input type="radio" name="teacher_status" value="Perlu Review" class="mt-0.5 text-amber-600 focus:ring-amber-500" {{ $curStatus === 'Perlu Review' ? 'checked' : '' }}>
                        <div>
                            <div class="text-xs font-black text-amber-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                                <span>Perlu Review</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Perlu klarifikasi atau periksa ulang.</p>
                        </div>
                    </label>

                    <!-- 3. Remedial / Ujian Ulang (Badge Biru) -->
                    <label class="status-option relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all {{ $curStatus === 'Remedial / Ujian Ulang' ? 'border-blue-600 bg-blue-50/50 shadow-xs' : 'border-slate-200 hover:border-blue-300 hover:bg-slate-50' }}">
                        <input type="radio" name="teacher_status" value="Remedial / Ujian Ulang" class="mt-0.5 text-blue-600 focus:ring-blue-500" {{ $curStatus === 'Remedial / Ujian Ulang' ? 'checked' : '' }}>
                        <div>
                            <div class="text-xs font-black text-blue-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-rotate-right text-blue-600"></i>
                                <span>Remedial / Ulang</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Nilai belum tuntas, wajib remedial.</p>
                        </div>
                    </label>

                    <!-- 4. Diskualifikasi (Badge Merah) -->
                    <label class="status-option relative flex items-start gap-3 p-4 rounded-2xl border-2 cursor-pointer transition-all {{ $curStatus === 'Diskualifikasi' ? 'border-rose-600 bg-rose-50/50 shadow-xs' : 'border-slate-200 hover:border-rose-300 hover:bg-slate-50' }}">
                        <input type="radio" name="teacher_status" value="Diskualifikasi" class="mt-0.5 text-rose-600 focus:ring-rose-500" {{ $curStatus === 'Diskualifikasi' ? 'checked' : '' }}>
                        <div>
                            <div class="text-xs font-black text-rose-900 flex items-center gap-1.5">
                                <i class="fa-solid fa-ban text-rose-600"></i>
                                <span>Diskualifikasi</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Terbukti curang / nilai dianulir.</p>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-1.5">
                    Catatan Guru (Opsional):
                </label>
                <textarea name="teacher_note" id="teacher_note_input" rows="2" 
                          placeholder="Tambahkan catatan evaluasi guru (misalnya: 'Pelanggaran tab masih wajar' atau 'Terbukti menyontek, wajib remedial')..."
                          class="w-full text-xs p-3 rounded-2xl border border-slate-300 focus:outline-none focus:border-pesantren-primary focus:ring-2 focus:ring-pesantren-primary/20 transition resize-none">{{ old('teacher_note', $attempt->teacher_note) }}</textarea>
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pt-2">
                <div class="text-[11px] text-slate-500 flex items-center gap-1.5">
                    @if($attempt->teacher_status)
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>Keputusan manual guru telah tersimpan: <strong>{{ $attempt->teacher_status }}</strong></span>
                    @else
                        <i class="fa-solid fa-circle-info text-amber-500"></i>
                        <span class="text-slate-500">Saat ini berstatus otomatis sistem. Klik opsi di atas untuk menetapkan keputusan Anda.</span>
                    @endif
                </div>

                <button type="submit" id="btn-save-status"
                        class="px-6 py-2.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-black text-xs rounded-xl shadow-md transition flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Status & Keputusan</span>
                </button>
            </div>
        </form>
    </div>

    <!-- SEKSI: ANALISIS BUTIR SOAL & STATISTIK KESUKARAN (REAL-TIME) -->
    @if(isset($overallAnalysis) && $overallAnalysis['total_mcq'] > 0)
        <div class="bg-white rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-lg font-black text-pesantren-charcoal flex items-center gap-2 font-serif">
                        <i class="fa-solid fa-chart-pie text-pesantren-gold text-xl"></i>
                        <span>Analisis Butir Soal & Statistik Kesukaran</span>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Statistik daya serap butir soal dihitung real-time dari total <strong>{{ $overallAnalysis['total_participants'] }} peserta</strong> yang telah menyelesaikan ujian ini.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-black bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Real-Time Sync
                    </span>
                </div>
            </div>

            <!-- Highlight Box 3 Kartu -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Card 1: Distribusi Tingkat Kesukaran -->
                <div class="bg-gradient-to-br from-slate-50 to-slate-100/70 p-5 rounded-2xl border border-slate-200 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-extrabold uppercase text-slate-500 tracking-wider">Tingkat Kelulusan PG</span>
                            <i class="fa-solid fa-gauge-high text-pesantren-primary"></i>
                        </div>
                        <div class="text-2xl font-black text-pesantren-charcoal">
                            {{ $overallAnalysis['avg_mcq_accuracy'] }}%
                            <span class="text-xs font-semibold text-slate-500">Rata-rata Benar</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center gap-1.5 flex-wrap">
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            {{ $overallAnalysis['count_mudah'] }} Mudah
                        </span>
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                            {{ $overallAnalysis['count_sedang'] }} Sedang
                        </span>
                        <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200">
                            {{ $overallAnalysis['count_sukar'] }} Sukar
                        </span>
                    </div>
                </div>

                <!-- Card 2: Soal Paling Banyak Benar (Termudah) -->
                @if($overallAnalysis['easiest_question'])
                    @php $easy = $overallAnalysis['easiest_question']; @endphp
                    <div class="bg-emerald-50/60 p-5 rounded-2xl border border-emerald-200 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-extrabold uppercase text-emerald-800 tracking-wider flex items-center gap-1">
                                    <i class="fa-solid fa-face-smile text-emerald-600"></i>
                                    Soal Termudah
                                </span>
                                <span class="text-xs font-black px-2 py-0.5 rounded-lg bg-emerald-200 text-emerald-900">
                                    No. {{ $easy['question_number'] }}
                                </span>
                            </div>
                            <p class="text-xs font-bold text-slate-800 line-clamp-2 leading-relaxed">
                                "{{ $easy['question_text'] }}"
                            </p>
                        </div>
                        <div class="mt-4 pt-3 border-t border-emerald-200/60 flex items-center justify-between text-xs font-bold">
                            <span class="text-emerald-700">Tingkat Kebenaran:</span>
                            <span class="text-emerald-900 font-black text-sm">{{ $easy['percent_correct'] }}% Benar ({{ $easy['correct_count'] }}/{{ $overallAnalysis['total_participants'] }})</span>
                        </div>
                    </div>
                @endif

                <!-- Card 3: Soal Paling Banyak Salah (Tersulit / Perlu Evaluasi) -->
                @if($overallAnalysis['hardest_question'])
                    @php $hard = $overallAnalysis['hardest_question']; @endphp
                    <div class="bg-rose-50/60 p-5 rounded-2xl border border-rose-200 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-extrabold uppercase text-rose-800 tracking-wider flex items-center gap-1">
                                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                                    Soal Tersulit (Perlu Evaluasi)
                                </span>
                                <span class="text-xs font-black px-2 py-0.5 rounded-lg bg-rose-200 text-rose-900">
                                    No. {{ $hard['question_number'] }}
                                </span>
                            </div>
                            <p class="text-xs font-bold text-slate-800 line-clamp-2 leading-relaxed">
                                "{{ $hard['question_text'] }}"
                            </p>
                        </div>
                        <div class="mt-3 pt-3 border-t border-rose-200/60 text-xs">
                            <div class="flex items-center justify-between font-bold">
                                <span class="text-rose-700">Tingkat Kesalahan:</span>
                                <span class="text-rose-900 font-black text-sm">{{ $hard['percent_wrong'] }}% Salah ({{ $hard['percent_correct'] }}% Benar)</span>
                            </div>
                            @if($hard['top_distractor'])
                                <div class="text-[11px] text-rose-700 mt-1 font-medium flex items-center gap-1">
                                    <i class="fa-solid fa-arrow-turn-up text-rose-500"></i>
                                    <span>Paling banyak terkecoh pada <strong>Opsi {{ $hard['top_distractor'] }}</strong> ({{ $hard['top_distractor_count'] }} siswa)</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- Form Pembungkus Penilaian Essay -->
    <form id="bulk-essay-form" action="{{ route('teacher.exams.update_essay', $attempt->id) }}" method="POST">
        @csrf

        <!-- Rincian Jawaban Per Soal -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-lg font-black text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-pesantren-primary"></i>
                        Analisis Lembar Jawaban Siswa
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tinjau jawaban pilihan ganda dan lakukan verifikasi penilaian untuk butir soal Essay Makna.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($hasEssayQuestions && $needsCheckCount > 0)
                        <button type="button" id="btn-filter-needs-check" onclick="toggleNeedsCheckFilter()"
                                data-active="false"
                                class="px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 transition flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-filter text-amber-600 text-[10px]"></i>
                            <span>Filter Perlu Dicek ({{ $needsCheckCount }})</span>
                        </button>
                    @endif
                    <span class="text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                        Total Soal: {{ $questions->count() }}
                    </span>
                    @if($hasEssayQuestions)
                        <button type="submit" id="btn-save-all-top" class="px-4 py-2 bg-pesantren-primary hover:bg-emerald-900 text-white font-black rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                            <i class="fa-solid fa-floppy-disk text-pesantren-gold"></i>
                            <span>Simpan Semua Nilai Essay</span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="space-y-6">
                @foreach($questions as $index => $q)
                    @php
                        $qId = (int) $q->id;

                        // Cari objek jawaban dari tabel answers
                        $ansObj = $answersMap->get($qId) ?? ($answersMap->get((string)$qId) ?? null);
                        $feedbackItem = $feedbacks[$qId] ?? ($feedbacks[(string)$qId] ?? null);

                        // Ambil string jawaban siswa
                        $rawStudentAns = null;
                        if ($ansObj && $ansObj->answer !== null && trim((string)$ansObj->answer) !== '') {
                            $rawStudentAns = trim((string)$ansObj->answer);
                        } elseif ($feedbackItem && isset($feedbackItem['student_answer']) && trim((string)$feedbackItem['student_answer']) !== '') {
                            $rawStudentAns = trim((string)$feedbackItem['student_answer']);
                        } elseif ($ansObj && !empty($ansObj->student_answer)) {
                            $rawStudentAns = trim((string)$ansObj->student_answer);
                        }

                        $qType = strtolower(trim((string)$q->type));
                        $isEssay = (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

                        // Evaluasi Kata Kunci & Skor
                        if ($isEssay) {
                            $eval = $evalDetails[$qId] ?? $q->evaluateAnswer((string)$rawStudentAns);
                            $suggestedScore = $suggestedScores[$qId] ?? $eval['score'];
                            $currentScore = $currentScores[$qId] ?? ($feedbackItem['score'] ?? $suggestedScore);
                            $isManualOverride = !empty($feedbackItem['is_manual_override']) || !empty($feedbackItem['manual_override']);
                            $teacherNote = $feedbackItem['teacher_note'] ?? '';

                            // Kata Kunci Kriteria
                            $allKeywords = $eval['all_keywords'] ?? \App\Models\Question::parseKeywords($q->essay_rubric, $q->keywords ?? $q->accepted_variations);
                            $matchedKeywords = $eval['matched_keywords'] ?? [];
                        } else {
                            $normStudent = $rawStudentAns !== null ? mb_strtoupper(trim((string)$rawStudentAns)) : '';
                            $normCorrect = mb_strtoupper(trim((string)$q->correct_answer));

                            // Ekstraksi opsi lengkap
                            $rawOptions = $q->options;
                            if (is_string($rawOptions)) {
                                $rawOptions = json_decode($rawOptions, true) ?? [];
                            }
                            if (!is_array($rawOptions)) {
                                $rawOptions = [];
                            }

                            $optionsMap = [];
                            foreach (['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4] as $letter => $idx) {
                                $val = $rawOptions[$letter] 
                                    ?? $rawOptions[strtolower($letter)] 
                                    ?? $rawOptions[$idx] 
                                    ?? $q->{'option_' . strtolower($letter)} 
                                    ?? null;
                                if ($val !== null && trim((string)$val) !== '') {
                                    $optionsMap[$letter] = trim((string)$val);
                                }
                            }
                            if (empty($optionsMap) && isset($itemAnalysis[$qId]['options_map'])) {
                                $optionsMap = $itemAnalysis[$qId]['options_map'];
                            }

                            // Tentukan huruf opsi yang dipilih oleh siswa ini
                            $studentSelectedLetter = null;
                            $studentSelectedText = null;

                            if ($normStudent !== '') {
                                if (isset($optionsMap[$normStudent])) {
                                    $studentSelectedLetter = $normStudent;
                                    $studentSelectedText = $optionsMap[$normStudent];
                                } else {
                                    foreach ($optionsMap as $l => $optText) {
                                        if ($optText !== null && mb_strtoupper(trim((string)$optText)) === $normStudent) {
                                            $studentSelectedLetter = $l;
                                            $studentSelectedText = $optText;
                                            break;
                                        }
                                    }
                                    if (!$studentSelectedLetter && preg_match('/^([A-E])[\.\)]\s*(.*)$/i', $rawStudentAns, $matches)) {
                                        $cand = strtoupper($matches[1]);
                                        if (isset($optionsMap[$cand])) {
                                            $studentSelectedLetter = $cand;
                                            $studentSelectedText = $optionsMap[$cand];
                                        }
                                    }
                                }
                            }

                            // Tentukan apakah jawaban siswa ini benar
                            $isCorrect = false;
                            if ($ansObj && $ansObj->points_awarded !== null && (float)$ansObj->points_awarded >= 1.0) {
                                $isCorrect = true;
                            } elseif ($studentSelectedLetter !== null && $studentSelectedLetter === $normCorrect) {
                                $isCorrect = true;
                            } elseif (isset($optionsMap[$normCorrect]) && mb_strtoupper(trim((string)$optionsMap[$normCorrect])) === $normStudent) {
                                $isCorrect = true;
                            }

                            // Format Tampilan "Jawaban Siswa:" (e.g. "A. 5 N")
                            $displayStudentAns = null;
                            if ($rawStudentAns !== null && trim($rawStudentAns) !== '') {
                                if ($studentSelectedLetter !== null) {
                                    $displayStudentAns = $studentSelectedText !== null && $studentSelectedText !== ''
                                        ? "{$studentSelectedLetter}. {$studentSelectedText}"
                                        : "{$studentSelectedLetter}";
                                } else {
                                    $displayStudentAns = $rawStudentAns;
                                }
                            }

                            // Format Tampilan "Kunci Jawaban:"
                            $displayCorrectAns = $q->correct_answer ?? '-';
                            if (!empty($q->correct_answer)) {
                                $upperKey = mb_strtoupper(trim($q->correct_answer));
                                if (isset($optionsMap[$upperKey])) {
                                    $displayCorrectAns = "{$upperKey}. {$optionsMap[$upperKey]}";
                                }
                            }
                        }
                        $essayNeedsCheck = $isEssay && in_array($qId, $pendingReviewIdList, true);
                    @endphp

                    <div class="question-card p-5 rounded-2xl border {{ $isEssay ? 'border-emerald-200/80 bg-white shadow-xs' : 'border-slate-100 bg-slate-50/50' }} space-y-4"
                         data-is-essay="{{ $isEssay ? '1' : '0' }}"
                         data-needs-check="{{ $essayNeedsCheck ? '1' : '0' }}">
                        
                        <!-- Header Baris Soal & Badges -->
                        <div class="flex flex-wrap justify-between items-center gap-3">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-xs text-slate-700">
                                    Soal No. {{ $index + 1 }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider {{ $isEssay ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-blue-100 text-blue-800 border border-blue-200' }}">
                                    {{ $isEssay ? 'ESSAY MAKNA' : 'PILIHAN GANDA' }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if($isEssay)
                                    <!-- Badge Status Koreksi Semi-Otomatis -->
                                    @if($essayNeedsCheck)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300 shadow-2xs" title="Skor otomatis {{ $suggestedScore }} — perlu dicek oleh guru">
                                            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                                            <span>Perlu Dicek Guru</span>
                                        </span>
                                    @elseif($isManualOverride)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs" title="Nilai sudah ditetapkan oleh guru">
                                            <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                            <span>Sudah Dinilai Guru</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-2xs" title="Kata kunci cocok dan dijelaskan dalam kalimat utuh (>= 5 kata)">
                                            <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                            <span>Sesuai Konsep (Saran: 100)</span>
                                        </span>
                                    @endif

                                    <!-- Badge Estimasi Sistem -->
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-800 border border-blue-200 shadow-2xs" title="Nilai otomatis berbasis kecocokan kata kunci kriteria">
                                        <i class="fa-solid fa-wand-magic-sparkles text-blue-600"></i>
                                        <span>Disarankan Sistem:</span>
                                        <strong class="font-black text-blue-900 ml-0.5">{{ $suggestedScore }}</strong>
                                    </span>

                                    <!-- Badge Override Guru -->
                                    <span id="override-badge-{{ $qId }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300 shadow-2xs {{ $isManualOverride ? '' : 'hidden' }}">
                                        <i class="fa-solid fa-user-pen text-amber-700"></i>
                                        <span>Disesuaikan Guru</span>
                                    </span>

                                    @if(isset($itemAnalysis[$qId]) && !empty($itemAnalysis[$qId]['is_essay']))
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200" title="Rata-rata Nilai Essay Siswa: {{ $itemAnalysis[$qId]['avg_percent'] }}%">
                                            <i class="fa-solid fa-chart-simple text-slate-500 text-[10px]"></i>
                                            <span>Rerata: {{ $itemAnalysis[$qId]['avg_percent'] }}%</span>
                                        </span>
                                    @endif
                                @else
                                    @if(isset($itemAnalysis[$qId]))
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-black border {{ $itemAnalysis[$qId]['difficulty_class'] }} shadow-2xs" title="Tingkat Kesukaran Berdasarkan {{ $itemAnalysis[$qId]['percent_correct'] }}% Jawaban Benar Siswa">
                                            <i class="fa-solid fa-gauge-high text-[11px]"></i>
                                            <span>Tingkat: {{ $itemAnalysis[$qId]['difficulty'] }}</span>
                                            <span class="text-[10px] opacity-80">({{ $itemAnalysis[$qId]['percent_correct'] }}% Benar)</span>
                                        </span>
                                    @endif

                                    <span class="px-3 py-1 rounded-full text-xs font-black {{ $isCorrect ? 'bg-emerald-100 text-emerald-800 border border-emerald-300' : 'bg-red-100 text-red-800 border border-red-200' }}">
                                        {{ $isCorrect ? 'Benar' : 'Salah' }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Teks Pertanyaan Soal -->
                        <div class="text-xs text-slate-800 font-medium leading-relaxed bg-slate-50 p-3.5 rounded-xl border border-slate-200/60 space-y-3">
                            <div>
                                {!! nl2br(e(preg_replace('/\s+[0-9]+\.?$/u', '', trim($q->question ?? ($q->question_text ?? ''))))) !!}
                            </div>

                            @if($q->image)
                                @php
                                    $qImageUrl = $q->image_url ?? asset('storage/' . ltrim((string) $q->image, '/'));
                                @endphp
                                <div class="pt-1">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">
                                        <i class="fa-regular fa-image text-pesantren-primary mr-1"></i>Gambar Pendukung Soal
                                    </span>
                                    <button type="button"
                                            onclick="openTeacherImageZoomModal({{ \Illuminate\Support\Js::from($qImageUrl) }}, {{ \Illuminate\Support\Js::from('Gambar Soal No. ' . ($index + 1)) }})"
                                            class="inline-block focus:outline-none group"
                                            title="Klik untuk memperbesar gambar">
                                        <img src="{{ $qImageUrl }}"
                                             alt="Gambar Soal No. {{ $index + 1 }}"
                                             class="max-h-48 rounded-xl border border-slate-200 object-contain bg-white p-1 shadow-xs group-hover:border-pesantren-primary transition">
                                    </button>
                                </div>
                            @endif
                        </div>

                        @if($isEssay)
                            <!-- 1. Acuan Penilaian Guru (Kunci Jawaban Ideal & Kriteria Kata Kunci) -->
                            <div class="p-4 rounded-xl bg-emerald-50/60 border border-emerald-200/80 space-y-3">
                                <div class="text-xs font-black text-pesantren-primary flex items-center gap-1.5">
                                    <i class="fa-solid fa-book-bookmark text-pesantren-gold"></i>
                                    <span>Acuan Penilaian Guru:</span>
                                </div>

                                <div class="space-y-2 text-xs">
                                    <div>
                                        <span class="font-bold text-slate-600 block mb-0.5">Kunci Jawaban Ideal:</span>
                                        <div class="p-2.5 rounded-lg bg-white border border-emerald-200 font-bold text-emerald-900 leading-relaxed">
                                            {{ $q->correct_answer ?: '-' }}
                                        </div>
                                    </div>

                                    <div>
                                        <span class="font-bold text-slate-600 block mb-1">Kriteria / Kata Kunci Penilaian:</span>
                                        @if(count($allKeywords) > 0)
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($allKeywords as $kw)
                                                    @php
                                                        $kwTrim = trim((string)$kw);
                                                        $isMatched = in_array(mb_strtolower($kwTrim), array_map('mb_strtolower', $matchedKeywords))
                                                            || (!empty($rawStudentAns) && (stripos($rawStudentAns, $kwTrim) !== false || mb_stripos($rawStudentAns, $kwTrim) !== false));
                                                    @endphp
                                                    @if($isMatched)
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-black bg-emerald-100 text-emerald-900 border border-emerald-300 shadow-2xs">
                                                            <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i>
                                                            <span>{{ $kwTrim }}</span>
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                                            <i class="fa-solid fa-circle-xmark text-slate-400 text-[10px]"></i>
                                                            <span>{{ $kwTrim }}</span>
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                            <p class="text-[10px] text-slate-500 mt-1 italic">
                                                * Tag hijau menandakan kata kunci ditemukan pada teks jawaban siswa.
                                            </p>
                                        @else
                                            <div class="text-xs text-slate-400 italic">
                                                (Tidak ada kriteria kata kunci khusus. Menggunakan kesesuaian kalimat acuan ideal).
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Jawaban Teks Siswa & Analisis Sistem -->
                            <div class="p-4 rounded-xl bg-white border border-slate-200 space-y-2.5">
                                <span class="font-bold text-xs text-slate-700 block">Jawaban Teks Siswa:</span>
                                @if($rawStudentAns !== null && trim($rawStudentAns) !== '')
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 font-semibold text-slate-800 text-xs leading-relaxed whitespace-pre-wrap">
                                        {!! nl2br(e($rawStudentAns)) !!}
                                    </div>
                                @else
                                    <div class="p-3 bg-rose-50 rounded-xl border border-rose-200 text-rose-600 italic text-xs font-bold">
                                        (Tidak diisi)
                                    </div>
                                @endif

                                <!-- Catatan Otomatis Sistem -->
                                @if(!empty($eval['reason']))
                                    <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-lg border border-slate-200 flex items-start gap-2">
                                        <i class="fa-solid fa-circle-info text-blue-500 mt-0.5"></i>
                                        <span><strong>Analisis Otomatis:</strong> {{ $eval['reason'] }}</span>
                                    </div>
                                @endif
                            </div>

                            <!-- 3. Form Input Nilai Manual & Override Guru -->
                            <div class="p-4 rounded-2xl bg-gradient-to-r from-emerald-50/80 via-white to-amber-50/60 border-2 border-emerald-300 shadow-sm space-y-3">
                                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                    
                                    <!-- Input Nilai Essay -->
                                    <div class="flex items-center gap-3">
                                        <label for="score_{{ $qId }}" class="text-xs font-black text-pesantren-primary uppercase tracking-wider flex items-center gap-1.5 whitespace-nowrap">
                                            <i class="fa-solid fa-marker text-pesantren-gold"></i>
                                            <span>Nilai Essay:</span>
                                        </label>
                                        <div class="flex items-center gap-1.5">
                                            <input type="number" 
                                                   name="scores[{{ $qId }}]" 
                                                   id="score_{{ $qId }}" 
                                                   min="0" 
                                                   max="100" 
                                                   value="{{ $currentScore }}" 
                                                   required
                                                   class="w-24 px-3 py-2 text-center text-sm font-black text-slate-800 bg-white border-2 border-emerald-500 rounded-xl focus:ring-2 focus:ring-pesantren-primary outline-none shadow-xs">
                                            <span class="text-xs font-bold text-slate-500">/ 100</span>
                                        </div>
                                    </div>

                                    <!-- Catatan / Feedback Guru -->
                                    <div class="flex-1 w-full md:w-auto">
                                        <input type="text" 
                                               name="notes[{{ $qId }}]" 
                                               id="note_{{ $qId }}" 
                                               value="{{ $teacherNote }}" 
                                               placeholder="Catatan koreksi untuk siswa (opsional)..."
                                               class="w-full text-xs px-3 py-2 rounded-xl bg-white border border-slate-300 focus:border-pesantren-primary outline-none shadow-xs">
                                    </div>

                                    <!-- Tombol Simpan Cepat Satuan (AJAX) -->
                                    <div class="flex justify-end">
                                        <button type="button" 
                                                onclick="saveSingleEssayScore({{ $qId }})" 
                                                id="btn-save-{{ $qId }}"
                                                class="px-4 py-2 bg-pesantren-primary hover:bg-emerald-900 text-white rounded-xl text-xs font-black transition shadow-sm flex items-center gap-1.5 whitespace-nowrap hover:scale-102">
                                            <i class="fa-solid fa-floppy-disk text-pesantren-gold"></i>
                                            <span>Simpan Nilai Ini</span>
                                        </button>
                                    </div>

                                </div>
                            </div>

                        @else
                            <!-- Tampilan Soal Pilihan Ganda & Analisis Butir Soal -->
                            <div class="space-y-3">
                                <!-- Jawaban Siswa Ini vs Kunci Jawaban -->
                                <div class="text-xs space-y-2 bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-slate-400 font-bold">Jawaban Siswa:</span>
                                            @if(!empty($displayStudentAns))
                                                <span class="font-extrabold px-2 py-0.5 rounded-lg text-xs {{ $isCorrect ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' }}">
                                                    {{ $displayStudentAns }}
                                                </span>
                                            @else
                                                <span class="text-rose-500 italic font-semibold ml-1">(Tidak diisi)</span>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="text-slate-400 font-bold">Kunci Jawaban:</span>
                                            <span class="font-extrabold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200 text-xs">
                                                {{ $displayCorrectAns }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                @if(isset($itemAnalysis[$qId]) && empty($itemAnalysis[$qId]['is_essay']))
                                    @php
                                        $qStat = $itemAnalysis[$qId];
                                        $totalP = $overallAnalysis['total_participants'] ?? 1;
                                    @endphp
                                    <!-- Card Analisis Butir Soal & Distribusi Opsi Jawaban -->
                                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-black text-slate-700 flex items-center gap-1.5">
                                                    <i class="fa-solid fa-chart-pie text-pesantren-primary"></i>
                                                    <span>Statistik Daya Serap & Kesukaran:</span>
                                                </span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-black border {{ $qStat['difficulty_class'] }}">
                                                    {{ $qStat['difficulty'] }}
                                                </span>
                                            </div>
                                            <div class="text-[11px] font-bold text-slate-500 flex items-center gap-3">
                                                <span class="text-emerald-700"><i class="fa-solid fa-check text-emerald-500 mr-1"></i>{{ $qStat['correct_count'] }} Benar ({{ $qStat['percent_correct'] }}%)</span>
                                                <span class="text-rose-600"><i class="fa-solid fa-xmark text-rose-500 mr-1"></i>{{ $qStat['wrong_count'] }} Salah ({{ $qStat['percent_wrong'] }}%)</span>
                                            </div>
                                        </div>

                                        <!-- Progress Bar Persentase Benar vs Salah -->
                                        <div class="space-y-1">
                                            <div class="w-full h-3 bg-slate-200 rounded-full overflow-hidden flex shadow-inner">
                                                <div class="bg-gradient-to-r from-emerald-500 to-teal-500 h-full transition-all duration-500" style="width: {{ $qStat['percent_correct'] }}%" title="{{ $qStat['percent_correct'] }}% Siswa Menjawab Benar"></div>
                                                <div class="bg-gradient-to-r from-rose-400 to-rose-600 h-full transition-all duration-500" style="width: {{ $qStat['percent_wrong'] }}%" title="{{ $qStat['percent_wrong'] }}% Siswa Menjawab Salah / Kosong"></div>
                                            </div>
                                            <div class="flex justify-between text-[10px] text-slate-400 font-semibold px-0.5">
                                                <span>{{ $qStat['percent_correct'] }}% Benar</span>
                                                <span>{{ $qStat['percent_wrong'] }}% Salah / Tidak Dijawab</span>
                                            </div>
                                        </div>

                                        <!-- Breakdown Pilihan Jawaban A, B, C, D (E) -->
                                        <div>
                                            <div class="text-[11px] font-bold text-slate-600 mb-2 flex items-center justify-between">
                                                <span class="flex items-center gap-1">
                                                    <i class="fa-solid fa-list-check text-pesantren-gold"></i>
                                                    <span>Distribusi Pilihan Seluruh Siswa:</span>
                                                </span>
                                                @if(!empty($qStat['top_distractor']) && $qStat['top_distractor_count'] > 0)
                                                    <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                                        <i class="fa-solid fa-triangle-exclamation mr-1 text-amber-600"></i>Pengecoh Terkuat: Opsi {{ $qStat['top_distractor'] }} ({{ $qStat['top_distractor_count'] }} siswa)
                                                    </span>
                                                @endif
                                            </div>

                                            @php
                                                $keysToDisplay = ['A', 'B', 'C', 'D'];
                                                if (!empty($qStat['options_map']['E']) || !empty($qStat['option_counts']['E'])) {
                                                    $keysToDisplay[] = 'E';
                                                }
                                                $gridCols = count($keysToDisplay) >= 5 ? 'grid-cols-1 sm:grid-cols-2 md:grid-cols-5' : 'grid-cols-1 sm:grid-cols-2 md:grid-cols-4';
                                            @endphp

                                            <div class="grid {{ $gridCols }} gap-2">
                                                @foreach($keysToDisplay as $optKey)
                                                    @php
                                                        $count = $qStat['option_counts'][$optKey] ?? 0;
                                                        $pct = $totalP > 0 ? round(($count / $totalP) * 100, 1) : 0;
                                                        $isCorrectKey = ($optKey === $qStat['correct_answer']);
                                                        $isTopDistractor = (!$isCorrectKey && !empty($qStat['top_distractor']) && $optKey === $qStat['top_distractor'] && $count > 0);
                                                        $isChosenByThisStudent = ($studentSelectedLetter !== null && $studentSelectedLetter === $optKey);
                                                        $optText = $qStat['options_map'][$optKey] ?? ($optionsMap[$optKey] ?? null);
                                                    @endphp
                                                    <div class="p-2.5 rounded-xl border text-xs transition relative {{ $isChosenByThisStudent ? 'ring-2 ring-blue-500 bg-blue-50/40 shadow-xs' : '' }} {{ $isCorrectKey ? 'bg-emerald-50/80 border-emerald-300' : ($isTopDistractor ? 'bg-amber-50/60 border-amber-300' : 'bg-white border-slate-200') }}">
                                                        <div class="flex items-center justify-between mb-1">
                                                            <div class="flex items-center gap-1.5">
                                                                <span class="w-5 h-5 rounded-full flex items-center justify-center font-black text-[10px] {{ $isCorrectKey ? 'bg-emerald-600 text-white' : ($isTopDistractor ? 'bg-amber-500 text-white' : ($isChosenByThisStudent ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-700')) }}">
                                                                    {{ $optKey }}
                                                                </span>
                                                                <span class="font-black text-slate-700 text-xs">{{ $count }} <span class="font-normal text-[10px] text-slate-500">siswa</span></span>
                                                            </div>
                                                            <span class="font-extrabold text-[10px] {{ $isCorrectKey ? 'text-emerald-700' : ($isChosenByThisStudent ? 'text-blue-700' : 'text-slate-500') }}">
                                                                {{ $pct }}%
                                                            </span>
                                                        </div>

                                                        <!-- Mini Bar untuk Opsi -->
                                                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mb-1.5">
                                                            <div class="h-full {{ $isCorrectKey ? 'bg-emerald-500' : ($isTopDistractor ? 'bg-amber-400' : ($isChosenByThisStudent ? 'bg-blue-500' : 'bg-slate-400')) }}" style="width: {{ $pct }}%"></div>
                                                        </div>

                                                        @if(!empty($optText))
                                                            <div class="text-[11px] text-slate-600 truncate font-medium" title="{{ $optText }}">
                                                                {{ $optText }}
                                                            </div>
                                                        @endif

                                                        <!-- Badges Status Opsi -->
                                                        <div class="mt-1.5 flex flex-wrap gap-1">
                                                            @if($isCorrectKey)
                                                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800">
                                                                    <i class="fa-solid fa-check text-[8px]"></i> Kunci
                                                                </span>
                                                            @endif
                                                            @if($isTopDistractor)
                                                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800">
                                                                    <i class="fa-solid fa-bullseye text-[8px]"></i> Pengecoh
                                                                </span>
                                                            @endif
                                                            @if($isChosenByThisStudent)
                                                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[9px] font-black bg-blue-100 text-blue-800 border border-blue-300 shadow-2xs">
                                                                    <i class="fa-solid fa-user-check text-[8px]"></i> Dipilih Siswa Ini
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                    </div>
                @endforeach
            </div>

            <!-- Tombol Aksi Bawah -->
            @if($hasEssayQuestions)
                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 flex flex-col sm:flex-row justify-between items-center gap-3">
                    <span class="text-xs text-slate-600 font-medium">
                        <i class="fa-solid fa-circle-info text-pesantren-primary mr-1"></i>
                        Anda dapat mengubah nilai essay beberapa butir soal sekaligus, lalu tekan tombol di samping.
                    </span>
                    <button type="submit" id="btn-save-all-bottom" class="w-full sm:w-auto px-6 py-2.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-black rounded-xl text-xs transition shadow-md flex items-center justify-center gap-2 hover:scale-102">
                        <i class="fa-solid fa-check-double text-pesantren-gold"></i>
                        <span>Simpan Semua Perubahan Nilai</span>
                    </button>
                </div>
            @endif

        </div>
    </form>

    <!-- Tombol Kembali -->
    <div class="text-center pt-2">
        <a href="{{ route('exams.results', $attempt->exam_id) }}" class="px-8 py-3 bg-slate-700 hover:bg-slate-800 text-white font-extrabold rounded-2xl text-xs transition shadow-lg inline-flex items-center gap-2 hover:scale-105">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Rekap Nilai</span>
        </a>
    </div>

</div>

<!-- Modal Zoom Gambar Soal Guru -->
<div id="teacher-image-zoom-modal"
     onclick="if (event.target === this) closeTeacherImageZoomModal()"
     class="hidden fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-3">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 id="teacher-image-zoom-title" class="text-sm font-extrabold text-pesantren-charcoal flex items-center gap-2">
                <i class="fa-regular fa-image text-pesantren-primary"></i>
                <span>Pratinjau Gambar Soal</span>
            </h3>
            <button type="button" onclick="closeTeacherImageZoomModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <div class="flex items-center justify-center bg-slate-50 rounded-2xl p-3 border border-slate-200/80 max-h-[78vh] overflow-auto">
            <img id="teacher-image-zoom-target" src="" alt="Perbesaran Gambar Soal" class="max-h-[72vh] max-w-full object-contain rounded-xl">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openTeacherImageZoomModal(imageUrl, titleText) {
        const modal = document.getElementById('teacher-image-zoom-modal');
        const img = document.getElementById('teacher-image-zoom-target');
        const title = document.getElementById('teacher-image-zoom-title');
        if (!modal || !img) return;
        img.src = imageUrl;
        if (title && titleText) {
            title.querySelector('span').textContent = titleText;
        }
        modal.classList.remove('hidden');
    }

    function closeTeacherImageZoomModal() {
        const modal = document.getElementById('teacher-image-zoom-modal');
        const img = document.getElementById('teacher-image-zoom-target');
        if (modal) modal.classList.add('hidden');
        if (img) img.src = '';
    }

    const updateUrl = "{{ route('teacher.exams.update_essay', $attempt->id) }}";
    const csrfToken = "{{ csrf_token() }}";

    {{-- Toggle filter kartu soal essay yang memerlukan pengecekan manual (skor 0 atau 75) --}}
    function toggleNeedsCheckFilter() {
        const btn = document.getElementById('btn-filter-needs-check');
        if (!btn) return;

        const isActive = btn.getAttribute('data-active') === 'true';
        const nextState = !isActive;
        btn.setAttribute('data-active', nextState ? 'true' : 'false');

        document.querySelectorAll('.question-card').forEach(card => {
            if (nextState) {
                const needsCheck = card.getAttribute('data-needs-check') === '1';
                card.classList.toggle('hidden', !needsCheck);
            } else {
                card.classList.remove('hidden');
            }
        });

        if (nextState) {
            btn.classList.remove('bg-amber-50', 'text-amber-800', 'border-amber-300');
            btn.classList.add('bg-amber-500', 'text-white', 'border-amber-600');
        } else {
            btn.classList.remove('bg-amber-500', 'text-white', 'border-amber-600');
            btn.classList.add('bg-amber-50', 'text-amber-800', 'border-amber-300');
        }
    }

    /**
     * Menyimpan nilai satuan per butir soal essay via AJAX.
     */
    function saveSingleEssayScore(questionId) {
        const scoreInput = document.getElementById(`score_${questionId}`);
        const noteInput = document.getElementById(`note_${questionId}`);
        const saveBtn = document.getElementById(`btn-save-${questionId}`);

        if (!scoreInput) return;

        const scoreVal = parseInt(scoreInput.value, 10);
        if (isNaN(scoreVal) || scoreVal < 0 || scoreVal > 100) {
            Swal.fire({
                icon: 'warning',
                title: 'Nilai Tidak Valid',
                text: 'Harap masukkan nilai essay berupa angka antara 0 hingga 100.',
                confirmButtonColor: '#174D3A'
            });
            return;
        }

        const originalBtnHtml = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Menyimpan...</span>';

        fetch(updateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                question_id: questionId,
                score: scoreVal,
                teacher_note: noteInput ? noteInput.value : ''
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Gagal memperbarui nilai.');
            }
            return response.json();
        })
        .then(data => {
            // Perbarui tampilan skor akhir di header secara dinamis
            if (data.new_attempt_score !== undefined) {
                const headerScore = document.getElementById('header-final-score');
                if (headerScore) {
                    headerScore.textContent = data.new_attempt_score;
                }
            }
            if (data.new_essay_score !== undefined) {
                const headerEssay = document.getElementById('header-essay-score');
                if (headerEssay) {
                    headerEssay.textContent = data.new_essay_score;
                }
            }

            // Tampilkan badge "Disesuaikan Guru"
            const overrideBadge = document.getElementById(`override-badge-${questionId}`);
            if (overrideBadge) {
                overrideBadge.classList.remove('hidden');
            }

            Swal.fire({
                icon: 'success',
                title: 'Nilai Berhasil Disimpan!',
                text: `Nilai essay berhasil diperbarui menjadi ${scoreVal}. Nilai akhir ujian saat ini: ${data.new_attempt_score}`,
                confirmButtonColor: '#174D3A',
                timer: 2000,
                timerProgressBar: true
            });
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                text: 'Gagal menyimpan nilai essay. Silakan periksa koneksi atau coba lagi.',
                confirmButtonColor: '#174D3A'
            });
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalBtnHtml;
        });
    }

    /**
     * Handler submit form massal untuk semua essay via AJAX.
     */
    document.addEventListener('DOMContentLoaded', function () {
        const bulkForm = document.getElementById('bulk-essay-form');
        if (!bulkForm) return;

        bulkForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(bulkForm);
            const btnSubmit = document.getElementById('btn-save-all-bottom');
            const originalHtml = btnSubmit ? btnSubmit.innerHTML : '';

            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Menyimpan Semua Nilai...</span>';
            }

            fetch(bulkForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Gagal memperbarui nilai massal.');
                }
                return response.json();
            })
            .then(data => {
                if (data.new_attempt_score !== undefined) {
                    const headerScore = document.getElementById('header-final-score');
                    if (headerScore) {
                        headerScore.textContent = data.new_attempt_score;
                    }
                }
                if (data.new_essay_score !== undefined) {
                    const headerEssay = document.getElementById('header-essay-score');
                    if (headerEssay) {
                        headerEssay.textContent = data.new_essay_score;
                    }
                }

                // Tampilkan semua badge override
                document.querySelectorAll('[id^="override-badge-"]').forEach(badge => {
                    badge.classList.remove('hidden');
                });

                Swal.fire({
                    icon: 'success',
                    title: 'Semua Nilai Essay Disimpan!',
                    text: `Seluruh penilaian essay telah diperbarui. Nilai akhir ujian saat ini: ${data.new_attempt_score}`,
                    confirmButtonColor: '#174D3A'
                });
            })
            .catch(error => {
                console.error('Error:', error);
                // Fallback submit biasa jika AJAX gagal
                bulkForm.submit();
            })
            .finally(() => {
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = originalHtml;
                }
            });
        });

        // ==========================================================
        // HANDLER PENETAPAN KEPUTUSAN STATUS EVALUASI GURU
        // ==========================================================
        const statusForm = document.getElementById('form-teacher-status');
        if (statusForm) {
            const statusRadios = statusForm.querySelectorAll('input[name="teacher_status"]');
            const statusLabels = statusForm.querySelectorAll('.status-option');

            const statusClassMap = {
                'Sah / Valid': { border: 'border-emerald-600', bg: 'bg-emerald-50/50', badge: 'bg-emerald-100 text-emerald-800 border-emerald-200', icon: 'fa-circle-check text-emerald-600' },
                'Perlu Review': { border: 'border-amber-500', bg: 'bg-amber-50/50', badge: 'bg-amber-100 text-amber-800 border-amber-200', icon: 'fa-triangle-exclamation text-amber-600' },
                'Remedial / Ujian Ulang': { border: 'border-blue-600', bg: 'bg-blue-50/50', badge: 'bg-blue-100 text-blue-800 border-blue-200', icon: 'fa-rotate-right text-blue-600' },
                'Diskualifikasi': { border: 'border-rose-600', bg: 'bg-rose-50/50', badge: 'bg-rose-100 text-rose-800 border-rose-200', icon: 'fa-ban text-rose-600' }
            };

            statusRadios.forEach(radio => {
                radio.addEventListener('change', function () {
                    statusLabels.forEach(lbl => {
                        lbl.classList.remove('border-emerald-600', 'bg-emerald-50/50', 'border-amber-500', 'bg-amber-50/50', 'border-blue-600', 'bg-blue-50/50', 'border-rose-600', 'bg-rose-50/50', 'shadow-xs');
                        lbl.classList.add('border-slate-200');
                    });
                    const parentLabel = radio.closest('.status-option');
                    if (parentLabel && statusClassMap[radio.value]) {
                        parentLabel.classList.remove('border-slate-200');
                        parentLabel.classList.add(statusClassMap[radio.value].border, statusClassMap[radio.value].bg, 'shadow-xs');
                    }
                });
            });

            statusForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const btnSave = document.getElementById('btn-save-status');
                const origHtml = btnSave ? btnSave.innerHTML : '';

                if (btnSave) {
                    btnSave.disabled = true;
                    btnSave.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Menyimpan Keputusan...</span>';
                }

                const formData = new FormData(statusForm);

                fetch(statusForm.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Gagal menyimpan keputusan status.');
                    }
                    return res.json();
                })
                .then(data => {
                    const badgeEl = document.getElementById('current-status-badge');
                    const textEl = document.getElementById('current-status-text');
                    const iconEl = document.getElementById('current-status-icon');

                    const meta = statusClassMap[data.teacher_status] || { badge: 'bg-slate-100 text-slate-800 border-slate-200', icon: 'fa-circle-info text-slate-600' };

                    if (badgeEl) {
                        badgeEl.className = `px-3.5 py-1.5 rounded-full text-xs font-black border inline-flex items-center gap-1.5 shadow-2xs ${meta.badge}`;
                    }
                    if (textEl) {
                        textEl.textContent = data.teacher_status;
                    }
                    if (iconEl) {
                        iconEl.className = `fa-solid ${meta.icon}`;
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Berhasil Ditetapkan!',
                            html: `<div style="font-size: 13px; color: #475569;">Keputusan status evaluasi siswa telah ditetapkan menjadi: <strong style="color: #174D3A;">${data.teacher_status}</strong>.<br><span style="font-size: 11px; color: #64748b; margin-top: 6px; display: block;">Perubahan ini telah tersinkronisasi ke Rekap Nilai dan Cetak PDF.</span></div>`,
                            confirmButtonColor: '#174D3A'
                        });
                    }
                })
                .catch(err => {
                    console.error('Error update status:', err);
                    statusForm.submit();
                })
                .finally(() => {
                    if (btnSave) {
                        btnSave.disabled = false;
                        btnSave.innerHTML = origHtml;
                    }
                });
            });
        }
    });
</script>
@endpush