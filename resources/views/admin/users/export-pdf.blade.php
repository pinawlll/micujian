<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Akun MIC</title>
    <style>
        @page { margin: 1cm; size: A4 landscape; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1a1a1a; margin: 0; }
        .header { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #174D3A; padding-bottom: 6px; }
        .header h1 { margin: 0; font-size: 16px; font-weight: bold; color: #174D3A; }
        .header p { margin: 2px 0; font-size: 10px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 9px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 4px; text-align: left; vertical-align: top; }
        th { background: #174D3A; color: #fff; font-weight: bold; text-align: center; }
        tr:nth-child(even) { background: #f8fafc; }
        .section-title { background: #DCE8DF !important; color: #174D3A; font-weight: bold; text-align: center; }
        .class-title { background: #e2eef8 !important; color: #1e3a5f; font-weight: bold; }
        .password-cell { font-family: monospace; font-weight: bold; color: #174D3A; text-align: center; }
        .footer { margin-top: 12px; text-align: center; font-size: 9px; color: #666; }
    </style>
</head>
<body>
    <div class="header">
        <h1>REKAPITULASI AKUN PENGGUNA (GURU &amp; SISWA)</h1>
        <p>Pondok Pesantren MIC Samarinda</p>
        <p>Dicetak: {{ now()->translatedFormat('d F Y H:i') }}</p>
    </div>

    @php
        $gurusList = $gurus ?? $users->where('role', 'guru')->values();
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
        $no = 1;
    @endphp

    <table>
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
                <td colspan="9" style="text-align:center; padding: 14px; color: #64748b;">Tidak ada akun Guru atau Siswa yang ditemukan.</td>
            </tr>
            @else
            <tr style="font-weight:bold; background: #f1f5f9;">
                <td colspan="7" style="text-align:right;">Jumlah Total Akun (Guru &amp; Siswa)</td>
                <td colspan="2" style="text-align:center;">{{ $totalExported }} Akun ({{ $gurusList->count() }} Guru, {{ $totalSiswa }} Siswa)</td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        <p>Dokumen ini dicetak otomatis oleh Sistem Ujian Berbasis Komputer Pondok Pesantren MIC Samarinda.</p>
    </div>
</body>
</html>
