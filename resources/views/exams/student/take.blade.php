@extends('layouts.app')

@section('title', 'Pengerjaan Ujian')

@push('styles')
<style>
    .nav-answered {
        background-color: #DCE8DF !important;
        color: #174D3A !important;
        border-color: #174D3A !important;
        font-weight: 800 !important;
    }

    .nav-ragu {
        background-color: #f59e0b !important;
        color: #ffffff !important;
        border-color: #d97706 !important;
        font-weight: 800 !important;
    }

    /* Responsif halaman ujian siswa */
    @media (max-width: 1023px) {
        #timer-box {
            position: fixed;
            right: max(0.75rem, env(safe-area-inset-right));
            bottom: max(0.75rem, env(safe-area-inset-bottom));
            z-index: 45;
            pointer-events: none;
            padding: 0.45rem 0.8rem;
            gap: 0.6rem;
            border-radius: 1rem;
            box-shadow: 0 10px 25px -5px rgba(23, 77, 58, 0.35);
        }
        #timer-box #timer {
            font-size: 1.05rem;
        }
        #timer-box #timer-label {
            font-size: 9px;
        }
        #exam-form {
            padding-bottom: 5rem;
        }
    }
    @media (max-width: 640px) {
        .question-card {
            padding: 1.15rem;
            border-radius: 1.25rem;
        }
        .question-card .option-label {
            min-height: 48px;
            padding: 0.85rem;
        }
        .question-card .option-label > div {
            min-width: 0;
            overflow-wrap: anywhere;
        }
    }
</style>
@endpush

