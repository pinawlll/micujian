@extends('layouts.app')

@section('title', 'Kartu Peserta Ujian — Admin MIC')

@section('content')
<div class="space-y-6 py-2">

    @include('admin._hero', [
        'badgeText' => 'Administrasi Akademik',
        'icon' => 'fa-solid fa-id-card',
        'title' => "Kartu Peserta Ujian ({$users->count()} Siswa)",
        'subtitle' => 'Preview desain template dan daftar kartu peserta otomatis berdasarkan data siswa di database (tersusun 6 kartu per halaman A4 saat dicetak).',
        'actions' => '<a href="' . route('admin.users.cards.pdf') . '" target="_blank" class="bg-pesantren-ivory hover:bg-pesantren-sage text-pesantren-charcoal font-extrabold px-4 py-3 rounded-2xl shadow-lg transition inline-flex items-center gap-2 text-xs"><i class="fa-solid fa-print text-pesantren-primary"></i><span>Buka / Cetak PDF</span></a>'
            . '<a href="' . route('admin.users.cards.pdf', ['download' => 1]) . '" class="bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-black px-5 py-3 rounded-2xl shadow-lg transition inline-flex items-center gap-2 text-xs hover:scale-105"><i class="fa-solid fa-download"></i><span>Unduh PDF</span></a>',
    ])

    <!-- Bagian 1: Contoh Template Kartu Peserta Ujian -->
    <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-pesantren-sage">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-pesantren-gold text-pesantren-charcoal flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-eye text-sm"></i>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Contoh Template Kartu Peserta Ujian</h2>
                    <p class="text-xs text-pesantren-charcoal/80">Ilustrasi tata letak kartu peserta resmi MIC (logo, watermark, foto siswa, nomor peserta, dan data pimpinan).</p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-pesantren-gold/25 text-pesantren-charcoal text-xs font-bold border border-pesantren-gold self-start sm:self-auto">
                Contoh Desain
            </span>
        </div>

        <div class="max-w-xl mx-auto">
            @include('admin.users._card_preview_item', [
                'u' => null,
                'pimpinan' => $pimpinan,
                'cardNoPeserta' => 'MIC-0000',
                'cardName' => 'Nama Lengkap Peserta',
                'cardNis' => '20260000',
                'cardBirthDate' => 'DD-MM-YYYY',
                'cardJenjang' => 'MTs / MA',
                'cardKelas' => 'Kelas 7–12',
            ])
        </div>
    </section>

    <!-- Bagian 2: Seluruh Kartu Peserta Siswa dari Database -->
    <section class="space-y-4">
        <div class="bg-pesantren-ivory/95 rounded-2xl shadow-sm border border-pesantren-sage px-5 py-3.5 flex items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif flex items-center gap-2">
                <i class="fa-solid fa-users text-pesantren-primary text-sm"></i>
                <span>Kartu Peserta Siswa Terdaftar</span>
            </h2>
            <span class="px-3 py-1 rounded-full bg-pesantren-sage text-pesantren-primary text-xs font-bold">
                {{ $users->count() }} Siswa
            </span>
        </div>

        @if($users->isEmpty())
            <div class="bg-pesantren-ivory/95 rounded-3xl p-10 text-center text-pesantren-charcoal/80 italic border border-pesantren-sage shadow-sm">
                Belum ada siswa terdaftar di database untuk dibuatkan kartu peserta.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($users as $u)
                    @include('admin.users._card_preview_item', [
                        'u' => $u,
                        'pimpinan' => $pimpinan,
                    ])
                @endforeach
            </div>
        @endif
    </section>

</div>
@endsection
