@php
    $now = now();
    $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
    $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;
    $questionsCount = $exam->questions_count ?? ($exam->questions ? $exam->questions->count() : 0);
    $attemptsCount = $exam->attempts_count ?? ($exam->attempts ? $exam->attempts->count() : 0);
@endphp

<div class="bg-slate-50/90 rounded-3xl p-6 border border-slate-200/90 shadow-sm opacity-80 hover:opacity-100 grayscale-[25%] hover:grayscale-0 transition-all duration-300 flex flex-col justify-between relative overflow-hidden group">
    <!-- Top Accent Bar (Abu-abu / Selesai) -->
    <div class="absolute top-0 left-0 right-0 h-1.5 bg-slate-400"></div>

    <div>
        <!-- Baris Top: Mata Pelajaran & Durasi -->
        <div class="flex justify-between items-center mb-3 pt-1">
            <span class="bg-slate-200/80 text-slate-700 font-bold text-xs px-3 py-1 rounded-xl">
                {{ $exam->subject ?? 'Umum' }}
            </span>
            
            <span class="text-xs text-slate-400 font-semibold flex items-center gap-1.5 bg-white px-2.5 py-1 rounded-lg border border-slate-200">
                <i class="fa-regular fa-clock text-slate-400"></i> 
                <span>{{ $exam->duration_minutes ?? 60 }} Menit</span>
            </span>
        </div>

        <!-- Jenjang & Target Kelas Badges -->
        <div class="flex items-center gap-1.5 flex-wrap mb-2.5">
            @if($exam->jenjang)
                <span class="text-[10px] font-black px-2 py-0.5 rounded-lg {{ $exam->jenjang === 'MA' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-emerald-100 text-emerald-900 border border-emerald-300' }}">
                    <i class="fa-solid fa-layer-group text-[9px] mr-1"></i> Unit {{ $exam->jenjang }}
                </span>
            @endif
            @if(!empty($exam->target_classes) && is_array($exam->target_classes))
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-white text-slate-700 border border-slate-200" title="Target Kelas: {{ implode(', ', $exam->target_classes) }}">
                    <i class="fa-solid fa-users text-[9px] mr-1"></i> Target: {{ implode(', ', $exam->target_classes) }}
                </span>
            @else
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-white text-slate-500 border border-slate-200">
                    <i class="fa-solid fa-globe text-[9px] mr-1"></i> Semua Kelas
                </span>
            @endif

            @if($exam->token)
                <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 font-mono tracking-wider" title="Token Kunci Ujian">
                    <i class="fa-solid fa-key text-slate-400 text-[9px] mr-1"></i> Token: {{ $exam->token }}
                </span>
            @endif
        </div>

        <!-- Judul Ujian & Badge Status Selesai -->
        <div class="flex items-start gap-2 mb-2 justify-between">
            <h3 class="font-extrabold text-slate-700 text-base flex-1 group-hover:text-slate-900 transition leading-snug">
                {{ $exam->title }}
            </h3>

            <span class="bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-black px-2.5 py-1 rounded-full flex items-center gap-1 shadow-xs whitespace-nowrap">
                <i class="fa-solid fa-flag-checkered text-rose-600"></i> Selesai
            </span>
        </div>

        <p class="text-xs text-slate-400 line-clamp-2 mb-3 leading-relaxed">
            {{ $exam->description ?? 'Tidak ada deskripsi tambahan.' }}
        </p>

        <!-- Kotak Info Waktu Selesai Pelaksanaan -->
        <div class="mb-4 bg-white rounded-2xl p-3 border border-slate-200/70 text-[11px] space-y-1.5">
            @if($waktuSelesai)
                <div class="flex items-center justify-between text-slate-500">
                    <span class="flex items-center gap-1">
                        <i class="fa-solid fa-hourglass-end text-slate-400"></i>
                        <span>Selesai Pada:</span>
                    </span>
                    <span class="font-extrabold text-rose-700">
                        {{ $waktuSelesai->format('d/m/Y H:i') }}
                    </span>
                </div>
            @endif
            @if($waktuMulai)
                <div class="flex items-center justify-between text-slate-400 text-[10px]">
                    <span>Dimulai:</span>
                    <span>{{ $waktuMulai->format('d/m/Y H:i') }}</span>
                </div>
            @endif
        </div>

        <!-- Statistik Ringkas Soal & Peserta Yang Mengerjakan -->
        <div class="flex items-center justify-between text-xs text-slate-500 pb-3 border-b border-slate-200">
            <span class="flex items-center gap-1 font-semibold text-slate-600">
                <i class="fa-solid fa-list-check text-slate-400"></i>
                <span>{{ $questionsCount }} Butir Soal</span>
            </span>
            <span class="flex items-center gap-1 font-semibold text-slate-600">
                <i class="fa-solid fa-users text-slate-500"></i>
                <span>{{ $attemptsCount }} Peserta Mengerjakan</span>
            </span>
        </div>
    </div>

    <!-- Tombol Aksi Riwayat Ujian (Fokus Evaluasi & Hasil) -->
    <div class="pt-4 flex items-center gap-2">
        <!-- Tombol Utama: Lihat Hasil & Nilai Siswa (Gold) -->
        <a href="{{ route('exams.results', $exam->id) }}" 
           class="flex-1 bg-pesantren-gold hover:bg-yellow-600 text-pesantren-primary font-black text-xs py-2.5 px-3 rounded-xl shadow-sm transition flex items-center justify-center gap-1.5 group-hover:scale-101">
            <i class="fa-solid fa-chart-column"></i>
            <span>Lihat Hasil Ujian</span>
        </a>

        <!-- Tombol Sekunder: Kelola / Arsip Soal -->
        <a href="{{ route('exams.edit', $exam->id) }}" 
           class="p-2.5 bg-white hover:bg-slate-200 text-slate-600 border border-slate-300 rounded-xl text-xs font-bold transition flex items-center justify-center shadow-xs" 
           title="Lihat / Edit Soal">
            <i class="fa-solid fa-pen-to-square"></i>
        </a>

        <!-- Tombol Hapus Ujian -->
        <form action="{{ route('exams.destroy', $exam->id) }}" method="POST" onsubmit="return confirmDeleteExam(event, this)" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="p-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-xl text-xs font-bold transition flex items-center justify-center shadow-xs" title="Hapus Ujian">
                <i class="fa-regular fa-trash-can"></i>
            </button>
        </form>
    </div>
</div>
