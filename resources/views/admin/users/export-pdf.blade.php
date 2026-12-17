<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Akun MIC</title>
    <style>
        @page { margin: 1cm; size: A4 landscape; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #27352F; margin: 0; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; border-bottom: 2.5px solid #174D3A; padding-bottom: 6px; }
        .header-table td { border: none; padding: 2px 4px; vertical-align: middle; }
        .header-logo { width: 42px; height: 42px; }
        .header-title { text-align: center; }
        .header-title h1 { margin: 0; font-size: 15px; font-weight: bold; color: #174D3A; }
        .header-title p { margin: 2px 0; font-size: 9.5px; color: #27352F; }
        .class-block { margin-top: 12px; page-break-inside: avoid; }
        .class-heading { background: #DCE8DF; border-left: 4px solid #174D3A; border-bottom: 1.5px solid #C6A45B; padding: 6px 10px; font-size: 11px; font-weight: bold; color: #27352F; }
        .class-heading span { float: right; color: #174D3A; font-size: 10px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 0; font-size: 9px; }
        table.data-table th, table.data-table td { border: 1px solid #DCE8DF; padding: 5px 4px; text-align: left; vertical-align: top; color: #27352F; }
        table.data-table th { background: #174D3A; color: #FFFFFF; font-weight: bold; text-align: center; }
        table.data-table tr:nth-child(even) { background: #F7F5ED; }
        .section-title { background: #DCE8DF !important; color: #27352F; font-weight: bold; text-align: left; border-color: #C6A45B; }
        .class-title { background: #F7F5ED !important; color: #174D3A; font-weight: bold; }
        .password-cell { font-family: monospace; font-weight: bold; color: #174D3A; text-align: center; }
        .summary-row td { font-weight: bold; background: #DCE8DF !important; color: #27352F; border-color: #C6A45B; }
        .overall-summary { margin-top: 12px; background: #174D3A; color: #FFFFFF; padding: 7px 12px; font-weight: bold; font-size: 10px; border-bottom: 3px solid #C6A45B; text-align: right; }
        .footer { margin-top: 12px; text-align: center; font-size: 9px; color: #27352F; }
    </style>
</head>
<body>
    @php
        $mode = $exportRole ?? null;
        $gurusList = $gurus ?? $users->where('role', 'guru')->values();
        $no = 1;
        $docTitle = match ($mode) {
            'guru' => 'REKAPITULASI AKUN GURU',
            'siswa' => !empty($exportScopeLabel)
                ? 'REKAPITULASI AKUN SISWA (' . strtoupper($exportScopeLabel) . ')'
                : 'REKAPITULASI AKUN SISWA',
            default => 'REKAPITULASI AKUN PENGGUNA (GURU & SISWA)',
        };
        $logoPath = public_path('images/logo.png');
        $logoDataUri = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;
    @endphp

    <table class="header-table">
        <tr>
            <td style="width: 55px; text-align: left;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo MIC" class="header-logo">
                @endif
            </td>
            <td class="header-title">
                <h1>{{ $docTitle }}</h1>
                <p>Pondok Pesantren MIC Samarinda</p>
                <p>Dicetak: {{ now()->translatedFormat('d F Y H:i') }}</p>
            </td>
            <td style="width: 55px;"></td>
        </tr>
    </table>

    @if ($mode === 'guru')
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 24%;">Nama Lengkap</th>
                    <th style="width: 15%;">NIP</th>
                    <th style="width: 20%;">Kelas Ajar</th>
                    <th style="width: 8%;">Role</th>
                    <th style="width: 12%;">Password</th>
                    <th style="width: 16%;">Email</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($gurusList as $guru)
                <tr>
                    <td style="text-align:center;">{{ $no++ }}</td>
                    <td>{{ $guru->name }}</td>
                    <td>{{ $guru->nip ?? '-' }}</td>
                    <td>
                        @if (is_array($guru->taught_classes) && count($guru->taught_classes) > 0)
                            {{ implode(', ', \App\Models\Exam::normalizeClassList($guru->taught_classes)) }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align:center;">{{ $guru->role }}</td>
                    <td class="password-cell">{{ $guru->plain_password ?? '-' }}</td>
                    <td>{{ $guru->email }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding: 14px;">Tidak ada akun Guru yang ditemukan.</td>
                </tr>
                @endforelse
                @if ($gurusList->count() > 0)
                <tr class="summary-row">
                    <td colspan="5" style="text-align:right;">Jumlah Total Akun Guru</td>
                    <td colspan="2" style="text-align:center;">{{ $gurusList->count() }} Akun Guru</td>
                </tr>
                @endif
            </tbody>
        </table>
    @elseif ($mode === 'siswa')
        @php
            $sectionsList = $siswaSections ?? collect();
            $totalSiswa = $sectionsList->sum(fn ($s) => $s['students']->count());
        @endphp

        @foreach ($sectionsList as $section)
            @php
                $classStudents = $section['students'];
                $rowNo = 1;
            @endphp
            <div class="class-block">
                <div class="class-heading">
                    {{ $section['label'] }}
                    <span>{{ $classStudents->count() }} Siswa</span>
                </div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">#</th>
                            <th style="width: 11%;">No. Peserta</th>
                            <th style="width: 21%;">Nama Lengkap</th>
                            <th style="width: 11%;">NIS</th>
                            <th style="width: 8%;">Jenjang</th>
                            <th style="width: 10%;">{{ !empty($isLulusExport) ? 'Tahun Lulus' : 'Kelas' }}</th>
                            <th style="width: 6%;">{{ !empty($isLulusExport) ? 'Status' : 'Role' }}</th>
                            <th style="width: 11%;">Password</th>
                            <th style="width: 18%;">Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classStudents as $siswa)
                        @php
                            $tahunLulus = $siswa->graduation_year ?: ($siswa->updated_at ? $siswa->updated_at->format('Y') : '-');
                        @endphp
                        <tr>
                            <td style="text-align:center;">{{ $rowNo++ }}</td>
                            <td class="password-cell">{{ $siswa->participant_number ?? '-' }}</td>
                            <td>{{ $siswa->name }}</td>
                            <td>{{ $siswa->nis ?? '-' }}</td>
                            <td style="text-align:center;">{{ $siswa->jenjang ?? '-' }}</td>
                            <td style="text-align:center;">{{ !empty($isLulusExport) ? $tahunLulus : ($siswa->kelas ?? '-') }}</td>
                            <td style="text-align:center;">{{ !empty($isLulusExport) ? 'Lulus' : $siswa->role }}</td>
                            <td class="password-cell">{{ $siswa->plain_password ?? '-' }}</td>
                            <td>{{ $siswa->email }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" style="text-align:center; padding: 10px; font-style: italic;">Belum ada siswa pada kelas ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach

        <div class="overall-summary">
            Total Keseluruhan: {{ $totalSiswa }} Akun Siswa ({{ $sectionsList->count() }} Kelas)
        </div>
    @else
        @php
            if (!isset($siswaGrouped)) {
                $orderMap = array_flip(\App\Models\Exam::getAllClasses());
                $siswaGrouped = $users->where('role', 'siswa')
                    ->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
                    ->sortKeysUsing(function ($a, $b) use ($orderMap) {
                        $ra = $orderMap[$a] ?? 999;
                        $rb = $orderMap[$b] ?? 999;
                        return $ra !== $rb ? ($ra <=> $rb) : strnatcasecmp((string) $a, (string) $b);
                    });
            }
            $totalSiswa = $siswaGrouped->sum(fn ($items) => $items->count());
            $totalExported = $gurusList->count() + $totalSiswa;
        @endphp
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">#</th>
                    <th style="width: 18%;">Nama Lengkap</th>
                    <th style="width: 11%;">NIP</th>
                    <th style="width: 10%;">NIS</th>
                    <th style="width: 7%;">Jenjang</th>
                    <th style="width: 14%;">Kelas / Kelas Ajar</th>
                    <th style="width: 6%;">Role</th>
                    <th style="width: 12%;">Password</th>
                    <th style="width: 18%;">Email</th>
                </tr>
            </thead>
            <tbody>
                @if ($gurusList->count() > 0)
                <tr>
                    <td colspan="9" class="section-title">DAFTAR AKUN GURU ({{ $gurusList->count() }} AKUN)</td>
                </tr>
                @foreach ($gurusList as $guru)
                <tr>
                    <td style="text-align:center;">{{ $no++ }}</td>
                    <td>{{ $guru->name }}</td>
                    <td>{{ $guru->nip ?? '-' }}</td>
                    <td style="text-align:center;">-</td>
                    <td style="text-align:center;">-</td>
                    <td>
                        @if (is_array($guru->taught_classes) && count($guru->taught_classes) > 0)
                            {{ implode(', ', \App\Models\Exam::normalizeClassList($guru->taught_classes)) }}
                        @else
                            -
                        @endif
                    </td>
                    <td style="text-align:center;">{{ $guru->role }}</td>
                    <td class="password-cell">{{ $guru->plain_password ?? '-' }}</td>
                    <td>{{ $guru->email }}</td>
                </tr>
                @endforeach
                @endif

                @if ($totalSiswa > 0)
                <tr>
                    <td colspan="9" class="section-title">DAFTAR AKUN SISWA ({{ $totalSiswa }} AKUN) - DIKELOMPOKKAN PER KELAS</td>
                </tr>
                @foreach ($siswaGrouped as $kelasName => $siswaList)
                <tr>
                    <td colspan="9" class="class-title">
                        {{ $kelasName ?: 'Belum Ditentukan' }} ({{ $siswaList->count() }} Siswa)
                    </td>
                </tr>
                @foreach ($siswaList as $siswa)
                <tr>
                    <td style="text-align:center;">{{ $no++ }}</td>
                    <td>{{ $siswa->name }}</td>
                    <td style="text-align:center;">-</td>
                    <td>{{ $siswa->nis ?? '-' }}</td>
                    <td style="text-align:center;">{{ $siswa->jenjang ?? '-' }}</td>
                    <td>{{ $siswa->kelas ?? '-' }}</td>
                    <td style="text-align:center;">{{ $siswa->role }}</td>
                    <td class="password-cell">{{ $siswa->plain_password ?? '-' }}</td>
                    <td>{{ $siswa->email }}</td>
                </tr>
                @endforeach
                @endforeach
                @endif

                @if ($totalExported === 0)
                <tr>
                    <td colspan="9" style="text-align:center; padding: 14px;">Tidak ada akun Guru atau Siswa yang ditemukan.</td>
                </tr>
                @else
                <tr class="summary-row">
                    <td colspan="7" style="text-align:right;">Jumlah Total Akun (Guru &amp; Siswa)</td>
                    <td colspan="2" style="text-align:center;">{{ $totalExported }} Akun ({{ $gurusList->count() }} Guru, {{ $totalSiswa }} Siswa)</td>
                </tr>
                @endif
            </tbody>
        </table>
    @endif

    <div class="footer">
        <p>Dokumen ini dicetak otomatis oleh Sistem Ujian Berbasis Komputer Pondok Pesantren MIC Samarinda.</p>
    </div>
</body>
</html>
