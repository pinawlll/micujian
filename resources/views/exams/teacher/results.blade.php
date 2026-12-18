@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto space-y-8 py-4">

    <!-- Header Banner Hasil Ujian Guru -->
    <div class="bg-pesantren-primary text-white rounded-3xl p-8 shadow-xl border-b-4 border-pesantren-gold relative overflow-hidden">
        <div class="absolute -top-12 -right-12 w-40 h-40 bg-pesantren-sage/20 rounded-full blur-2xl pointer-events-none"></div>
        <div class="relative z-10 space-y-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-sage">
                <i class="fa-solid fa-graduation-cap text-pesantren-gold"></i>
                Laporan & Rekap Nilai Ujian
            </span>
            <h1 class="text-2xl md:text-3xl font-extrabold font-serif">Hasil Ujian: {{ $exam->title ?? 'Ujian' }}</h1>
            <p class="text-xs text-pesantren-sage">Mata Pelajaran: <strong class="text-white">{{ $exam->subject ?? '-' }}</strong></p>
        </div>
    </div>

    <!-- Tabel Rekap Nilai Siswa -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-6">
        <div class="flex flex-wrap justify-between items-center gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-users text-pesantren-primary"></i>
                    <span>Daftar Hasil Pengerjaan Siswa</span>
                </h2>
                <span class="text-xs font-bold text-slate-500">
                    Total Siswa Mengerjakan: {{ $attempts->count() }} Orang
                </span>
            </div>

            <!-- Tombol Export Rekap Nilai (Excel / PDF) -->
            <div class="flex items-center gap-2">
                <a href="{{ route('exams.export.excel', $exam->id) }}" 
                   class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-2xl text-xs font-extrabold transition shadow-sm flex items-center gap-2 hover:scale-102"
                   title="Download Rekap Nilai format Excel (.xlsx)">
                    <i class="fa-solid fa-file-excel text-emerald-200 text-sm"></i>
                    <span>Export Excel (.xlsx)</span>
                </a>
                <a href="{{ route('exams.export.pdf', $exam->id) }}" 
                   target="_blank" 
                   class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl text-xs font-extrabold transition shadow-sm flex items-center gap-2 hover:scale-102"
                   title="Buka Pratinjau & Cetak / Simpan Rekap Nilai (.pdf)">
                    <i class="fa-solid fa-file-pdf text-rose-200 text-sm"></i>
                    <span>Export Rekap Nilai (.pdf)</span>
                </a>
            </div>
        </div>

        @if($attempts->isEmpty())
            <div class="text-center py-12 text-slate-400 space-y-2">
                <i class="fa-solid fa-inbox text-4xl"></i>
                <p class="text-xs font-semibold">Belum ada siswa yang menyelesaikan ujian ini.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 uppercase font-black tracking-wider text-[11px]">
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Nama Siswa</th>
                            <th class="py-3 px-4 text-center">PG (%)</th>
                            <th class="py-3 px-4 text-center">Essay (%)</th>
                            <th class="py-3 px-4 text-center">Nilai Akhir</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-center">Pelanggaran</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($attempts as $index => $attemptItem)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-bold text-slate-500">{{ $index + 1 }}</td>
                                <td class="py-3.5 px-4 font-extrabold text-slate-800">
                                    <div>{{ $attemptItem->student->name ?? ($attemptItem->user->name ?? 'Siswa') }}</div>
                                    <span class="text-[11px] text-slate-400 font-normal block">NIS: {{ $attemptItem->student->nis ?? '-' }} &bull; Kelas: {{ $attemptItem->student->kelas ?? '-' }}</span>
                                </td>
                                @php
                                    $mcqContribution = ($totalQuestions ?? 0) > 0
                                        ? round(($attemptItem->mcq_score ?? 0) * ($mcqMax ?? 0) / $totalQuestions, 2)
                                        : 0;
                                    $essayContribution = ($totalQuestions ?? 0) > 0
                                        ? round(($attemptItem->essay_score ?? 0) * ($essayMax ?? 0) / $totalQuestions, 2)
                                        : 0;
                                @endphp
                                <td class="py-3.5 px-4 text-center font-black text-slate-700">
                                    {{ $attemptItem->mcq_score ?? 0 }}%
                                    <span class="block text-[10px] font-semibold text-slate-400">{{ $mcqContribution }} poin</span>
                                </td>
                                <td class="py-3.5 px-4 text-center font-black text-slate-700">
                                    {{ $attemptItem->essay_score ?? 0 }}%
                                    <span class="block text-[10px] font-semibold text-slate-400">{{ $essayContribution }} poin</span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-800">
                                        {{ $attemptItem->score ?? 0 }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black border inline-flex items-center gap-1 {{ $attemptItem->final_status_badge_class }}" title="{{ $attemptItem->teacher_note ? 'Catatan Guru: ' . $attemptItem->teacher_note : '' }}">
                                        <i class="fa-solid {{ $attemptItem->final_status_icon }} text-[9px]"></i>
                                        <span>{{ $attemptItem->final_status_label }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @php
                                        $vCount = (int) ($attemptItem->violation_count ?? $attemptItem->tab_switches_count ?? 0);
                                    @endphp
                                    @if($vCount > 0)
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 border border-rose-200" title="{{ $vCount }} kali terdeteksi berpindah tab/layar">
                                            {{ $vCount }} Kali
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700 border border-emerald-200">
                                            0 Kali
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <a href="{{ route('teacher.exams.result', $attemptItem->id) }}" 
                                       class="px-3 py-1.5 bg-pesantren-primary hover:bg-emerald-800 text-white font-bold rounded-xl text-[11px] inline-flex items-center gap-1 transition">
                                        <i class="fa-solid fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Tombol Kembali -->
    <div class="text-center pt-2">
        <a href="{{ route('dashboard') }}" class="px-8 py-3.5 bg-slate-700 hover:bg-slate-800 text-white font-extrabold rounded-2xl text-xs transition shadow-lg inline-flex items-center gap-2 hover:scale-105">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>

</div>
@endsection