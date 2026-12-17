@extends('layouts.app')

@section('title', $pageTitle ?? 'Daftar Ujian')

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 bg-white/95 rounded-3xl p-6 border border-slate-200/80 shadow-sm">
        <div>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-pesantren-primary/10 flex items-center justify-center text-pesantren-primary text-lg">
                    <i class="fa-solid fa-file-signature text-pesantren-gold"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-pesantren-charcoal font-serif">{{ $pageTitle ?? 'Daftar Ujian' }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola ujian aktif, jadwal pelaksanaan, dan pembatasan target kelas peserta.</p>
                </div>
            </div>
        </div>

        <!-- Tombol Aksi (Dashboard & Buat Ujian Baru) -->
        <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
            <a href="{{ route('dashboard') }}" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold px-4 py-2.5 rounded-2xl shadow-sm text-xs transition flex items-center gap-2">
                <i class="fa-solid fa-house text-slate-400"></i>
                <span>Dashboard</span>
            </a>

            @if(auth()->user()->role === 'guru')
                <a href="{{ route('exams.create') }}" class="bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold px-5 py-2.5 rounded-2xl shadow-md text-xs transition flex items-center gap-2 hover:scale-102">
                    <i class="fa-solid fa-plus text-pesantren-gold"></i>
                    <span>+ Buat Ujian Baru</span>
                </a>
            @endif
        </div>
    </div>

    @if(auth()->user()->role === 'guru')
        <!-- Jenjang Unit Switcher Bar (Khusus Guru) -->
        <div class="flex items-center gap-2 p-1.5 bg-white/95 rounded-2xl border border-slate-200/80 shadow-xs w-full sm:w-fit overflow-x-auto">
            <a href="{{ route('exams.index') }}" 
               class="px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ empty($currentJenjang) ? 'bg-[#174D3A] text-white shadow-sm' : 'text-slate-600 hover:text-[#174D3A] hover:bg-slate-50' }}">
                <i class="fa-solid fa-layer-group"></i>
                <span>Seluruh Unit (MIC)</span>
            </a>
            <a href="{{ route('exams.ma') }}" 
               class="px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ ($currentJenjang ?? '') === 'MA' ? 'bg-[#174D3A] text-white shadow-sm' : 'text-slate-600 hover:text-[#174D3A] hover:bg-slate-50' }}">
                <i class="fa-solid fa-graduation-cap text-[#C6A45B]"></i>
                <span>Halaman Ujian MA</span>
            </a>
            <a href="{{ route('exams.mts') }}" 
               class="px-4 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ ($currentJenjang ?? '') === 'MTs' ? 'bg-[#174D3A] text-white shadow-sm' : 'text-slate-600 hover:text-[#174D3A] hover:bg-slate-50' }}">
                <i class="fa-solid fa-school text-emerald-600"></i>
                <span>Halaman Ujian MTs</span>
            </a>
        </div>
    @endif

    @php
        $isTeacher = auth()->user()->role !== 'siswa';
        $activeList = $activeExams ?? collect();
        $finishedList = $finishedExams ?? collect();
        $allList = $exams ?? collect();
    @endphp

    @if($isTeacher)
        <!-- Statistik Ringkas & Sistem Tab Filter Ujian (Khusus Guru) -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-3">
            <!-- Tab Navigation Buttons -->
            <div class="flex items-center gap-2 overflow-x-auto pb-1 sm:pb-0" id="examTabs">
                <button type="button" 
                        onclick="switchExamTab('active')" 
                        id="tabBtn-active"
                        class="tab-btn px-4 py-2.5 rounded-2xl font-extrabold text-xs transition-all flex items-center gap-2 bg-pesantren-primary text-white shadow-sm border border-pesantren-primary">
                    <i class="fa-solid fa-play-circle text-pesantren-gold"></i>
                    <span>Ujian Aktif & Mendatang</span>
                    <span id="tabCount-active" class="ml-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-white/20 text-white">
                        {{ $activeList->count() }}
                    </span>
                </button>

                <button type="button" 
                        onclick="switchExamTab('finished')" 
                        id="tabBtn-finished"
                        class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs transition-all flex items-center gap-2 bg-white text-slate-600 hover:bg-slate-50 border border-slate-200">
                    <i class="fa-solid fa-flag-checkered text-rose-500"></i>
                    <span>Riwayat Ujian Selesai</span>
                    <span id="tabCount-finished" class="ml-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-slate-100 text-slate-700">
                        {{ $finishedList->count() }}
                    </span>
                </button>

                <button type="button" 
                        onclick="switchExamTab('all')" 
                        id="tabBtn-all"
                        class="tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs transition-all flex items-center gap-2 bg-white text-slate-600 hover:bg-slate-50 border border-slate-200">
                    <i class="fa-solid fa-layer-group text-slate-400"></i>
                    <span>Semua Ujian</span>
                    <span id="tabCount-all" class="ml-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-slate-100 text-slate-700">
                        {{ $allList->count() }}
                    </span>
                </button>
            </div>

            <!-- Keterangan Status Ringkas -->
            <div class="text-xs text-pesantren-charcoal flex items-center gap-3 flex-wrap bg-pesantren-ivory/90 px-3.5 py-2 rounded-2xl border border-pesantren-sage shadow-xs">
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="font-semibold text-pesantren-charcoal">Aktif: <strong>{{ $activeList->where('is_active', true)->count() }}</strong></span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
                    <span class="font-semibold text-pesantren-charcoal">Selesai: <strong>{{ $finishedList->count() }}</strong></span>
                </span>
            </div>
        </div>

        <!-- 1. TAB SEKSI: Ujian Aktif & Mendatang -->
        <div id="tabContent-active" class="tab-content space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-pesantren-ivory/90 px-4 py-2.5 rounded-2xl border border-pesantren-sage shadow-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-6 bg-emerald-600 rounded-full"></span>
                    <h2 class="text-base font-extrabold text-pesantren-charcoal">Ujian Aktif &amp; Jadwal Mendatang</h2>
                    <span class="text-xs bg-emerald-50 text-emerald-800 font-bold px-2.5 py-0.5 rounded-full border border-emerald-200">
                        {{ $activeList->count() }} Ujian
                    </span>
                </div>
                <p class="text-xs text-pesantren-charcoal/80 font-medium hidden sm:block">Ujian yang sedang berlangsung atau belum mencapai batas waktu selesai.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($activeList as $exam)
                    @include('exams._card_active', ['exam' => $exam])
                @empty
                    <div class="col-span-full bg-white/95 rounded-3xl border border-dashed border-slate-300 p-12 text-center text-slate-400 space-y-3">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-700">Tidak Ada Ujian Aktif atau Mendatang</h3>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">Saat ini belum ada jadwal ujian baru. Klik tombol "Buat Ujian Baru" untuk menambahkan jadwal ujian.</p>
                        <a href="{{ route('exams.create') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-pesantren-primary text-white text-xs font-bold rounded-xl shadow-sm hover:bg-emerald-900 transition">
                            <i class="fa-solid fa-plus text-pesantren-gold"></i>
                            <span>Buat Ujian Baru</span>
                        </a>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 2. TAB SEKSI: Riwayat Ujian Selesai -->
        <div id="tabContent-finished" class="tab-content hidden space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-pesantren-ivory/90 px-4 py-2.5 rounded-2xl border border-pesantren-sage shadow-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-6 bg-slate-500 rounded-full"></span>
                    <h2 class="text-base font-extrabold text-pesantren-charcoal">Riwayat Ujian Selesai</h2>
                    <span class="text-xs bg-slate-100 text-slate-700 font-bold px-2.5 py-0.5 rounded-full border border-slate-300">
                        {{ $finishedList->count() }} Ujian
                    </span>
                </div>
                <p class="text-xs text-pesantren-charcoal/80 font-medium hidden sm:block">Ujian yang telah melewati batas waktu selesai pelaksanaan.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($finishedList as $exam)
                    @include('exams._card_finished', ['exam' => $exam])
                @empty
                    <div class="col-span-full bg-white/95 rounded-3xl border border-dashed border-slate-300 p-12 text-center text-slate-400 space-y-2">
                        <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center text-2xl">
                            <i class="fa-solid fa-box-archive"></i>
                        </div>
                        <h3 class="text-sm font-bold text-slate-700">Belum Ada Riwayat Ujian Selesai</h3>
                        <p class="text-xs text-slate-500">Ujian yang sudah melewati waktu selesai akan otomatis diarsipkan ke tab ini.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- 3. TAB SEKSI: Semua Ujian (Gabungan 2 Seksi Bertingkat) -->
        <div id="tabContent-all" class="tab-content hidden space-y-8">
            <!-- Sub-seksi Aktif -->
            <div class="space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                    <span class="w-2 h-5 bg-emerald-600 rounded-full"></span>
                    <h3 class="text-sm font-extrabold text-slate-800 uppercase tracking-wider">Ujian Aktif & Mendatang ({{ $activeList->count() }})</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse($activeList as $exam)
                        @include('exams._card_active', ['exam' => $exam])
                    @empty
                        <p class="text-xs text-slate-400 italic col-span-full">Tidak ada ujian aktif saat ini.</p>
                    @endforelse
                </div>
            </div>

            <!-- Sub-seksi Selesai -->
            <div class="space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                    <span class="w-2 h-5 bg-slate-400 rounded-full"></span>
                    <h3 class="text-sm font-extrabold text-slate-600 uppercase tracking-wider">Riwayat Ujian Selesai ({{ $finishedList->count() }})</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse($finishedList as $exam)
                        @include('exams._card_finished', ['exam' => $exam])
                    @empty
                        <p class="text-xs text-slate-400 italic col-span-full">Belum ada riwayat ujian selesai.</p>
                    @endforelse
                </div>
            </div>
        </div>

    @else
        <!-- Tampilan untuk Siswa -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($allList as $exam)
                @php
                    $now = now();
                    $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
                    $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;

                    $isUpcoming = $waktuMulai && $now->lt($waktuMulai);
                    $isEnded = $waktuSelesai && $now->gt($waktuSelesai);
                    $isOngoing = (!$waktuMulai || $now->gte($waktuMulai)) && (!$waktuSelesai || $now->lte($waktuSelesai));
                @endphp
                <div class="bg-white/95 rounded-3xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <span class="bg-pesantren-sage text-pesantren-primary text-xs font-black px-3 py-1 rounded-xl">
                                {{ $exam->subject ?? 'Umum' }}
                            </span>
                            <span class="text-xs text-slate-500 font-bold flex items-center gap-1">
                                <i class="fa-regular fa-clock text-pesantren-gold"></i> 
                                <span>{{ $exam->duration_minutes ?? 60 }} min</span>
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap mb-2">
                            @if($exam->jenjang)
                                <span class="text-[10px] font-black px-2 py-0.5 rounded-lg {{ $exam->jenjang === 'MA' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-emerald-100 text-emerald-900 border border-emerald-300' }}">
                                    Unit {{ $exam->jenjang }}
                                </span>
                            @endif
                            @if(!empty($exam->target_classes) && is_array($exam->target_classes))
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
                                    Target: {{ implode(', ', $exam->target_classes) }}
                                </span>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                            <h3 class="font-extrabold text-slate-800 text-base flex-1">{{ $exam->title }}</h3>
                            @if($isUpcoming)
                                <span class="bg-amber-100 text-amber-800 text-[10px] font-black px-2.5 py-1 rounded-lg">
                                    Belum Dimulai
                                </span>
                            @elseif($isEnded)
                                <span class="bg-rose-100 text-rose-800 text-[10px] font-black px-2.5 py-1 rounded-lg">
                                    Selesai
                                </span>
                            @else
                                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-black px-2.5 py-1 rounded-lg flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Berlangsung
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-500 line-clamp-2 mb-3">{{ $exam->description ?? 'Tidak ada deskripsi.' }}</p>

                        @if($waktuMulai || $waktuSelesai)
                            <div class="mb-4 bg-slate-50 rounded-2xl p-3 border border-slate-100 text-[11px] space-y-1">
                                @if($waktuMulai)
                                    <div class="flex items-center justify-between text-slate-500">
                                        <span>Mulai:</span>
                                        <span class="font-bold {{ $isUpcoming ? 'text-amber-700' : 'text-slate-700' }}">{{ $waktuMulai->format('d/m/Y H:i') }}</span>
                                    </div>
                                @endif
                                @if($waktuSelesai)
                                    <div class="flex items-center justify-between text-slate-500">
                                        <span>Selesai:</span>
                                        <span class="font-bold {{ $isEnded ? 'text-rose-700' : 'text-slate-700' }}">{{ $waktuSelesai->format('d/m/Y H:i') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center gap-2">
                        @if($isUpcoming)
                            <button disabled class="w-full text-center bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold py-2.5 rounded-xl cursor-not-allowed flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-lock text-xs"></i>
                                <span>Belum Dimulai</span>
                            </button>
                        @elseif($isEnded)
                            <button disabled class="w-full text-center bg-rose-50 text-rose-600 border border-rose-200 text-xs font-bold py-2.5 rounded-xl cursor-not-allowed flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-ban text-xs"></i>
                                <span>Waktu Habis</span>
                            </button>
                        @else
                            @if(!empty($exam->token))
                                <button type="button" 
                                        onclick="promptExamToken({{ $exam->id }}, '{{ addslashes($exam->title) }}', '{{ route('student.exams.take', $exam->id) }}')" 
                                        class="w-full text-center bg-pesantren-primary hover:bg-emerald-900 text-white text-xs font-extrabold py-2.5 rounded-xl shadow-md transition flex items-center justify-center gap-1.5">
                                    <i class="fa-solid fa-key text-pesantren-gold text-xs"></i>
                                    <span>Mulai Kerjakan</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </button>
                            @else
                                <a href="{{ route('student.exams.take', $exam->id) }}" class="w-full text-center bg-pesantren-primary hover:bg-emerald-900 text-white text-xs font-extrabold py-2.5 rounded-xl shadow-md transition flex items-center justify-center gap-1.5">
                                    <span>Mulai Kerjakan</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white/95 rounded-3xl border border-slate-200 p-12 text-center text-slate-400">
                    <i class="fa-regular fa-folder-open text-4xl mb-2 block"></i>
                    <p class="text-sm">Belum ada ujian yang tersedia saat ini.</p>
                </div>
            @endforelse
        </div>

        @if(method_exists($allList, 'links'))
            <div class="mt-6">
                {{ $allList->links() }}
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script>
    function switchExamTab(tabName) {
        // Daftar semua tab yang didukung
        const tabs = ['active', 'finished', 'all'];

        tabs.forEach(t => {
            const btn = document.getElementById('tabBtn-' + t);
            const content = document.getElementById('tabContent-' + t);
            const badge = document.getElementById('tabCount-' + t);

            if (t === tabName) {
                // Style Active Tab
                if (btn) {
                    btn.className = "tab-btn px-4 py-2.5 rounded-2xl font-extrabold text-xs transition-all flex items-center gap-2 bg-pesantren-primary text-white shadow-md border border-pesantren-primary scale-102";
                }
                if (badge) {
                    badge.className = "ml-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-white/20 text-white";
                }
                if (content) {
                    content.classList.remove('hidden');
                }
            } else {
                // Style Inactive Tab
                if (btn) {
                    btn.className = "tab-btn px-4 py-2.5 rounded-2xl font-bold text-xs transition-all flex items-center gap-2 bg-white text-slate-600 hover:bg-slate-50 border border-slate-200";
                }
                if (badge) {
                    badge.className = "ml-1 px-2 py-0.5 rounded-full text-[11px] font-black bg-slate-100 text-slate-700";
                }
                if (content) {
                    content.classList.add('hidden');
                }
            }
        });

        // Simpan preferensi tab ke URL query param tanpa reload
        try {
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.replaceState({}, '', url);
        } catch(e) {}
    }

    // Baca parameter tab dari URL saat pertama kali halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        let currentTab = urlParams.get('tab');
        if (!currentTab && urlParams.get('filter') === 'active') {
            currentTab = 'active';
        }
        if (currentTab && ['active', 'finished', 'all'].includes(currentTab)) {
            switchExamTab(currentTab);
        }
    });

    /**
     * SweetAlert2 Modal Konfirmasi Hapus Ujian
     */
    function confirmDeleteExam(event, form) {
        if (event) event.preventDefault();

        // Jika sudah dikonfirmasi, langsung submit tanpa re-prompt
        if (form.dataset.confirmed === 'true') {
            return true;
        }

        Swal.fire({
            title: 'Apakah Anda Yakin?',
            text: 'Ujian ini dan seluruh data soal serta jawaban siswa akan dihapus secara permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48', // Merah (Rose-600)
            cancelButtonColor: '#64748b', // Slate-500
            confirmButtonText: '<i class="fa-solid fa-trash-can mr-1"></i> Ya, Hapus Ujian',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            customClass: {
                popup: 'pesantren-swal',
                confirmButton: 'px-5 py-2.5 rounded-xl font-extrabold text-xs shadow-md',
                cancelButton: 'px-5 py-2.5 rounded-xl font-bold text-xs'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });

        return false;
    }
</script>
@endpush
@endsection