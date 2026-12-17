@extends('layouts.app')

@section('title', 'Kartu Peserta Ujian — MIC')

@section('content')
<div class="max-w-2xl mx-auto py-6 px-4 sm:px-6 lg:px-8 space-y-6">

    <!-- Header & Navigasi -->
    <div class="bg-pesantren-ivory rounded-2xl shadow-sm border border-pesantren-sage p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-pesantren-primary hover:text-pesantren-charcoal transition">
                <i class="fas fa-arrow-left"></i>
                <span>Kembali ke Dashboard Siswa</span>
            </a>
            <h1 class="text-2xl font-bold text-pesantren-charcoal font-serif mt-2 flex items-center gap-2.5">
                <i class="fas fa-id-card text-pesantren-primary"></i>
                <span>Kartu Peserta Ujian</span>
            </h1>
            <p class="text-xs text-pesantren-charcoal/80 mt-1">
                Kartu identitas resmi peserta ujian Pondok Pesantren MIC atas nama Anda.
            </p>
        </div>

        <a href="{{ route('student.card.pdf') }}"
           class="inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-semibold rounded-lg px-4 py-2.5 hover:bg-pesantren-primary/90 shadow-sm transition shrink-0">
            <i class="fas fa-download"></i>
            <span>Unduh PDF</span>
        </a>
    </div>

    <!-- ID Card Peserta Milik Siswa -->
    <div class="bg-pesantren-ivory rounded-2xl border-2 border-pesantren-primary shadow-md overflow-hidden">
        <!-- Card Header -->
        <div class="bg-pesantren-primary border-b-4 border-pesantren-gold px-5 py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-xl bg-pesantren-ivory border border-pesantren-gold p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo MIC" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <h2 class="text-base font-extrabold text-white tracking-wide leading-tight">KARTU PESERTA UJIAN</h2>
                    <p class="text-xs text-pesantren-sage truncate mt-0.5">{{ $pimpinan['instansi'] ?? 'Pondok Pesantren MIC Samarinda' }}</p>
                </div>
            </div>
            <span class="px-3 py-1.5 rounded-lg bg-pesantren-gold text-pesantren-charcoal text-xs font-extrabold shrink-0">
                {{ $noPeserta }}
            </span>
        </div>

        @php
            $studentPhoto = $user->avatar ?: $user->profile_photo;
        @endphp

        <!-- Card Body -->
        <div class="relative overflow-hidden p-6 text-sm">
            <img src="{{ asset('images/logo.png') }}"
                 alt=""
                 aria-hidden="true"
                 class="pointer-events-none select-none absolute inset-0 m-auto w-40 h-40 object-contain opacity-10 z-0">
            <div class="relative z-10 flex flex-col sm:flex-row items-center sm:items-start gap-5">
                <!-- Foto Siswa -->
                <div class="w-24 h-32 rounded-xl border-2 border-pesantren-primary bg-pesantren-sage overflow-hidden shrink-0 flex items-center justify-center shadow-sm">
                    @if($studentPhoto)
                        <img src="{{ asset('storage/' . $studentPhoto) }}"
                             alt="Foto {{ $user->name }}"
                             class="w-full h-full object-cover"
                             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                        <div class="hidden flex-col items-center justify-center text-pesantren-primary text-center px-2">
                            <i class="fas fa-user text-2xl mb-1.5"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider">Pas Foto</span>
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center text-pesantren-primary text-center px-2">
                            <i class="fas fa-user text-2xl mb-1.5"></i>
                            <span class="text-[10px] font-bold uppercase tracking-wider">Pas Foto</span>
                        </div>
                    @endif
                </div>

                <!-- Informasi Peserta -->
                <div class="flex-1 w-full min-w-0 space-y-3">
                    <div class="flex items-center justify-between gap-4 py-2 border-b border-pesantren-sage">
                        <span class="font-bold text-pesantren-primary">No. Peserta</span>
                        <span class="font-bold text-pesantren-charcoal">{{ $noPeserta }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2 border-b border-pesantren-sage">
                        <span class="font-bold text-pesantren-primary">Nama Lengkap</span>
                        <span class="font-semibold text-pesantren-charcoal text-right">{{ $user->name }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2 border-b border-pesantren-sage">
                        <span class="font-bold text-pesantren-primary">NIS</span>
                        <span class="font-semibold text-pesantren-charcoal">{{ $user->nis ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2 border-b border-pesantren-sage">
                        <span class="font-bold text-pesantren-primary">Tanggal Lahir</span>
                        <span class="font-semibold text-pesantren-charcoal">{{ $user->tanggal_lahir ? \Carbon\Carbon::parse($user->tanggal_lahir)->format('d-m-Y') : '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2 border-b border-pesantren-sage">
                        <span class="font-bold text-pesantren-primary">Jenjang</span>
                        <span class="font-semibold text-pesantren-charcoal">{{ $user->jenjang ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-2">
                        <span class="font-bold text-pesantren-primary">Kelas</span>
                        <span class="font-semibold text-pesantren-charcoal">{{ $user->kelas ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Footer -->
        <div class="bg-pesantren-sage border-t-2 border-pesantren-gold px-5 py-3 text-xs text-pesantren-charcoal text-center">
            {{ $pimpinan['jabatan'] ?? 'Ketua Pimpinan' }}: {{ $pimpinan['nama'] ?? 'Ketua Pimpinan MIC' }}{{ !empty($pimpinan['gelar']) ? ', ' . $pimpinan['gelar'] : '' }}
            @if(!empty($pimpinan['nip_niy']))
                &bull; NIY/NIP: {{ $pimpinan['nip_niy'] }}
            @endif
        </div>
    </div>

</div>
@endsection