@section('content')
<div class="max-w-6xl mx-auto space-y-6 relative min-w-0">

    <div id="warning-tab-modal"
         class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 text-center space-y-4 border-2 border-rose-500 shadow-2xl">
            <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto text-3xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="text-xl font-extrabold text-slate-800">Peringatan Integritas Ujian!</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Anda terdeteksi meninggalkan tab ujian atau membuka aplikasi lain. Kejadian ini dicatat otomatis secara real-time ke sistem pengawas guru!
                <span class="block mt-2 font-black text-rose-700 bg-rose-50 p-2.5 rounded-xl border border-rose-200">
                    Total Pelanggaran Terdeteksi: <span id="violation-count-display">1</span> kali
                </span>
            </p>
            <button type="button" onclick="closeWarningModal()"
                    class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs rounded-2xl transition shadow-md">
                Saya Mengerti & Lanjutkan Ujian
            </button>
        </div>
    </div>

    <form id="exam-form" action="{{ route('student.exams.submit', $exam->id) }}" method="POST">
        @csrf
        <input type="hidden" name="violation_count" id="violation_count" value="{{ (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0) }}">
        <input type="hidden" name="tab_switches_count" id="tab_switches_count" value="{{ (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0) }}">
        <input type="hidden" name="activity_log" id="activity_log" value="[]">

        <div class="bg-white/95 rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div class="min-w-0">
                <h1 class="text-lg sm:text-xl font-extrabold text-pesantren-charcoal font-serif break-words">{{ $exam->title }}</h1>
                <div class="flex items-center gap-3 mt-1.5 flex-wrap">
                    <p class="text-xs text-slate-500">
                        Mata Pelajaran: <strong class="text-pesantren-primary">{{ $exam->subject }}</strong> | Total Soal: {{ $exam->questions->count() }}
                    </p>
                    <span class="text-slate-300">|</span>
                    <div id="autosave-status" class="text-xs font-bold text-slate-500 flex items-center gap-1.5 transition-all">
                        <i class="fa-solid fa-cloud text-slate-400"></i>
                        <span>Auto-Save Aktif</span>
                    </div>
                </div>
            </div>
            <div id="timer-box" class="bg-rose-50 border border-rose-200 rounded-2xl px-5 py-2.5 flex items-center gap-3 transition-all duration-300 shadow-sm">
                <i id="timer-icon" class="fa-solid fa-hourglass-half text-rose-600 text-xl"></i>
                <div>
                    <div id="timer-label" class="text-[10px] font-extrabold text-rose-600 uppercase tracking-wider">Durasi Pengerjaan</div>
                    <div id="timer" class="text-xl font-black font-mono text-rose-700 tracking-wider">--:--</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6 order-2 lg:order-none min-w-0">
                @forelse($exam->questions as $index => $question)
                    @php
                        $qType = strtolower(trim((string)$question->type));
                        $isEssay = method_exists($question, 'isEssay') 
                            ? $question->isEssay() 
                            : (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

                        $rawOptions = $question->options;
                        if (is_string($rawOptions)) {
                            $decoded = json_decode($rawOptions, true);
                            $rawOptions = is_array($decoded) ? $decoded : [];
                        }
                        if (!is_array($rawOptions)) { $rawOptions = []; }

                        $opts = [];
                        $keys = ['A', 'B', 'C', 'D', 'E'];
                        foreach ($keys as $kIdx => $letter) {
                            $val = $rawOptions[$letter] 
                                ?? $rawOptions[strtolower($letter)] 
                                ?? $rawOptions[$kIdx] 
                                ?? $question->{'option_' . strtolower($letter)} 
                                ?? null;

                            if ($val !== null && trim((string)$val) !== '') {
                                $opts[$letter] = (string)$val;
                            }
                        }

                        $savedAnsObj = isset($existingAnswers) ? ($existingAnswers[$question->id] ?? null) : null;
                        $savedAnsVal = $savedAnsObj ? trim((string)$savedAnsObj->answer) : '';
                    @endphp

                    <div class="question-card bg-white/95 rounded-3xl border border-slate-200/80 p-6 md:p-8 shadow-sm space-y-6 {{ $index === 0 ? '' : 'hidden' }}"
                         id="question-card-{{ $index }}">

                        <div class="flex flex-wrap justify-between items-center gap-2 pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="bg-pesantren-sage text-pesantren-primary text-xs font-black px-3.5 py-1.5 rounded-xl">Soal No. {{ $index + 1 }}</span>
                                <span class="text-[10px] font-bold px-2.5 py-1 rounded-lg border {{ $isEssay ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-blue-50 text-blue-800 border-blue-200' }}">
                                    {{ $isEssay ? 'ESSAY MAKNA' : 'PILIHAN GANDA' }}
                                </span>
                            </div>
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-amber-600">
                                <input type="checkbox" id="ragu-checkbox-{{ $index }}" class="rounded text-amber-500 focus:ring-amber-400" onchange="toggleRagu({{ $index }})">
                                <span><i class="fa-solid fa-flag"></i> Ragu-ragu</span>
                            </label>
                        </div>

                        <div class="text-pesantren-charcoal text-base leading-relaxed font-bold break-words">
                            {!! nl2br(e(preg_replace('/\s+[0-9]+\.?$/u', '', trim($question->question ?? ($question->question_text ?? ''))))) !!}
                        </div>

                        @if($question->image)
                            @php
                                $qImageUrl = $question->image_url ?? asset('storage/' . ltrim((string) $question->image, '/'));
                            @endphp
                            <div class="pt-1">
                                <button type="button"
                                        onclick="openImageZoomModal({{ \Illuminate\Support\Js::from($qImageUrl) }}, {{ \Illuminate\Support\Js::from('Gambar Soal No. ' . ($index + 1)) }})"
                                        class="group inline-flex flex-col items-start gap-1.5 text-left focus:outline-none"
                                        title="Klik untuk memperbesar gambar">
                                    <img src="{{ $qImageUrl }}"
                                         alt="Gambar Pendukung Soal No. {{ $index + 1 }}"
                                         class="max-h-72 rounded-xl max-w-full h-auto border border-slate-200 object-contain bg-white p-1.5 shadow-xs group-hover:border-pesantren-primary transition">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-pesantren-primary bg-pesantren-sage/50 px-2.5 py-1 rounded-lg border border-pesantren-primary/20">
                                        <i class="fa-solid fa-magnifying-glass-plus"></i>
                                        <span>Klik gambar untuk memperbesar</span>
                                    </span>
                                </button>
                            </div>
                        @endif

                        <div class="space-y-3 pt-2">
                            @if($isEssay)
                                <div>
                                    <label class="block text-xs font-extrabold text-slate-500 uppercase tracking-wider mb-2">Tuliskan Jawaban Essay Anda:</label>
                                    <textarea name="answers[{{ $question->id }}]" rows="5" placeholder="Ketikkan jawaban essay Anda..."
                                              oninput="markAnswered({{ $index }}, this.value, {{ $question->id }})"
                                              onblur="saveAnswerAjax({{ $question->id }}, this.value)"
                                              onchange="saveAnswerAjax({{ $question->id }}, this.value)"
                                              class="w-full text-base sm:text-xs p-4 rounded-2xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50/50 leading-relaxed font-medium">{{ $savedAnsVal }}</textarea>
                                </div>
                            @else
                                @php
                                    $displayLetters = ['A', 'B', 'C', 'D', 'E'];
                                    $hasShuffledOptions = !empty($optionOrderMap[$question->id]) && is_array($optionOrderMap[$question->id]);
                                    $orderedKeys = $hasShuffledOptions ? $optionOrderMap[$question->id] : array_keys($opts);
                                @endphp

                                @if(!empty($opts))
                                    @foreach($orderedKeys as $dIdx => $origKey)
                                        @if(isset($opts[$origKey]))
                                            @php
                                                $displayLetter = $displayLetters[$dIdx] ?? $origKey;
                                                $optionText = $opts[$origKey];
                                                $isChecked = ($savedAnsVal !== '' && mb_strtoupper($savedAnsVal) === mb_strtoupper((string)$origKey));
                                            @endphp
                                            <label class="option-label flex items-start gap-3 p-4 rounded-2xl border {{ $isChecked ? 'border-pesantren-primary bg-pesantren-sage/20' : 'border-slate-200 hover:border-pesantren-gold hover:bg-pesantren-ivory/50' }} transition cursor-pointer">
                                                <!-- Nilai value mengirimkan $origKey (kunci asli) agar pencocokan kunci jawaban MCQ akurat 100% -->
                                                <input type="radio" 
                                                       name="answers[{{ $question->id }}]" 
                                                       value="{{ $origKey }}" 
                                                       {{ $isChecked ? 'checked' : '' }}
                                                       class="mt-1 text-pesantren-primary focus:ring-pesantren-primary" 
                                                       onchange="selectOption({{ $index }}, {{ $question->id }}, '{{ $origKey }}')">
                                                <div class="text-sm sm:text-xs font-bold text-slate-700 min-w-0 break-words">
                                                    <span class="mr-1 text-pesantren-primary font-black">{{ $displayLetter }}.</span>
                                                    {{ $optionText }}
                                                </div>
                                            </label>
                                        @endif
                                    @endforeach
                                @else
                                    @foreach(['A', 'B', 'C', 'D'] as $fallbackKey)
                                        @php
                                            $isChecked = ($savedAnsVal !== '' && mb_strtoupper($savedAnsVal) === mb_strtoupper((string)$fallbackKey));
                                        @endphp
                                        <label class="option-label flex items-start gap-3 p-4 rounded-2xl border {{ $isChecked ? 'border-pesantren-primary bg-pesantren-sage/20' : 'border-slate-200 hover:border-pesantren-gold hover:bg-pesantren-ivory/50' }} transition cursor-pointer">
                                            <input type="radio" 
                                                   name="answers[{{ $question->id }}]" 
                                                   value="{{ $fallbackKey }}" 
                                                   {{ $isChecked ? 'checked' : '' }}
                                                   class="mt-1 text-pesantren-primary focus:ring-pesantren-primary" 
                                                   onchange="selectOption({{ $index }}, {{ $question->id }}, '{{ $fallbackKey }}')">
                                            <div class="text-sm sm:text-xs font-bold text-slate-700 min-w-0 break-words">
                                                <span class="mr-1 text-pesantren-primary font-black">{{ $fallbackKey }}.</span> Pilihan {{ $fallbackKey }}
                                            </div>
                                        </label>
                                    @endforeach
                                @endif
                            @endif
                        </div>

                        <div class="flex flex-wrap justify-between items-center gap-3 pt-4 border-t border-slate-100">
                            <button type="button" onclick="prevQuestion({{ $index }})" class="min-h-[44px] px-4 sm:px-5 py-2.5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold transition {{ $index === 0 ? 'invisible' : '' }}">
                                <i class="fa-solid fa-arrow-left"></i> Sebelumnya
                            </button>
                            @if($index < $exam->questions->count() - 1)
                                <button type="button" onclick="nextQuestion({{ $index }})" class="min-h-[44px] px-5 sm:px-6 py-2.5 rounded-2xl bg-pesantren-primary hover:bg-emerald-900 text-white text-xs font-extrabold transition shadow-md">
                                    Selanjutnya <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            @else
                                <button type="button" onclick="confirmSubmitExam()" class="min-h-[44px] px-5 sm:px-6 py-2.5 rounded-2xl bg-pesantren-gold hover:bg-yellow-600 text-pesantren-primary font-black text-xs transition shadow-md flex items-center gap-2">
                                    <i class="fa-solid fa-check"></i> <span>Selesai & Kumpulkan</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center text-slate-400">Belum ada soal pada ujian ini.</div>
                @endforelse
            </div>

            <div class="lg:col-span-1 order-first lg:order-none min-w-0">
                <div class="bg-white/95 rounded-3xl border border-slate-200/80 p-5 shadow-sm space-y-4 lg:sticky lg:top-6">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <h2 class="font-extrabold text-pesantren-charcoal text-sm flex items-center gap-2 font-serif">
                            <i class="fa-solid fa-border-all text-pesantren-primary"></i>
                            <span>Navigasi Soal</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold text-slate-400 bg-slate-100 px-2.5 py-0.5 rounded-full whitespace-nowrap">
                                {{ $exam->questions->count() }} Soal
                            </span>
                            <button type="button" id="exam-nav-toggle" onclick="toggleExamNav()"
                                    class="lg:hidden inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3 rounded-xl border border-slate-200 bg-slate-50 text-[11px] font-extrabold text-pesantren-primary"
                                    aria-expanded="false" aria-controls="exam-nav-panel-body">
                                <span id="exam-nav-toggle-text">Buka</span>
                                <i class="fa-solid fa-chevron-down text-[10px]" id="exam-nav-toggle-icon"></i>
                            </button>
                        </div>
                    </div>

                    <div id="exam-nav-panel-body" class="hidden lg:block space-y-4">

                    @php
                        $mcqItems = [];
                        $essayItems = [];
                        
                        // Buat array untuk menyimpan info navigasi per index
                        $questionTypes = []; // index => ['isEssay' => bool, 'questionId' => int]
                        
                        foreach ($exam->questions as $idx => $q) {
                            $isQEssay = method_exists($q, 'isEssay')
                                ? $q->isEssay()
                                : (str_contains(strtolower($q->type), 'essay') || str_contains(strtolower($q->type), 'esai') || str_contains(strtolower($q->type), 'uraian') || str_contains(strtolower($q->type), 'makna'));
                            
                            $qSavedAns = isset($existingAnswers) ? ($existingAnswers[$q->id] ?? null) : null;
                            $isQAnswered = ($qSavedAns && $qSavedAns->answer !== null && trim((string)$qSavedAns->answer) !== '');

                            $itemData = [
                                'index' => $idx,
                                'question' => $q,
                                'isEssay' => $isQEssay,
                                'isAnswered' => $isQAnswered,
                            ];

                            // Simpan info tipe untuk navigasi JavaScript
                            $questionTypes[$idx] = [
                                'isEssay' => $isQEssay,
                                'questionId' => $q->id,
                            ];

                            if ($isQEssay) {
                                $essayItems[] = $itemData;
                            } else {
                                $mcqItems[] = $itemData;
                            }
                        }
                        $hasBothTypes = count($mcqItems) > 0 && count($essayItems) > 0;
                        
                        // Total soal pilihan ganda untuk navigasi antar kategori
                        $totalMcq = count($mcqItems);
                        $totalityQuestions = $exam->questions->count();
                    @endphp

                    <div class="space-y-4 max-h-[55vh] lg:max-h-[calc(100vh-260px)] overflow-y-auto">
                        {{-- Bagian 1: Pilihan Ganda --}}
                        @if(count($mcqItems) > 0)
                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs font-extrabold text-slate-700 tracking-wider px-1.5">
                                    <span class="flex items-center gap-1.5">
                                        <i class="fa-regular fa-circle-check text-emerald-600"></i>
                                        <span>{{ $hasBothTypes ? 'I. PILIHAN GANDA' : 'PILIHAN GANDA' }}</span>
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-400">({{ count($mcqItems) }} Soal)</span>
                                </div>
                                <div class="px-1.5 py-1">
                                    <div class="grid grid-cols-5 gap-2.5">
                                        @foreach($mcqItems as $item)
                                            <button type="button" onclick="jumpToQuestion({{ $item['index'] }})" id="nav-btn-{{ $item['index'] }}"
                                                    class="nav-btn-item relative w-full h-10 rounded-xl border text-xs font-black transition-all flex items-center justify-center {{ $item['isAnswered'] ? 'nav-answered bg-pesantren-sage text-pesantren-primary border-pesantren-primary' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }} {{ $item['index'] === 0 ? 'ring-2 ring-emerald-500 ring-offset-2 scale-105 z-10' : '' }}"
                                                    title="Soal {{ $item['index'] + 1 }} (Pilihan Ganda)">
                                                {{ $item['index'] + 1 }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Bagian 2: Essay / Uraian --}}
                        @if(count($essayItems) > 0)
                            <div class="space-y-2 {{ count($mcqItems) > 0 ? 'pt-3 border-t border-slate-200/80' : '' }}">
                                <div class="flex items-center justify-between text-xs font-extrabold text-slate-700 tracking-wider px-1.5">
                                    <span class="flex items-center gap-1.5">
                                        <i class="fa-solid fa-pen-nib text-pesantren-gold"></i>
                                        <span>{{ $hasBothTypes ? 'II. ESSAY / URAIAN' : 'ESSAY / URAIAN' }}</span>
                                    </span>
                                    <span class="text-[10px] font-bold text-slate-400">({{ count($essayItems) }} Soal)</span>
                                </div>
                                <div class="px-1.5 py-1">
                                    <div class="grid grid-cols-5 gap-2.5">
                                        @foreach($essayItems as $item)
                                            <button type="button" onclick="jumpToQuestion({{ $item['index'] }})" id="nav-btn-{{ $item['index'] }}"
                                                    class="nav-btn-item relative w-full h-10 rounded-xl border text-xs font-black transition-all flex items-center justify-center {{ $item['isAnswered'] ? 'nav-answered bg-pesantren-sage text-pesantren-primary border-pesantren-primary' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-50' }} {{ $item['index'] === 0 ? 'ring-2 ring-emerald-500 ring-offset-2 scale-105 z-10' : '' }}"
                                                    title="Soal {{ $item['index'] + 1 }} (Essay / Uraian)">
                                                <span>{{ $item['index'] + 1 }}</span>
                                                {{-- Penanda visual halus titik emas di sudut kanan atas --}}
                                                <span class="absolute top-1 right-1 w-2 h-2 rounded-full bg-amber-500 ring-1 ring-white" title="Soal Essay / Uraian"></span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Legenda Mini di Bawah Grid --}}
                    <div class="pt-3 border-t border-slate-100 text-[11px] text-slate-500 space-y-2">
                        <div class="font-extrabold text-slate-700 text-[10px] uppercase tracking-wider flex items-center justify-between">
                            <span>Status Soal:</span>
                        </div>
                        <div class="grid grid-cols-2 gap-x-2 gap-y-1.5 text-[11px]">
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded-md border border-slate-200 bg-white inline-block shrink-0 shadow-xs"></span>
                                <span class="truncate">Belum Dijawab</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded-md bg-pesantren-sage border border-pesantren-primary text-pesantren-primary inline-flex items-center justify-center text-[8px] font-black shrink-0"><i class="fa-solid fa-check"></i></span>
                                <span class="truncate">Sudah Dijawab</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded-md ring-2 ring-emerald-500 ring-offset-1 bg-white border border-slate-200 inline-block shrink-0"></span>
                                <span class="truncate">Sedang Dibuka</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-3.5 h-3.5 rounded-md bg-amber-500 border border-amber-600 inline-block shrink-0"></span>
                                <span class="truncate">Ragu-ragu</span>
                            </div>
                            @if(count($essayItems) > 0)
                                <div class="col-span-2 flex items-center gap-1.5 pt-1 border-t border-dashed border-slate-100 mt-0.5">
                                    <span class="w-3.5 h-3.5 rounded-md border border-slate-200 bg-white relative inline-block shrink-0">
                                        <span class="absolute top-0.5 right-0.5 w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    </span>
                                    <span class="truncate text-slate-600"><strong class="text-amber-700 font-bold">Titik Emas:</strong> Soal Essay / Uraian</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <button type="button" onclick="confirmSubmitExam()"
                                class="w-full bg-pesantren-primary hover:bg-emerald-900 text-white text-xs font-black py-3.5 min-h-[44px] rounded-2xl shadow-md transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-paper-plane"></i> <span>Kumpulkan Jawaban</span>
                        </button>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Modal Perbesar Gambar Soal -->
    <div id="image-zoom-modal"
         onclick="if (event.target === this) closeImageZoomModal()"
         class="hidden fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-4xl w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 id="image-zoom-title" class="text-sm font-extrabold text-pesantren-charcoal flex items-center gap-2">
                    <i class="fa-regular fa-image text-pesantren-primary"></i>
                    <span>Pratinjau Gambar Soal</span>
                </h3>
                <button type="button" onclick="closeImageZoomModal()"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
            <div class="flex items-center justify-center bg-slate-50 rounded-2xl p-3 border border-slate-200/80 max-h-[78vh] overflow-auto">
                <img id="image-zoom-target" src="" alt="Perbesaran Gambar Soal" class="max-h-[72vh] max-w-full h-auto object-contain rounded-xl">
            </div>
        </div>
    </div>
