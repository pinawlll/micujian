@extends('layouts.app')

@section('title', 'Pemantauan Ujian: ' . $exam->title)

@section('content')
<div class="max-w-6xl mx-auto space-y-6 py-2">

    <!-- Header Banner Pemantauan -->
    <div class="bg-pesantren-primary text-white rounded-3xl p-6 md:p-8 shadow-lg border-b-4 border-pesantren-gold flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-wider bg-pesantren-gold/30 text-pesantren-gold px-3 py-1 rounded-xl border border-pesantren-gold/40 mb-2 inline-block">
                {{ $exam->subject }} &bull; {{ $exam->jenjang ?? 'Semua Unit' }}
            </span>
            @if($exam->token)
                <span class="text-xs font-mono font-black uppercase tracking-wider bg-white/20 text-pesantren-gold px-3 py-1 rounded-xl border border-white/20 mb-2 inline-block ml-2 shadow-sm" title="Token Kunci Ujian Siswa">
                    <i class="fa-solid fa-key mr-1"></i> Token: {{ $exam->token }}
                </span>
            @endif
            <h1 class="text-2xl md:text-3xl font-extrabold font-serif tracking-tight">Pemantauan Aktivitas: {{ $exam->title }}</h1>
            <p class="text-xs text-pesantren-sage mt-1">Pantau integritas pengerjaan siswa, kehadiran peserta, dan riwayat deteksi secara real-time.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('dashboard.guru') }}" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white font-extrabold rounded-2xl text-xs transition border border-white/20 flex items-center gap-2">
                <i class="fa-solid fa-house"></i>
                <span class="hidden sm:inline">Dashboard</span>
            </a>
            <a href="{{ route('exams.index') }}" class="px-5 py-2.5 bg-pesantren-gold/20 hover:bg-pesantren-gold/30 text-white font-extrabold rounded-2xl text-xs transition border border-pesantren-gold/40 flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Ujian</span>
            </a>
        </div>
    </div>

    <!-- Tabel Rekapitulasi Aktivitas Tab Siswa -->
    <div class="bg-white/95 rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-md space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-extrabold text-pesantren-charcoal font-serif flex items-center gap-2">
                    <i class="fa-solid fa-eye text-pesantren-primary"></i>
                    <span>Riwayat Deteksi Siswa (Total Peserta: {{ $attempts->count() }})</span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Seluruh siswa yang tercatat mengerjakan ujian ini ditampilkan tanpa filter status.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    <i class="fa-solid fa-users text-slate-500 mr-1.5"></i>
                    {{ $attempts->count() }} Peserta Terdaftar
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50 uppercase text-[11px] font-bold text-slate-500 tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3.5 px-6">Nama Siswa</th>
                        <th class="py-3.5 px-6 text-center">Status Ujian</th>
                        <th class="py-3.5 px-6 text-center">Jumlah Pelanggaran</th>
                        <th class="py-3.5 px-6">Log Aktivitas</th>
                        <th class="py-3.5 px-6 text-center">Aksi Guru</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attempts as $attempt)
                        @php 
                            $logs = is_array($attempt->activity_log) ? $attempt->activity_log : json_decode($attempt->activity_log ?? '[]', true); 
                            $violations = (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0);
                            $studentName = $attempt->student->name ?? ('Siswa (ID: ' . $attempt->student_id . ')');
                            $studentNis = $attempt->student->nis ?? ($attempt->student->email ?? '-');
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-6 font-bold text-pesantren-charcoal">
                                <div>{{ $studentName }}</div>
                                <span class="text-xs text-slate-400 font-normal block">NIS/Email: {{ $studentNis }}</span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                @if($attempt->status === 'blocked')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 animate-shake">
                                        <span class="w-1.5 h-1.5 bg-rose-500 rounded-full mr-1.5"></span> Terblokir
                                    </span>
                                @elseif($attempt->status === 'submitted' || !empty($attempt->submitted_at))
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full mr-1.5"></span> Selesai
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200 animate-pulse">
                                        <span class="w-1.5 h-1.5 bg-amber-500 rounded-full mr-1.5"></span> Berjalan
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="px-3 py-1 rounded-xl text-xs font-black {{ $violations > 0 ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-100 text-emerald-700 border border-emerald-200' }}">
                                    {{ $violations }} kali
                                </span>
                            </td>
                            <td class="py-4 px-6 text-xs space-y-1">
                                @forelse($logs ?? [] as $log)
                                    <div class="text-slate-600 bg-slate-50 p-2 rounded-lg border border-slate-100 font-medium">
                                        <span class="font-bold text-rose-600">{{ isset($log['timestamp']) ? \Carbon\Carbon::parse($log['timestamp'])->format('H:i:s') : '-' }}</span>
                                        <span class="text-slate-800 font-bold ml-1">{{ $log['event_type'] ?? $log['event'] ?? $log['message'] ?? 'Perpindahan Tab' }}</span>
                                    </div>
                                @empty
                                    <span class="text-emerald-600 font-semibold italic flex items-center gap-1">
                                        <i class="fa-solid fa-circle-check"></i> Tidak ada indikasi kecurangan terdeteksi.
                                    </span>
                                @endforelse
                            </td>
                            <td class="py-4 px-6 text-center">
                                @if($attempt->status === 'blocked')
                                    <button class="px-3 py-1 rounded-xs text-xs font-medium bg-rose-200 text-rose-700 hover:bg-rose-300 focus:outline-none focus:ring-2 focus:ring-rose-300 transition"
                                            onclick="unblockAttempt({{ $attempt->id }})">
                                        Aktifkan Kembali
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-12 text-slate-400">
                                <i class="fa-regular fa-folder-open text-4xl mb-2 block"></i>
                                <p class="text-xs font-bold">Belum ada siswa yang memulai ujian ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
async function unblockAttempt(attemptId) {
    const ok = await window.micDialog.confirm({
        type: 'warning',
        title: 'Buka Kunci Ujian Siswa?',
        message: 'Setelah dibuka, siswa dapat melanjutkan pengerjaan ujian.',
        confirmText: 'Ya, Buka Kunci',
        cancelText: 'Batal'
    });
    if (!ok) return;

    fetch("{{ url('/teacher/attempts') }}/" + attemptId + "/update-status", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            teacher_status: 'Remedial / Ujian Ulang'
        })
    }).then(async r => {
        let d = {};
        try { d = await r.json(); } catch(e) {}
        if (d.success) {
            location.reload();
        } else {
            window.micDialog.alert({ type: 'error', title: 'Gagal Membuka Kunci', message: d.message || 'Gagal membuka kunci.' });
        }
    }).catch(() => window.micDialog.alert({ type: 'error', title: 'Koneksi Gagal', message: 'Gagal terhubung ke server.' }));
}
</script>
@endpush

@endsection
