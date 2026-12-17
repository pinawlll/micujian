@php
    $noPeserta = $cardNoPeserta ?? ($u->participant_number ?: ('MIC-' . str_pad((string) ($u->id ?? 0), 4, '0', STR_PAD_LEFT)));
    $studentPhoto = $u ? ($u->avatar ?: $u->profile_photo) : null;
    $cardName = $cardName ?? ($u->name ?? '-');
    $cardNis = $cardNis ?? ($u->nis ?? '-');
    $cardBirthDate = $cardBirthDate ?? ($u && $u->tanggal_lahir ? \Carbon\Carbon::parse($u->tanggal_lahir)->format('d-m-Y') : '-');
    $cardJenjang = $cardJenjang ?? ($u->jenjang ?? '-');
    $cardKelas = $cardKelas ?? ($u->kelas ?? '-');
@endphp

<div class="bg-pesantren-ivory rounded-2xl border-2 border-pesantren-primary shadow-sm overflow-hidden flex flex-col justify-between">
    <!-- Card Header -->
    <div class="bg-pesantren-primary border-b-4 border-pesantren-gold px-4 py-3 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-pesantren-ivory border border-pesantren-gold p-1 flex items-center justify-center shrink-0">
                <img src="{{ asset('images/logo.png') }}" alt="Logo MIC" class="w-full h-full object-contain">
            </div>
            <div class="min-w-0">
                <h3 class="text-sm font-extrabold text-white tracking-wide leading-tight">KARTU PESERTA UJIAN</h3>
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
                         alt="Foto {{ $cardName }}"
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
                    <span class="font-semibold text-pesantren-charcoal text-xs text-right">{{ $cardName }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                    <span class="font-bold text-pesantren-primary text-xs">NIS</span>
                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $cardNis }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                    <span class="font-bold text-pesantren-primary text-xs">Tanggal Lahir</span>
                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $cardBirthDate }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-1 border-b border-pesantren-sage">
                    <span class="font-bold text-pesantren-primary text-xs">Jenjang</span>
                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $cardJenjang }}</span>
                </div>
                <div class="flex items-center justify-between gap-3 py-1">
                    <span class="font-bold text-pesantren-primary text-xs">Kelas</span>
                    <span class="font-semibold text-pesantren-charcoal text-xs">{{ $cardKelas }}</span>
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