</div>

<script>
    function openImageZoomModal(imageUrl, titleText) {
        const modal = document.getElementById('image-zoom-modal');
        const img = document.getElementById('image-zoom-target');
        const title = document.getElementById('image-zoom-title');
        if (!modal || !img) return;
        img.src = imageUrl;
        if (title && titleText) {
            title.querySelector('span').textContent = titleText;
        }
        modal.classList.remove('hidden');
    }

    function closeImageZoomModal() {
        const modal = document.getElementById('image-zoom-modal');
        const img = document.getElementById('image-zoom-target');
        if (modal) modal.classList.add('hidden');
        if (img) img.src = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeImageZoomModal();
        }
    });

    function setExamNavOpen(open) {
        const navBody = document.getElementById('exam-nav-panel-body');
        const navToggle = document.getElementById('exam-nav-toggle');
        const navText = document.getElementById('exam-nav-toggle-text');
        const navIcon = document.getElementById('exam-nav-toggle-icon');
        if (!navBody || !navToggle) return;
        navBody.classList.toggle('hidden', !open);
        navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (navText) navText.textContent = open ? 'Tutup' : 'Buka';
        if (navIcon) navIcon.className = open ? 'fa-solid fa-chevron-up text-[10px]' : 'fa-solid fa-chevron-down text-[10px]';
    }

    function toggleExamNav() {
        const navBody = document.getElementById('exam-nav-panel-body');
        if (!navBody) return;
        setExamNavOpen(navBody.classList.contains('hidden'));
    }

    let currentIndex = 0;
    const totalQuestions = {{ $exam->questions->count() }};
    const totalMcq = {{ $totalMcq ?? 0 }};
    
    // Data tipe soal per index untuk navigasi kategori
    const questionTypes = @json($questionTypes);

    // Helper: dapatkan next index berdasarkan logika kategori
    function getNextMcqIndex(currentIdx) {
        // Cari index essay pertama setelah semua essay
        for (let i = currentIdx + 1; i < totalQuestions; i++) {
            if (!questionTypes[i].isEssay) return i;
        }
        return -1; // tidak ada lagi
    }
    
    function getNextEssayIndex(currentIdx) {
        for (let i = currentIdx + 1; i < totalQuestions; i++) {
            if (questionTypes[i].isEssay) return i;
        }
        return -1;
    }
    
    function getPrevMcqIndex(currentIdx) {
        for (let i = currentIdx - 1; i >= 0; i--) {
            if (!questionTypes[i].isEssay) return i;
        }
        return -1;
    }
    
    function getPrevEssayIndex(currentIdx) {
        for (let i = currentIdx - 1; i >= 0; i--) {
            if (questionTypes[i].isEssay) return i;
        }
        return -1;
    }

    function jumpToQuestion(index) {
        document.querySelectorAll('.question-card').forEach(card => card.classList.add('hidden'));
        const targetCard = document.getElementById(`question-card-${index}`);
        if (targetCard) {
            targetCard.classList.remove('hidden');
            currentIndex = index;
        }
        if (window.innerWidth < 1024) {
            setExamNavOpen(false);
        }

        // Sinkronisasi status aktif tombol navigasi
        document.querySelectorAll('.nav-btn-item').forEach(btn => {
            btn.classList.remove('ring-2', 'ring-emerald-500', 'ring-offset-2', 'scale-105', 'z-10');
        });
        const activeNavBtn = document.getElementById(`nav-btn-${index}`);
        if (activeNavBtn) {
            activeNavBtn.classList.add('ring-2', 'ring-emerald-500', 'ring-offset-2', 'scale-105', 'z-10');
        }
    }

    function nextQuestion(index) {
        const isCurrentEssay = questionTypes[index].isEssay;
        
        if (isCurrentEssay) {
            // Jika saat ini essay, cari essay berikutnya
            const nextIdx = getNextEssayIndex(index);
            if (nextIdx >= 0) return jumpToQuestion(nextIdx);
            // Tidak ada essay lagi, tidak ada next
        } else {
            // Jika saat ini pilihan ganda
            const nextIdx = index + 1;
            if (nextIdx >= totalQuestions) return; // tidak ada next
            
            // Jika next adalah essay (artinya sudah habis semua MCQ)
            if (questionTypes[nextIdx].isEssay) {
                return jumpToQuestion(nextIdx);
            }
            // Kalau masih MCQ, lanjutkan langsung ke MCQ berikutnya
            return jumpToQuestion(nextIdx);
        }
    }

    function prevQuestion(index) {
        const isCurrentEssay = questionTypes[index].isEssay;
        
        if (isCurrentEssay) {
            // Jika saat ini essay, cari essay sebelum ini
            const prevIdx = getPrevEssayIndex(index);
            if (prevIdx >= 0) return jumpToQuestion(prevIdx);
            // Tidak ada essay lagi di sebelah kiri - kembali ke MCQ terakhir
            // MCQ terakhir berada di indeks sebelum essay pertama
            // Cari MCQ terakhir dengan melakukan loop dari kanan ke kiri
            for (let i = index - 1; i >= 0; i--) {
                if (!questionTypes[i].isEssay) {
                    return jumpToQuestion(i);
                }
            }
        } else {
            // Jika saat ini pilihan ganda
            if (index === 0) return; // tidak ada prev
            
            const prevIdx = index - 1;
            // Jika prev adalah MCQ
            if (!questionTypes[prevIdx].isEssay) {
                return jumpToQuestion(prevIdx);
            }
            // Kalau sebelahnya essay (artinya MCQ terakhir), kembali ke MCQ terakhir
            return jumpToQuestion(prevIdx);
        }
    }

    let essayDebounceTimers = {};

    function selectOption(index, questionId, optionKey) {
        const btn = document.getElementById(`nav-btn-${index}`);
        const raguCheckbox = document.getElementById(`ragu-checkbox-${index}`);
        if (btn && (!raguCheckbox || !raguCheckbox.checked)) {
            btn.classList.add('nav-answered', 'bg-pesantren-sage', 'text-pesantren-primary', 'border-pesantren-primary');
            btn.classList.remove('nav-ragu');
        }

        // Update styling active pada kartu opsi
        const card = document.getElementById(`question-card-${index}`);
        if (card) {
            card.querySelectorAll('.option-label').forEach(label => {
                const radio = label.querySelector('input[type="radio"]');
                if (radio && radio.checked) {
                    label.classList.add('border-pesantren-primary', 'bg-pesantren-sage/20');
                    label.classList.remove('border-slate-200');
                } else {
                    label.classList.remove('border-pesantren-primary', 'bg-pesantren-sage/20');
                    label.classList.add('border-slate-200');
                }
            });
        }

        // Auto-save via AJAX segera ke database
        if (questionId && optionKey) {
            saveAnswerAjax(questionId, optionKey);
        }
    }

    function markAnswered(index, value, questionId) {
        const btn = document.getElementById(`nav-btn-${index}`);
        const raguCheckbox = document.getElementById(`ragu-checkbox-${index}`);
        if (btn && (!raguCheckbox || !raguCheckbox.checked)) {
            if (value && value.trim().length > 0) {
                btn.classList.add('nav-answered', 'bg-pesantren-sage', 'text-pesantren-primary', 'border-pesantren-primary');
            } else {
                btn.classList.remove('nav-answered', 'bg-pesantren-sage', 'text-pesantren-primary', 'border-pesantren-primary');
            }
        }

        // Debounce auto-save untuk input teks essay (800ms)
        if (questionId) {
            if (essayDebounceTimers[questionId]) {
                clearTimeout(essayDebounceTimers[questionId]);
            }
            essayDebounceTimers[questionId] = setTimeout(() => {
                saveAnswerAjax(questionId, value);
            }, 800);
        }
    }

    function saveAnswerAjax(questionId, answer) {
        const statusEl = document.getElementById('autosave-status');
        if (statusEl) {
            statusEl.innerHTML = '<span class="text-amber-600 font-bold flex items-center gap-1.5"><i class="fa-solid fa-arrows-rotate fa-spin text-amber-500"></i> <span>Menyimpan...</span></span>';
        }

        fetch("{{ route('student.exams.save_answer', $exam->id) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                question_id: questionId,
                answer: answer
            })
        })
        .then(async response => {
            let data = {};
            try { data = await response.json(); } catch (e) {}
            if (response.status === 403 && data && (data.status === 'blocked' || (data.message || '').toLowerCase().includes('kunci'))) {
                // Blokir terdeteksi dari server - paksa redirect
                window.location.href = (typeof DASHBOARD_URL !== 'undefined') ? DASHBOARD_URL : "{{ route('dashboard') }}";
                return null;
            }
            return data;
        })
        .then(data => {
            if (data === null) return;
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-emerald-700 font-bold flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-600"></i> <span>Tersimpan</span></span>';
                setTimeout(() => {
                    if (statusEl) {
                        statusEl.innerHTML = '<i class="fa-solid fa-cloud text-slate-400"></i> <span>Auto-Save Aktif</span>';
                    }
                }, 2500);
            }
        })
        .catch(err => {
            console.warn('Gagal auto-save jawaban ke server via AJAX:', err);
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-rose-500 font-bold flex items-center gap-1.5"><i class="fa-solid fa-triangle-exclamation"></i> <span>Gagal simpan</span></span>';
            }
        });
    }

    function toggleRagu(index) {
        const btn = document.getElementById(`nav-btn-${index}`);
        const raguCheckbox = document.getElementById(`ragu-checkbox-${index}`);
        if (!btn || !raguCheckbox) return;

        if (raguCheckbox.checked) {
            btn.classList.add('nav-ragu');
            btn.classList.remove('nav-answered');
        } else {
            btn.classList.remove('nav-ragu');
            const card = document.getElementById(`question-card-${index}`);
            const radio = card?.querySelector('input[type="radio"]:checked');
            const textarea = card?.querySelector('textarea');
            if (radio || (textarea && textarea.value.trim().length > 0)) {
                btn.classList.add('nav-answered', 'bg-pesantren-sage', 'text-pesantren-primary', 'border-pesantren-primary');
            }
        }
    }

    let tabSwitchCount = {{ (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0) }};
    let activityLogs = [];
    let isTabActive = true;
    let lastEventTime = 0;

    const DASHBOARD_URL = "{{ route('dashboard') }}";

    function logTabActivity(eventType) {
        const now = Date.now();
        // Debounce / Cooldown 2 detik (2000ms) agar event blur dan visibilitychange tidak mencatat timestamp yang sama dua kali
        if (now - lastEventTime < 2000) return;
        lastEventTime = now;
        tabSwitchCount++;

        activityLogs.push({ timestamp: new Date().toISOString(), event_type: eventType, switch_number: tabSwitchCount });

        const switchInput = document.getElementById('tab_switches_count');
        const violationInput = document.getElementById('violation_count');
        const activityInput = document.getElementById('activity_log');
        const modalDisplay = document.getElementById('violation-count-display');

        if (switchInput) switchInput.value = tabSwitchCount;
        if (violationInput) violationInput.value = tabSwitchCount;
        if (activityInput) activityInput.value = JSON.stringify(activityLogs);
        if (modalDisplay) modalDisplay.textContent = tabSwitchCount;

        document.getElementById('warning-tab-modal').classList.remove('hidden');

        // Pengiriman AJAX / Fetch API ke Backend Secara Real-Time
        fetch("{{ route('student.exams.violation', $exam->id) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                event_type: eventType
            })
        })
        .then(async response => {
            let data = {};
            try { data = await response.json(); } catch (e) {}
            return { ok: response.ok, status: response.status, data };
        })
        .then(({ ok, status, data }) => {
            if (data && typeof data.violation_count !== 'undefined') {
                tabSwitchCount = parseInt(data.violation_count, 10) || tabSwitchCount;
                if (switchInput) switchInput.value = tabSwitchCount;
                if (violationInput) violationInput.value = tabSwitchCount;
                if (modalDisplay) modalDisplay.textContent = tabSwitchCount;
            }

            // Jika server mengembalikan blocked (>=3 pelanggaran) -> kunci & redirect paksa
            if (data && data.status === 'blocked') {
                // Hilangkan modal peringatan biasa, tampilkan modal blokir permanen
                const warningModal = document.getElementById('warning-tab-modal');
                if (warningModal) {
                    const msgEl = warningModal.querySelector('p.text-xs');
                    const titleEl = warningModal.querySelector('h3');
                    const btn = warningModal.querySelector('button');
                    if (titleEl) titleEl.textContent = 'UJIAN DIKUNCI!';
                    if (msgEl) msgEl.innerHTML = '<span class="font-black text-rose-700">Sesi ujian Anda telah DIKUNCI karena melanggar batas maksimal 3 kali berpindah tab/keluar jendela. Anda tidak dapat melanjutkan ujian.</span>';
                    if (btn) {
                        btn.textContent = 'Kembali ke Dashboard';
                        btn.onclick = function() { window.location.href = DASHBOARD_URL; };
                    }
                    warningModal.classList.remove('hidden');
                }
                // Nonaktifkan semua input & tombol submit
                document.querySelectorAll('#exam-form input, #exam-form textarea, #exam-form button').forEach(el => {
                    if (el.id !== 'warning-tab-modal') el.disabled = true;
                });
                // Paksa redirect setelah 2 detik
                setTimeout(() => { window.location.href = DASHBOARD_URL; }, 2000);
                return;
            }

            // Jika warning (1-2 pelanggaran), tampilkan pesan peringatan bertingkat
            if (data && (data.status === 'warning' || data.level === 'warning')) {
                const warningModal = document.getElementById('warning-tab-modal');
                if (warningModal) {
                    const msgEl = warningModal.querySelector('p.text-xs');
                    const titleEl = warningModal.querySelector('h3');
                    if (titleEl) titleEl.textContent = 'Peringatan Integritas Ujian!';
                    if (msgEl) {
                        msgEl.innerHTML = `
                            <span class="block text-rose-700 font-bold mb-2">Anda terdeteksi meninggalkan tab ujian atau membuka aplikasi lain.</span>
                            <span class="block font-black text-rose-700 bg-rose-50 p-2.5 rounded-xl border border-rose-200">
                                Pelanggaran: ${data.violation_count || tabSwitchCount} / 3
                            </span>
                            <span class="block mt-2 text-rose-600 font-semibold">Sisa kesempatan: ${data.remaining ?? (3 - (data.violation_count || tabSwitchCount))} kali lagi. Satu pelanggaran lagi akan mengunci ujian!</span>
                        `;
                    }
                    warningModal.classList.remove('hidden');
                }
            }
        })
        .catch(err => {
            console.warn('Gagal mencatat pelanggaran ke server via AJAX:', err);
        });
    }

    function closeWarningModal() { document.getElementById('warning-tab-modal').classList.add('hidden'); }

    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            isTabActive = false;
            logTabActivity('Tab Inactive');
        } else {
            isTabActive = true;
        }
    });

    window.addEventListener('blur', function() {
        if (isTabActive) {
            logTabActivity('Window Blur');
        }
    });

    // ========================================================
    // COUNTDOWN TIMER REAL-TIME & AUTO-SUBMIT PENGERJAAN UJIAN
    // ========================================================
    (function() {
        const timerElement = document.getElementById('timer');
        const timerBox = document.getElementById('timer-box');
        const timerIcon = document.getElementById('timer-icon');
        const timerLabel = document.getElementById('timer-label');
        const examForm = document.getElementById('exam-form');

        if (!timerElement || !examForm) return;

        // Sisa detik terhitung dari server (Presisi & Tahan Refresh)
        const initialSeconds = {{ (int) ($remainingSeconds ?? (($exam->duration_minutes ?? 60) * 60)) }};
        const targetTimestamp = Date.now() + (initialSeconds * 1000);
        let hasAutoSubmitted = false;

        function padZero(num) {
            return String(num).padStart(2, '0');
        }

        function formatDisplayTime(totalSecs) {
            const hours = Math.floor(totalSecs / 3600);
            const minutes = Math.floor((totalSecs % 3600) / 60);
            const seconds = totalSecs % 60;

            if (hours > 0) {
                return `${padZero(hours)}:${padZero(minutes)}:${padZero(seconds)}`;
            }
            return `${padZero(minutes)}:${padZero(seconds)}`;
        }

        function updateCountdown() {
            if (hasAutoSubmitted) return;

            const now = Date.now();
            const secondsLeft = Math.max(0, Math.round((targetTimestamp - now) / 1000));

            timerElement.textContent = formatDisplayTime(secondsLeft);

            // Indikator visual jika sisa waktu <= 5 menit (300 detik)
            if (secondsLeft <= 300) {
                if (timerBox) {
                    timerBox.classList.remove('bg-rose-50', 'border-rose-200');
                    timerBox.classList.add('bg-rose-100', 'border-rose-400');
                }
                if (timerIcon) {
                    timerIcon.className = 'fa-solid fa-triangle-exclamation text-rose-600 text-xl';
                }
                if (timerLabel) {
                    timerLabel.textContent = 'Peringatan: Sisa Waktu Kritis!';
                }
                timerElement.classList.add('text-rose-800');
            }

            // Saat waktu habis (00:00)
            if (secondsLeft <= 0) {
                hasAutoSubmitted = true;
                timerElement.textContent = '00:00';

                // Nonaktifkan proteksi onsubmit atau tombol manual
                examForm.removeAttribute('onsubmit');
                const allSubmitBtns = examForm.querySelectorAll('button');
                allSubmitBtns.forEach(btn => {
                    btn.removeAttribute('onclick');
                    btn.disabled = true;
                });

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Waktu Ujian Telah Habis!',
                        text: 'Waktu pengerjaan telah berakhir. Jawaban Anda otomatis dikumpulkan ke server.',
                        icon: 'warning',
                        iconColor: '#e11d48',
                        customClass: { popup: 'pesantren-swal' },
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    }).then(() => {
                        examForm.submit();
                    });
                    setTimeout(() => { examForm.submit(); }, 2300);
                } else {
                    window.micDialog.alert({
                        type: 'warning',
                        title: 'Waktu Ujian Habis',
                        message: 'Waktu ujian telah habis! Jawaban Anda akan otomatis dikumpulkan ke server.'
                    }).then(() => {
                        examForm.submit();
                    });
                }
            }
        }

        // Jalankan segera dan update setiap detik
        updateCountdown();
        const timerTimerId = setInterval(function() {
            updateCountdown();
            if (hasAutoSubmitted) {
                clearInterval(timerTimerId);
            }
        }, 1000);
    })();

    // ========================================================
    // MODAL KONFIRMASI PENGUMPULAN UJIAN (SWEETALERT2 MODERN)
    // ========================================================
    function getExamSummary() {
        let answered = 0;
        let ragu = 0;
        let unanswered = 0;

        for (let i = 0; i < totalQuestions; i++) {
            const raguCheckbox = document.getElementById(`ragu-checkbox-${i}`);
            const card = document.getElementById(`question-card-${i}`);
            const radio = card ? card.querySelector('input[type="radio"]:checked') : null;
            const textarea = card ? card.querySelector('textarea') : null;
            const hasText = textarea && textarea.value.trim().length > 0;

            const isAnswered = Boolean(radio || hasText);
            const isRagu = Boolean(raguCheckbox && raguCheckbox.checked);

            if (isRagu) {
                ragu++;
            }
            if (isAnswered) {
                answered++;
            } else {
                unanswered++;
            }
        }

        return { answered, ragu, unanswered, total: totalQuestions };
    }

    function confirmSubmitExam() {
        const stats = getExamSummary();

        let alertBoxHtml = '';
        if (stats.unanswered > 0) {
            alertBoxHtml = `
                <div style="background-color: #fffbeb; border: 1px solid #fde68a; border-radius: 1rem; padding: 10px 14px; text-align: left; display: flex; align-items: center; gap: 10px; margin-top: 14px;">
                    <i class="fa-solid fa-triangle-exclamation" style="color: #d97706; font-size: 1.1rem; flex-shrink: 0;"></i>
                    <div style="font-size: 12px; color: #92400e; line-height: 1.4;">
                        <strong>Perhatian:</strong> Masih ada <strong>${stats.unanswered} soal</strong> yang belum Anda jawab!
                    </div>
                </div>
            `;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Konfirmasi Selesai Ujian',
                html: `
                    <div style="font-size: 13px; color: #475569; text-align: center;">
                        <p style="margin-bottom: 14px; font-weight: 500;">
                            Apakah Anda yakin ingin menyelesaikan dan mengumpulkan jawaban ujian ini?
                        </p>

                        <!-- Ringkasan Pengerjaan -->
                        <div style="display: flex; justify-content: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                            <span style="background: #DCE8DF; color: #174D3A; padding: 6px 14px; border-radius: 9999px; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-circle-check"></i> ${stats.answered} / ${stats.total} Terjawab
                            </span>

                            ${stats.unanswered > 0 ? `
                            <span style="background: #FEE2E2; color: #991B1B; padding: 6px 14px; border-radius: 9999px; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-circle-xmark"></i> ${stats.unanswered} Kosong
                            </span>` : ''}

                            ${stats.ragu > 0 ? `
                            <span style="background: #FEF3C7; color: #92400E; padding: 6px 14px; border-radius: 9999px; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-flag"></i> ${stats.ragu} Ragu-ragu
                            </span>` : ''}
                        </div>

                        ${alertBoxHtml}

                        <p style="margin-top: 14px; font-size: 11px; color: #94a3b8;">
                            Pastikan Anda sudah memeriksa seluruh jawaban sebelum mengumpulkan. Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                `,
                icon: 'question',
                iconColor: '#174D3A',
                showCancelButton: true,
                confirmButtonColor: '#174D3A',
                cancelButtonColor: '#64748B',
                confirmButtonText: '<i class="fa-solid fa-paper-plane" style="margin-right: 6px;"></i> Ya, Kumpulkan Jawaban',
                cancelButtonText: '<i class="fa-solid fa-xmark" style="margin-right: 6px;"></i> Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'pesantren-swal',
                    confirmButton: 'px-5 py-3 rounded-2xl font-black text-xs shadow-md',
                    cancelButton: 'px-5 py-3 rounded-2xl font-bold text-xs',
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Mengumpulkan Jawaban...',
                        html: '<div style="font-size: 12px; color: #64748b; margin-top: 8px;">Mohon tunggu sebentar, jawaban Anda sedang disimpan ke server.</div>',
                        customClass: { popup: 'pesantren-swal' },
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    document.getElementById('exam-form').submit();
                }
            });
        } else {
            let msg = "Apakah Anda yakin ingin menyelesaikan ujian ini?";
            if (stats.unanswered > 0) {
                msg = `Perhatian: Masih ada ${stats.unanswered} soal yang belum Anda jawab!\n\nApakah Anda tetap ingin menyelesaikan ujian ini?`;
            }
            window.micDialog.confirm({
                type: stats.unanswered > 0 ? 'warning' : 'confirm',
                title: 'Konfirmasi Selesai Ujian',
                message: msg,
                confirmText: 'Ya, Kumpulkan Jawaban',
                cancelText: 'Batal'
            }).then((ok) => {
                if (ok) {
                    document.getElementById('exam-form').submit();
                }
            });
        }
    }
</script>
@endsection