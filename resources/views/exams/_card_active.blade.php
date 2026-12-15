@php
    $now = now();
    $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
    $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;

    $isUpcoming = $waktuMulai && $now->lt($waktuMulai);
    $isOngoing = (!$waktuMulai || $now->gte($waktuMulai)) && (!$waktuSelesai || $now->lte($waktuSelesai));
    $questionsCount = $exam->questions_count ?? ($exam->questions ? $exam->questions->count() : 0);
    $attemptsCount = $exam->attempts_count ?? ($exam->attempts ? $exam->attempts->count() : 0);
@endphp

<div class="bg-white rounded-3xl p-6 border-2 border-emerald-100/90 hover:border-emerald-400 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between relative overflow-hidden group">
    <!-- Top Accent Bar (Hijau Pesantren & Gold) -->
    <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-emerald-600 via-teal-600 to-pesantren-gold"></div>

    <div>
        <!-- Baris Top: Mata Pelajaran & Durasi -->
        <div class="flex justify-between items-center mb-3 pt-1">
            <span class="bg-emerald-50 text-pesantren-primary font-black text-xs px-3 py-1 rounded-xl border border-emerald-200/60 shadow-xs">
                {{ $exam->subject ?? 'Umum' }}
            </span>
            
            <span class="text-xs text-slate-500 font-bold flex items-center gap-1.5 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200/60">
                <i class="fa-regular fa-clock text-pesantren-gold"></i> 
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
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200" title="Target Kelas: {{ implode(', ', $exam->target_classes) }}">
                    <i class="fa-solid fa-users text-[9px] mr-1"></i> Target: {{ implode(', ', $exam->target_classes) }}
                </span>
            @else
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-slate-100 text-slate-500 border border-slate-200">
                    <i class="fa-solid fa-globe text-[9px] mr-1"></i> Semua Kelas
                </span>
            @endif

            @if($exam->token)
                <span class="text-[10px] font-black px-2 py-0.5 rounded-lg bg-pesantren-sage/60 text-pesantren-primary border border-pesantren-primary/30 font-mono tracking-wider" title="Token Kunci Ujian: Bagikan ke siswa saat ujian akan dimulai">
                    <i class="fa-solid fa-key text-pesantren-gold text-[9px] mr-1"></i> Token: {{ $exam->token }}
                </span>
            @endif
            @if($exam->randomize_questions)
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200" title="Urutan Soal Diacak">
                    <i class="fa-solid fa-shuffle text-[9px] mr-0.5"></i> Acak Soal
                </span>
            @endif
            @if($exam->randomize_options)
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-purple-50 text-purple-700 border border-purple-200" title="Opsi Jawaban Diacak">
                    <i class="fa-solid fa-random text-[9px] mr-0.5"></i> Acak Opsi
                </span>
            @endif
        </div>

        <!-- Judul Ujian & Badge Status Aktif/Mendatang -->
        <div class="flex items-start gap-2 mb-2 justify-between">
            <h3 class="font-extrabold text-slate-800 text-base flex-1 group-hover:text-pesantren-primary transition leading-snug">
                {{ $exam->title }}
            </h3>

            <div>
                @if(!$exam->is_active)
                    <span class="bg-slate-100 text-slate-600 border border-slate-300 text-[10px] font-extrabold px-2.5 py-1 rounded-full flex items-center gap-1 whitespace-nowrap">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Nonaktif
                    </span>
                @elseif($isUpcoming)
                    <span class="bg-amber-50 text-amber-800 border border-amber-300 text-[10px] font-black px-2.5 py-1 rounded-full flex items-center gap-1 shadow-xs whitespace-nowrap">
                        <i class="fa-regular fa-clock text-amber-600"></i> Segera Mulai
                    </span>
                @else
                    <span class="bg-emerald-50 text-emerald-800 border border-emerald-300 text-[10px] font-black px-2.5 py-1 rounded-full flex items-center gap-1.5 shadow-xs whitespace-nowrap">
                        <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span> Sedang Aktif
                    </span>
                @endif
            </div>
        </div>

        <p class="text-xs text-slate-500 line-clamp-2 mb-3 leading-relaxed">
            {{ $exam->description ?? 'Tidak ada deskripsi tambahan.' }}
        </p>

        <!-- Kotak Info Jadwal Waktu -->
        @if($waktuMulai || $waktuSelesai)
            <div class="mb-4 bg-emerald-50/40 rounded-2xl p-3 border border-emerald-100 text-[11px] space-y-1.5">
                @if($waktuMulai)
                    <div class="flex items-center justify-between text-slate-600">
                        <span class="flex items-center gap-1">
                            <i class="fa-regular fa-calendar-check text-emerald-600"></i>
                            <span>Waktu Mulai:</span>
                        </span>
                        <span class="font-extrabold {{ $isUpcoming ? 'text-amber-800' : 'text-slate-800' }}">
                            {{ $waktuMulai->format('d/m/Y H:i') }}
                        </span>
                    </div>
                @endif
                @if($waktuSelesai)
                    <div class="flex items-center justify-between text-slate-600">
                        <span class="flex items-center gap-1">
                            <i class="fa-regular fa-calendar-xmark text-rose-500"></i>
                            <span>Batas Selesai:</span>
                        </span>
                        <span class="font-extrabold text-slate-800">
                            {{ $waktuSelesai->format('d/m/Y H:i') }}
                        </span>
                    </div>
                @endif
            </div>
        @endif

        <!-- Statistik Ringkas Butir Soal & Peserta -->
        <div class="flex items-center justify-between text-xs text-slate-500 pb-3 border-b border-slate-100">
            <span class="flex items-center gap-1 font-semibold text-slate-700">
                <i class="fa-solid fa-list-check text-pesantren-gold"></i>
                <span>{{ $questionsCount }} Butir Soal</span>
            </span>
            <span class="flex items-center gap-1 font-semibold text-slate-700">
                <i class="fa-solid fa-users text-emerald-600"></i>
                <span>{{ $attemptsCount }} Peserta</span>
            </span>
        </div>
    </div>

    <!-- Tombol Aksi Pengelolaan Ujian (Mencolok & Tegas) -->
    <div class="pt-4 flex items-center gap-2">
        <!-- Toggle Status Aktif/Nonaktif -->
        <form action="{{ route('exams.toggle', $exam->id) }}" method="POST" class="inline">
            @csrf
            @method('PATCH')
            <button type="submit" 
                    title="{{ $exam->is_active ? 'Klik untuk Menonaktifkan Ujian' : 'Klik untuk Mengaktifkan Ujian' }}"
                    class="px-3 py-2.5 {{ $exam->is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300' }} rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-xs">
                <i class="fa-solid {{ $exam->is_active ? 'fa-toggle-on text-emerald-600 text-sm' : 'fa-toggle-off text-slate-400 text-sm' }}"></i>
                <span class="hidden sm:inline">{{ $exam->is_active ? 'Aktif' : 'Off' }}</span>
            </button>
        </form>

        <!-- Tombol Utama: Kelola Soal (Mencolok Hijau Pesantren) -->
        <a href="{{ route('exams.edit', $exam->id) }}" 
           class="flex-1 bg-pesantren-primary hover:bg-emerald-900 text-white font-black text-xs py-2.5 px-3 rounded-xl shadow-md hover:shadow-lg transition flex items-center justify-center gap-1.5 group-hover:scale-101">
            <i class="fa-solid fa-pen-to-square text-pesantren-gold"></i>
            <span>Kelola Soal</span>
        </a>

        <!-- Tombol Monitoring Siswa -->
        <a href="{{ route('exams.monitoring', $exam->id) }}" 
           class="p-2.5 bg-emerald-50 hover:bg-emerald-100 text-pesantren-primary border border-emerald-200 rounded-xl text-xs font-bold transition flex items-center justify-center shadow-xs" 
           title="Monitoring Siswa Real-time">
            <i class="fa-solid fa-desktop"></i>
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
