<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Nilai - {{ $exam->title }} — MICXAM MIC Examination System</title>
    @php
        // Kompatibilitas ganda: Gunakan Base64 jika file ada di server (agar aman untuk DomPDF & cetak offline),
        // atau fallback ke asset() URL untuk pratinjau browser langsung.
        $logoPhysicalPath = public_path('images/logo.png');
        $logoBase64 = file_exists($logoPhysicalPath) 
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPhysicalPath)) 
            : null;
        $logoSrc = $logoBase64 ?? asset('images/logo.png');
    @endphp
    <!-- Tailwind CSS CDN for styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: black !important;
                padding: 0 !important;
            }
            @page {
                size: A4 landscape;
                margin: 12mm 15mm;
            }
            .page-break {
                page-break-after: always;
            }
        }
        body {
            font-family: 'Times New Roman', Times, serif;
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800 p-4 md:p-8">

    <!-- Action Bar (Hanya tampil di layar, otomatis disembunyikan saat mencetak) -->
    <div class="no-print max-w-5xl mx-auto mb-6 bg-white p-4 rounded-2xl shadow-md border border-slate-200 flex flex-wrap justify-between items-center gap-3">
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-emerald-600 animate-pulse"></span>
            <span class="text-xs font-bold text-slate-700">Pratinjau Cetak / Export Rekap Nilai PDF</span>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('exams.results', $exam->id) }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <a href="{{ route('exams.export.excel', $exam->id) }}" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-file-excel"></i>
                <span>Download Excel (.xlsx)</span>
            </a>
            <button onclick="window.print()" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 shadow-md">
                <i class="fa-solid fa-print"></i>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>

    <!-- Halaman Dokumen Resmi A4 -->
    <div class="max-w-5xl mx-auto bg-white p-8 md:p-12 rounded-3xl shadow-lg border border-slate-200 print:shadow-none print:border-none print:p-0">

        <!-- Kop Surat Lembaga Pesantren / Madrasah -->
        <div class="border-b-4 border-double border-slate-800 pb-4 mb-6 text-center relative">
            <div class="flex items-center justify-center gap-4">
                <!-- Logo Resmi MICXAM MIC Examination System -->
                <div class="flex items-center justify-center shrink-0">
                    <img src="{{ $logoSrc }}"
                         alt="Logo MICXAM"
                         class="h-14 md:h-16 w-auto object-contain"
                         style="height: 62px; width: auto; max-width: 180px; object-fit: contain;">
                </div>
                <div>
                    <h2 class="text-base font-extrabold tracking-wider uppercase text-slate-700">YAYASAN PONDOK PESANTREN MODERN</h2>
                    <h1 class="text-xl md:text-2xl font-black uppercase text-emerald-950 tracking-tight">MICXAM MIC Examination System</h1>
                    <p class="text-[11px] text-slate-600 font-sans mt-0.5">
                        Madrasah Tsanawiyah (MTs) &bull; Madrasah Aliyah (MA) Terakreditasi
                    </p>
                    <p class="text-[10px] text-slate-500 font-sans">
                        Jl. Raya Pesantren No. 01, Kompleks Pendidikan Islam Terpadu &bull; MICXAM MIC Examination System
                    </p>
                </div>
            </div>
        </div>

        <!-- Judul Rekapitulasi -->
        <div class="text-center mb-6">
            <h3 class="text-base md:text-lg font-black uppercase tracking-wide underline underline-offset-4">
                REKAPITULASI HASIL EVALUASI UJIAN SISWA
            </h3>
            <p class="text-xs font-sans text-slate-600 mt-1">
                Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}
            </p>
        </div>

        <!-- Informasi Detail Ujian -->
        <div class="grid grid-cols-2 gap-4 text-xs font-sans mb-6 bg-slate-50 p-4 rounded-xl border border-slate-200 print:bg-transparent print:p-0 print:border-none">
            <div class="space-y-1">
                <div class="flex"><span class="w-32 font-bold text-slate-600">Nama Ujian</span><span class="font-extrabold text-slate-900">: {{ $exam->title }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-600">Mata Pelajaran</span><span class="font-bold text-slate-800">: {{ $exam->subject ?? '-' }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-600">Jenjang Pendidikan</span><span class="font-bold text-slate-800">: {{ $exam->jenjang ? 'Madrasah ' . $exam->jenjang : 'Seluruh Unit (MICXAM)' }}</span></div>
            </div>
            <div class="space-y-1">
                <div class="flex"><span class="w-32 font-bold text-slate-600">Guru Pengampu</span><span class="font-bold text-slate-800">: {{ $exam->teacher->name ?? Auth::user()->name }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-600">Total Peserta</span><span class="font-bold text-slate-800">: {{ $attempts->count() }} Siswa</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-600">Tanggal Cetak</span><span class="font-bold text-slate-800">: {{ now()->translatedFormat('d F Y H:i') }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-600">Total Soal</span><span class="font-bold text-slate-800">: {{ $totalQuestions ?? 0 }} soal ({{ $mcqMax ?? 0 }} PG + {{ $essayMax ?? 0 }} Essay)</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-600">Nilai Maksimal</span><span class="font-bold text-slate-800">: 100 poin</span></div>
            </div>
        </div>

        <!-- Tabel Rekapitulasi Nilai Siswa -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-left text-xs border border-slate-300 border-collapse">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 uppercase font-black text-[11px] border-b border-slate-300">
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-10">No</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-28">NIS</th>
                        <th class="py-2.5 px-3 border border-slate-300">Nama Lengkap Siswa</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-24">Kelas</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-16">Nilai PG (%)</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-16">Essay (%)</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-20">Total Nilai</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-28">Pelanggaran</th>
                        <th class="py-2.5 px-3 border border-slate-300 text-center w-24">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-sans">
                    @php
                        $scores = [];
                    @endphp
                    @forelse($attempts as $index => $attempt)
                        @php
                            $student = $attempt->student;
                            $finalScore = (float) ($attempt->score ?? 0);
                            $scores[] = $finalScore;
                            $vCount = (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0);
                        @endphp
                        <tr class="{{ $index % 2 === 1 ? 'bg-slate-50/70' : 'bg-white' }}">
                            <td class="py-2 px-3 border border-slate-300 text-center font-bold text-slate-600">{{ $index + 1 }}</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-mono">{{ $student->nis ?? '-' }}</td>
                            <td class="py-2 px-3 border border-slate-300 font-bold text-slate-900">{{ $student->name ?? 'Siswa' }}</td>
                            <td class="py-2 px-3 border border-slate-300 text-center">{{ $student->kelas ?? '-' }}</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-bold">{{ $attempt->mcq_score ?? 0 }}%</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-bold">{{ $attempt->essay_score ?? 0 }}%</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-black text-slate-900 bg-slate-100/50">
                                {{ $finalScore }}
                            </td>
                            <td class="py-2 px-3 border border-slate-300 text-center">
                                @if($vCount > 0)
                                    <span class="text-rose-700 font-bold">{{ $vCount }} kali</span>
                                @else
                                    <span class="text-emerald-700 font-semibold">0 (Tertib)</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-bold text-xs">
                                <span class="px-2 py-0.5 rounded text-[11px] {{ $attempt->final_status_badge_class }}">
                                    {{ $attempt->final_status_label }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center text-slate-400 italic">
                                Belum ada siswa yang menyelesaikan ujian ini.
                            </td>
                        </tr>
                    @endforelse

                    @if(!empty($scores))
                        <tr class="bg-slate-100 font-bold border-t-2 border-slate-400">
                            <td colspan="6" class="py-2 px-3 border border-slate-300 text-right uppercase">Rata-rata Nilai:</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-black text-slate-900">
                                {{ number_format(array_sum($scores) / count($scores), 2) }}
                            </td>
                            <td colspan="2" class="py-2 px-3 border border-slate-300"></td>
                        </tr>
                        <tr class="bg-slate-100 font-bold">
                            <td colspan="6" class="py-2 px-3 border border-slate-300 text-right uppercase">Nilai Tertinggi:</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-black text-emerald-800">
                                {{ max($scores) }}
                            </td>
                            <td colspan="2" class="py-2 px-3 border border-slate-300"></td>
                        </tr>
                        <tr class="bg-slate-100 font-bold">
                            <td colspan="6" class="py-2 px-3 border border-slate-300 text-right uppercase">Nilai Terendah:</td>
                            <td class="py-2 px-3 border border-slate-300 text-center font-black text-rose-800">
                                {{ min($scores) }}
                            </td>
                            <td colspan="2" class="py-2 px-3 border border-slate-300"></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <!-- Kolom Tanda Tangan Resmi -->
        <div class="grid grid-cols-2 gap-8 text-xs font-sans mt-8 pt-4">
            <div class="text-center space-y-16">
                <div>
                    <p class="text-slate-600">Mengetahui,</p>
                    <p class="font-extrabold uppercase text-slate-800">{{ \App\Models\InstitutionSetting::getPimpinan()['jabatan'] }}</p>
                </div>
                <div>
                    <p class="font-extrabold underline underline-offset-4 text-slate-900">{{ \App\Models\InstitutionSetting::getPimpinan()['nama'] }}{{ \App\Models\InstitutionSetting::getPimpinan()['gelar'] ? ', ' . \App\Models\InstitutionSetting::getPimpinan()['gelar'] : '' }}</p>
                    <p class="text-[11px] text-slate-500">NIP/NIY. {{ \App\Models\InstitutionSetting::getPimpinan()['nip_niy'] }}</p>
                </div>
            </div>

            <div class="text-center space-y-16">
                <div>
                    <p class="text-slate-600">Dibuat di Tempat, {{ now()->translatedFormat('d F Y') }}</p>
                    <p class="font-extrabold uppercase text-slate-800">Guru Mata Pelajaran</p>
                </div>
                <div>
                    <p class="font-extrabold underline underline-offset-4 text-slate-900">{{ $exam->teacher->name ?? Auth::user()->name }}</p>
                    <p class="text-[11px] text-slate-500">NIP / ID: {{ $exam->teacher->nip ?? Auth::user()->nip ?? '-' }}</p>
                </div>
            </div>
        </div>

    </div>

</body>
</html>

