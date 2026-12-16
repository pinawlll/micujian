<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Peserta Ujian</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1a1a1a; }
        .card { width: 180mm; height: 250mm; border: 2px solid #174D3A; border-radius: 8px; padding: 8mm; box-sizing: border-box; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 6mm; border-bottom: 1px solid #cbd5e1; padding-bottom: 2mm; }
        .header h1 { font-size: 14px; margin: 0 0 2mm 0; color: #174D3A; }
        .header p { margin: 1mm 0; font-size: 9px; color: #555; }
        .field { display: flex; justify-content: space-between; padding: 1.5mm 0; border-bottom: 1px dashed #cbd5e1; }
        .field span { font-weight: bold; color: #1a1a1a; }
        .field span:last-child { color: #555; }
        .footer { text-align: center; margin-top: 4mm; font-size: 8px; color: #777; }
    </style>
</head>
<body>
    @foreach ($users as $u)
    <div class="card">
        @php $pimpinan = \App\Models\InstitutionSetting::getPimpinan(); @endphp
        <div class="header">
            <h1>KARTU PESERTA UJIAN</h1>
            <p>{{ $pimpinan['jabatan'] }}</p>
            <p>{{ $pimpinan['instansi'] }}</p>
        </div>
        <div class="field"><span>Nama Lengkap</span><span>{{ $u->name }}</span></div>
        <div class="field"><span>NIS</span><span>{{ $u->nis ?? '-' }}</span></div>
        <div class="field"><span>Kelas / Jenjang</span><span>{{ $u->kelas ?? '-' }} / {{ $u->jenjang ?? '-' }}</span></div>
        <div class="field"><span>Password</span><span class="password">{{ $u->plain_password ?? '-' }}</span></div>
        <div class="footer">Dicetak oleh Sistem Ujian Berbasis Komputer MIC Samarinda | {{ $pimpinan['nama'] }}{{ $pimpinan['gelar'] ? ', ' . $pimpinan['gelar'] : '' }} — {{ $pimpinan['nip_niy'] }}</div>
    </div>
    @endforeach
</body>
</html>
