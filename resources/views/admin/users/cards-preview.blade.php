@extends('layouts.app')

@section('title', 'Kartu Peserta Ujian — Admin MIC')

@section('content')
<div class="space-y-6 py-2">

    @include('admin._hero', [
        'badgeText' => 'Administrasi Akademik',
        'icon' => 'fa-solid fa-id-card',
        'title' => "Kartu Peserta Ujian ({$users->count()} Siswa)",
        'subtitle' => 'Preview kartu peserta otomatis berdasarkan data siswa di database (tersusun 6 kartu per halaman A4 saat dicetak).',
        'actions' => '<a href="' . route('admin.users.cards.pdf') . '" target="_blank" class="bg-pesantren-ivory hover:bg-pesantren-sage text-pesantren-charcoal font-extrabold px-4 py-3 rounded-2xl shadow-lg transition inline-flex items-center gap-2 text-xs"><i class="fa-solid fa-print text-pesantren-primary"></i><span>Buka / Cetak PDF</span></a>'
            . '<a href="' . route('admin.users.cards.pdf', ['download' => 1]) . '" class="bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-black px-5 py-3 rounded-2xl shadow-lg transition inline-flex items-center gap-2 text-xs hover:scale-105"><i class="fa-solid fa-download"></i><span>Unduh PDF</span></a>',
    ])

    <!-- Preview Grid Kartu Peserta -->
    @if($users->isEmpty())
        <div class="bg-pesantren-ivory/95 rounded-3xl p-10 text-center text-pesantren-charcoal/80 italic border border-pesantren-sage shadow-sm">
            Belum ada siswa terdaftar di database untuk dibuatkan kartu peserta.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($users as $u)
                @php
                    $noPeserta = $u->participant_number ?: ('MIC-' . str_pad((string) $u->id, 4, '0', STR_PAD_LEFT));
                    $studentPhoto = $u->avatar ?: $u->profile_photo;
                @endphp
                <div class="bg-pesantren-ivory rounded-2xl border-2 border-pesantren-primary shadow-sm overflow-hidden flex flex-col justify-between">
                    <!-- Card Header -->
                    <div class="bg-pesantren-primary border-b-4 border-pesantren-gold px-4 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-lg bg-pesantren-ivory border border-pesantren-gold p-1 flex items-center justify-center shrink-0">
                                <img src="{{ asset('images/logo.png') }}" alt="Logo MIC" class="w-full h-full object-contain">
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm font-extrabold text-white tracking-wide leading-tight">KARTU PESERTA UJIAN</h2>
                                <p class="text-[11px] text-pesantren-sage truncate">{{ $pimpinan['instansi'] ?? 'Pondok Pesantren MIC Samarinda' }}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded bg-pesantren-gold text-pesantren-charcoal text-xs font-extrabold shrink-0">
                            {{ $noPeserta }}
                        </span>
                    </div>

                    <!-- Card Body -->
                    <div class="relative overflow-hidden p-4 text-sm">
                        <img src="{{ asset('images/logo.png') }}"
                             alt=""
                             aria-hidden="true"
                             class="pointer-events-none select-none absolute inset-0 m-auto w-32 h-32 object-contain opacity-10 z-0">
                        <div class="relative z-10 flex items-start gap-4">
                            <!-- Foto Siswa -->
                            <div class="w-20 h-24 rounded-lg border-2 border-pesantren-primary bg-pesantren-sage overflow-hidden shrink-0 flex items-center justify-center shadow-xs">
                                @if($studentPhoto)
                                    <img src="{{ asset('storage/' . $studentPhoto) }}"
                                         alt="Foto {{ $u->name }}"
                                         class="w-full h-full object-cover"
                                         onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                    <div class="hidden flex-col items-center justify-center text-pesantren-primary text-center px-1">
                                        <i class="fa-solid fa-user text-xl mb-1"></i>
                                        <span class="text-[9px] font-bold uppercase tracking-wider">Pas Foto</span>
                                    </div>
                                @else
                                    <div class="flex flex-col items-center justify-center text-pesantren-primary text-center px-1">
                                        <i class="fa-solid fa-user text-xl mb-1"></i>
                                        <span class="text-[9px] font-bold uppercase tracking-wider">Pas Foto</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Informasi Peserta -->
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                                    <span class="font-bold text-pesantren-primary text-xs">No. Peserta</span>
                                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $noPeserta }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                                    <span class="font-bold text-pesantren-primary text-xs">Nama Lengkap</span>
                                    <span class="font-semibold text-pesantren-charcoal text-xs text-right">{{ $u->name }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                                    <span class="font-bold text-pesantren-primary text-xs">NIS</span>
                                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $u->nis ?? '-' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                                    <span class="font-bold text-pesantren-primary text-xs">Jenjang</span>
                                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $u->jenjang ?? '-' }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-3 py-1">
                                    <span class="font-bold text-pesantren-primary text-xs">Kelas</span>
                                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $u->kelas ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="bg-pesantren-sage border-t border-pesantren-gold px-4 py-2 text-[11px] text-pesantren-charcoal text-center">
                        {{ $pimpinan['jabatan'] ?? 'Ketua Pimpinan' }}: {{ $pimpinan['nama'] ?? 'Ketua Pimpinan MIC' }}{{ !empty($pimpinan['gelar']) ? ', ' . $pimpinan['gelar'] : '' }}
                        @if(!empty($pimpinan['nip_niy']))
                            &bull; NIY/NIP: {{ $pimpinan['nip_niy'] }}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>
@endsection
