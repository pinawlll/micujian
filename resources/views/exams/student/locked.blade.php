@extends('layouts.app')

@section('title', 'Ujian Terkunci')

@section('content')
<div class="max-w-2xl mx-auto py-6">
    <div class="bg-white/95 rounded-3xl border border-slate-200/80 shadow-lg p-8 md:p-10 text-center space-y-5">
        <div class="w-20 h-20 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto text-4xl">
            <i class="fa-solid fa-lock"></i>
        </div>

        <div class="space-y-2">
            <h1 class="text-2xl md:text-3xl font-black text-pesantren-charcoal font-serif">Ujian Terkunci</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                Sesi ujian Anda dikunci otomatis karena terdeteksi keluar dari halaman ujian sebanyak 3 kali.
                Jawaban Anda yang sudah tersimpan tetap aman.
            </p>
        </div>

        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-left space-y-1">
            <div class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Ujian</div>
            <div class="text-base font-black text-pesantren-charcoal">{{ $exam->title }}</div>
            <div class="text-xs font-semibold text-slate-500">{{ $exam->subject ?? 'Umum' }}</div>
        </div>

        <div id="resume-action-area" class="pt-1">
            @if($pendingRequest)
                <button type="button" disabled
                        class="w-full sm:w-auto px-8 py-3.5 bg-amber-100 text-amber-800 border border-amber-200 font-extrabold text-xs rounded-2xl cursor-not-allowed inline-flex items-center justify-center gap-2">
                    <i class="fa-solid fa-hourglass-half"></i>
                    <span>Menunggu persetujuan guru</span>
                </button>
                <p class="text-xs text-slate-500 mt-2">Permintaan Anda telah dikirim dan sedang menunggu persetujuan guru pengampu.</p>
            @else
                <form method="POST" action="{{ route('student.exams.resume_request', $exam->id) }}">
                    @csrf
                    <button type="submit"
                            class="w-full sm:w-auto px-8 py-3.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold text-xs rounded-2xl shadow-md transition inline-flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Ajukan Melanjutkan Ujian</span>
                    </button>
                </form>
            @endif
        </div>

        <div class="pt-2">
            <a href="{{ route($targetDashboard) }}"
               class="text-xs font-bold text-slate-500 hover:text-pesantren-primary transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const statusUrl = @json(route('student.exams.resume_status', $exam->id));
        const takeUrl = @json(route('student.exams.take', $exam->id));
        const initiallyPending = @json((bool) $pendingRequest);

        async function checkResumeStatus() {
            try {
                const response = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                if (!response.ok) return;

                const data = await response.json();

                if (data.can_resume) {
                    window.location.href = takeUrl;
                    return;
                }

                if (data.request_status === 'pending' && !initiallyPending) {
                    window.location.reload();
                }
            } catch (error) {
                // Abaikan gangguan jaringan sesaat; polling akan dicoba lagi.
            }
        }

        setInterval(checkResumeStatus, 3000);
    })();
</script>
@endpush
@endsection
