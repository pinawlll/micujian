<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Peserta Ujian — MIC</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 8mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            color: #27352F;
            margin: 0;
            padding: 0;
        }
        .page-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 4mm 5mm;
            table-layout: fixed;
        }
        .grid-cell {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
        }
        .id-card {
            width: 100%;
            height: 67mm;
            background-color: #F7F5ED;
            border: 1.5pt solid #174D3A;
            border-radius: 6px;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .card-header {
            width: 100%;
            background-color: #174D3A;
            border-bottom: 2.5pt solid #C6A45B;
            border-collapse: collapse;
        }
        .card-header td {
            padding: 2.5mm 3mm;
            vertical-align: middle;
        }
        .logo-cell {
            width: 11mm;
            text-align: center;
        }
        .logo-box {
            width: 9.5mm;
            height: 9.5mm;
            background-color: #F7F5ED;
            border: 1pt solid #C6A45B;
            border-radius: 4px;
            padding: 0.7mm;
            text-align: center;
        }
        .logo-box img {
            width: 8mm;
            height: 8mm;
        }
        .title-cell {
            color: #FFFFFF;
        }
        .title-main {
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #FFFFFF;
            margin: 0;
        }
        .title-sub {
            font-size: 7.2px;
            color: #DCE8DF;
            margin: 0.5mm 0 0 0;
        }
        .peserta-badge {
            background-color: #C6A45B;
            color: #27352F;
            font-size: 7px;
            font-weight: bold;
            padding: 1mm 2mm;
            border-radius: 3px;
            text-align: center;
            white-space: nowrap;
        }
        .card-body {
            position: relative;
            padding: 3mm 3.5mm 2.5mm 3.5mm;
        }
        .watermark-logo {
            position: absolute;
            top: 2.5mm;
            left: 50%;
            margin-left: -16mm;
            width: 32mm;
            height: 32mm;
            opacity: 0.10;
            z-index: 0;
        }
        .info-table {
            position: relative;
            z-index: 1;
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .body-layout {
            position: relative;
            z-index: 1;
            width: 100%;
            border-collapse: collapse;
        }
        .photo-cell {
            width: 22mm;
            vertical-align: top;
            padding-right: 3mm;
        }
        .student-photo-box {
            width: 20mm;
            height: 25mm;
            border: 1pt solid #174D3A;
            border-radius: 4px;
            background-color: #DCE8DF;
            overflow: hidden;
            text-align: center;
        }
        .student-photo-box img {
            width: 20mm;
            height: 25mm;
            object-fit: cover;
        }
        .photo-placeholder {
            padding-top: 6mm;
            font-size: 7px;
            font-weight: bold;
            color: #174D3A;
            line-height: 1.4;
        }
        .photo-placeholder-init {
            font-size: 13px;
            font-weight: bold;
            color: #174D3A;
            margin-bottom: 1mm;
        }
        .info-table td {
            padding: 1.15mm 0.5mm;
            border-bottom: 0.6pt solid #DCE8DF;
            vertical-align: middle;
            font-size: 8px;
        }
        .info-table tr:last-child td {
            border-bottom: none;
        }
        .info-label {
            width: 22mm;
            font-weight: bold;
            color: #174D3A;
        }
        .info-sep {
            width: 3mm;
            text-align: center;
            color: #174D3A;
            font-weight: bold;
        }
        .info-val {
            color: #27352F;
            font-weight: 600;
            word-wrap: break-word;
        }
        .card-footer {
            background-color: #DCE8DF;
            border-top: 1pt solid #C6A45B;
            padding: 1.5mm 3mm;
            font-size: 6.7px;
            color: #27352F;
            text-align: center;
        }
        .empty-msg {
            text-align: center;
            padding: 20mm;
            font-size: 11px;
            color: #27352F;
            background-color: #F7F5ED;
            border: 1pt solid #DCE8DF;
            border-radius: 6px;
        }
    </style>
</head>
<body>
    @php
        $pimpinan = \App\Models\InstitutionSetting::getPimpinan();
        $logoPath = public_path('images/logo.png');
        $logoDataUri = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;
        $pages = $users->chunk(6);
    @endphp

    @forelse ($pages as $pageUsers)
        <table class="page-grid {{ !$loop->last ? 'page-break' : '' }}">
            @foreach ($pageUsers->chunk(2) as $rowUsers)
                <tr>
                    @foreach ($rowUsers as $u)
                        @php
                            $noPeserta = $u->participant_number ?: ('MIC-' . str_pad((string) $u->id, 4, '0', STR_PAD_LEFT));
                            $avatarRel = $u->avatar ?: $u->profile_photo;
                            $photoDataUri = null;
                            if ($avatarRel && \Illuminate\Support\Facades\Storage::disk('public')->exists($avatarRel)) {
                                $photoBytes = \Illuminate\Support\Facades\Storage::disk('public')->get($avatarRel);
                                $ext = strtolower(pathinfo($avatarRel, PATHINFO_EXTENSION) ?: 'jpg');
                                $mime = $ext === 'png' ? 'image/png' : ($ext === 'webp' ? 'image/webp' : 'image/jpeg');
                                $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode($photoBytes);
                            }
                            $initials = collect(explode(' ', trim((string) $u->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                                ->implode('');
                        @endphp
                        <td class="grid-cell">
                            <div class="id-card">
                                <table class="card-header">
                                    <tr>
                                        <td class="logo-cell">
                                            <div class="logo-box">
                                                @if ($logoDataUri)
                                                    <img src="{{ $logoDataUri }}" alt="Logo MIC">
                                                @endif
                                            </div>
                                        </td>
                                        <td class="title-cell">
                                            <div class="title-main">KARTU PESERTA UJIAN</div>
                                            <div class="title-sub">{{ $pimpinan['instansi'] ?? 'Pondok Pesantren MIC Samarinda' }}</div>
                                        </td>
                                        <td style="text-align: right; width: 22mm;">
                                            <span class="peserta-badge">{{ $noPeserta }}</span>
                                        </td>
                                    </tr>
                                </table>

                                <div class="card-body">
                                    @if ($logoDataUri)
                                        <img src="{{ $logoDataUri }}" alt="" class="watermark-logo">
                                    @endif
                                    <table class="body-layout">
                                        <tr>
                                            <td class="photo-cell">
                                                <div class="student-photo-box">
                                                    @if ($photoDataUri)
                                                        <img src="{{ $photoDataUri }}" alt="Foto {{ $u->name }}">
                                                    @else
                                                        <div class="photo-placeholder">
                                                            <div class="photo-placeholder-init">{{ $initials ?: 'MIC' }}</div>
                                                            <div>PAS FOTO</div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </td>
                                            <td style="vertical-align: top;">
                                                <table class="info-table">
                                                    <tr>
                                                        <td class="info-label">No. Peserta</td>
                                                        <td class="info-sep">:</td>
                                                        <td class="info-val">{{ $noPeserta }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="info-label">Nama Lengkap</td>
                                                        <td class="info-sep">:</td>
                                                        <td class="info-val">{{ $u->name }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="info-label">NIS</td>
                                                        <td class="info-sep">:</td>
                                                        <td class="info-val">{{ $u->nis ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="info-label">Tanggal Lahir</td>
                                                        <td class="info-sep">:</td>
                                                        <td class="info-val">{{ $u->tanggal_lahir ? \Carbon\Carbon::parse($u->tanggal_lahir)->format('d-m-Y') : '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="info-label">Jenjang</td>
                                                        <td class="info-sep">:</td>
                                                        <td class="info-val">{{ $u->jenjang ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="info-label">Kelas</td>
                                                        <td class="info-sep">:</td>
                                                        <td class="info-val">{{ $u->kelas ?? '-' }}</td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    </table>
                                </div>

                                <div class="card-footer">
                                    {{ $pimpinan['jabatan'] ?? 'Ketua Pimpinan' }}: {{ $pimpinan['nama'] ?? 'Ketua Pimpinan MIC' }}{{ !empty($pimpinan['gelar']) ? ', ' . $pimpinan['gelar'] : '' }}
                                    @if(!empty($pimpinan['nip_niy']))
                                        &bull; NIY/NIP: {{ $pimpinan['nip_niy'] }}
                                    @endif
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if ($rowUsers->count() === 1)
                        <td class="grid-cell"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @empty
        <div class="empty-msg">Belum ada data peserta ujian (siswa) untuk dicetak.</div>
    @endforelse
</body>
</html>
