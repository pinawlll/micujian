@extends('layouts.app')

@section('title', 'Daftar Akun Siswa — MIC')

@section('content')
<div class="space-y-6 py-2">

    @php
        $siswaHeroTitle = 'Daftar Akun Siswa';
        if (!empty($isLulusView)) {
            $siswaHeroTitle .= !empty($lulusJenjang)
                ? " — Lulusan {$lulusJenjang} (" . ($lulusCounts[$lulusJenjang] ?? 0) . ")"
                : " — Siswa Lulus ({$lulusCount})";
        } elseif ($selectedJenjang && $selectedKelas) {
            $siswaHeroTitle .= " — {$selectedJenjang} ({$selectedKelas})";
        } elseif ($selectedJenjang) {
            $siswaHeroTitle .= " — Jenjang {$selectedJenjang}";
        } else {
            $siswaHeroTitle .= " ({$totalSiswa})";
        }
    @endphp

    @include('admin._hero', [
        'badgeText' => 'Manajemen Akun Siswa',
        'icon' => 'fa-solid fa-user-graduate',
        'title' => $siswaHeroTitle,
        'subtitle' => 'Telusuri akun siswa secara bertahap berdasarkan jenjang MTs / MA dan kelas, kelola data, atau ekspor dokumen.',
        'actions' => '<a href="' . route('admin.users.create') . '" class="bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-black px-5 py-3 rounded-2xl shadow-lg transition duration-200 inline-flex items-center gap-2 text-xs hover:scale-105"><i class="fa-solid fa-user-plus text-sm"></i><span>Tambah Akun</span></a>',
    ])

    <!-- Breadcrumb & Navigasi Tahapan -->
    @if ($selectedJenjang || $hasSearch || !empty($isLulusView))
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
            <a href="{{ route('admin.users.siswas') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-pesantren-ivory/95 border border-pesantren-sage text-pesantren-charcoal hover:bg-pesantren-sage transition shadow-xs">
                <i class="fa-solid fa-layer-group text-pesantren-primary"></i>
                <span>Pilih Jenjang</span>
            </a>
            @if ($selectedJenjang && $selectedKelas)
                <a href="{{ route('admin.users.siswas', ['jenjang' => $selectedJenjang]) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-pesantren-sage text-pesantren-charcoal hover:bg-pesantren-sage/80 transition shadow-xs">
                    <i class="fa-solid fa-arrow-left text-pesantren-primary"></i>
                    <span>Kembali ke Pilihan Kelas ({{ $selectedJenjang }})</span>
                </a>
            @endif
        </div>
    </div>
    @endif

    <!-- Pencarian & Export Siswa -->
    <div class="bg-pesantren-ivory/95 rounded-2xl shadow-sm border border-pesantren-sage p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.users.siswas') }}" class="flex-1 w-full">
            @if (!empty($isLulusView))
                <input type="hidden" name="status" value="lulus">
                @if (!empty($lulusJenjang))
                    <input type="hidden" name="lulus_jenjang" value="{{ $lulusJenjang }}">
                @endif
            @endif
            @if ($selectedJenjang)
                <input type="hidden" name="jenjang" value="{{ $selectedJenjang }}">
            @endif
            @if ($selectedKelas)
                <input type="hidden" name="kelas" value="{{ $selectedKelas }}">
            @endif
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-pesantren-charcoal/60 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') ?? '' }}"
                           class="w-full rounded-xl border border-pesantren-primary/30 bg-white pl-10 pr-4 py-2.5 text-sm text-pesantren-charcoal focus:outline-none focus:ring-2 focus:ring-pesantren-primary"
                           placeholder="Cari NIS / No. Peserta / Nama / Email Siswa...">
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl px-5 py-2.5 hover:bg-pesantren-primary/90 transition">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>Cari</span>
                    </button>
                    @if($hasSearch)
                        <a href="{{ route('admin.users.siswas', array_filter(['status' => !empty($isLulusView) ? 'lulus' : null, 'lulus_jenjang' => $lulusJenjang ?? null, 'jenjang' => $selectedJenjang, 'kelas' => $selectedKelas])) }}"
                           class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 bg-pesantren-sage text-pesantren-charcoal text-xs sm:text-sm font-bold rounded-xl px-4 py-2.5 hover:bg-pesantren-sage/80 transition">
                            <i class="fa-solid fa-xmark text-xs"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @php
            $exportParams = array_merge(
                ['role' => 'siswa'],
                array_filter([
                    'status' => !empty($isLulusView) ? 'lulus' : null,
                    'lulus_jenjang' => !empty($isLulusView) ? ($lulusJenjang ?? null) : null,
                    'search' => request('search'),
                    'jenjang' => $selectedJenjang,
                    'kelas' => $selectedKelas,
                ])
            );
            $exportLabel = !empty($isLulusView)
                ? (!empty($lulusJenjang) ? "Lulusan {$lulusJenjang}" : 'Siswa Lulus')
                : ($selectedKelas ? $selectedKelas : ($selectedJenjang ? $selectedJenjang : 'Siswa'));
        @endphp
        <div class="flex items-center gap-2 shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-pesantren-sage">
            <span class="text-xs font-bold text-pesantren-charcoal/80 mr-1">
                Export {{ $exportLabel }}:
            </span>
            <a href="{{ route('admin.users.export.excel', $exportParams) }}"
               class="inline-flex items-center gap-1.5 bg-pesantren-sage text-pesantren-charcoal border border-pesantren-primary/25 text-xs sm:text-sm font-bold rounded-xl px-3.5 py-2 hover:bg-pesantren-sage/75 transition">
                <i class="fa-solid fa-file-excel text-pesantren-primary"></i>
                <span>Excel</span>
            </a>
            <a href="{{ route('admin.users.export.pdf', $exportParams) }}"
               target="_blank"
               class="inline-flex items-center gap-1.5 bg-pesantren-sage text-pesantren-charcoal border border-pesantren-primary/25 text-xs sm:text-sm font-bold rounded-xl px-3.5 py-2 hover:bg-pesantren-sage/75 transition">
                <i class="fa-solid fa-file-pdf text-pesantren-primary"></i>
                <span>PDF</span>
            </a>
        </div>
    </div>

    @if (!empty($isLulusView))
        <!-- Kategori Lulusan MTs & MA -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.users.siswas', array_filter(['status' => 'lulus', 'search' => request('search')])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition border {{ empty($lulusJenjang) ? 'bg-pesantren-primary text-white border-pesantren-primary shadow-sm' : 'bg-pesantren-ivory/95 text-pesantren-charcoal border-pesantren-sage hover:bg-pesantren-sage/60' }}">
                <i class="fa-solid fa-award {{ empty($lulusJenjang) ? 'text-pesantren-gold' : 'text-pesantren-primary' }}"></i>
                <span>Semua Lulusan</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] {{ empty($lulusJenjang) ? 'bg-white/20 text-white' : 'bg-pesantren-sage text-pesantren-primary' }}">
                    {{ $lulusCounts['all'] ?? 0 }}
                </span>
            </a>
            <a href="{{ route('admin.users.siswas', array_filter(['status' => 'lulus', 'lulus_jenjang' => 'MTs', 'search' => request('search')])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition border {{ ($lulusJenjang ?? '') === 'MTs' ? 'bg-pesantren-primary text-white border-pesantren-primary shadow-sm' : 'bg-pesantren-ivory/95 text-pesantren-charcoal border-pesantren-sage hover:bg-pesantren-sage/60' }}">
                <i class="fa-solid fa-school {{ ($lulusJenjang ?? '') === 'MTs' ? 'text-pesantren-gold' : 'text-pesantren-primary' }}"></i>
                <span>Lulusan MTs</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] {{ ($lulusJenjang ?? '') === 'MTs' ? 'bg-white/20 text-white' : 'bg-pesantren-sage text-pesantren-primary' }}">
                    {{ $lulusCounts['MTs'] ?? 0 }}
                </span>
            </a>
            <a href="{{ route('admin.users.siswas', array_filter(['status' => 'lulus', 'lulus_jenjang' => 'MA', 'search' => request('search')])) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-extrabold transition border {{ ($lulusJenjang ?? '') === 'MA' ? 'bg-pesantren-primary text-white border-pesantren-primary shadow-sm' : 'bg-pesantren-ivory/95 text-pesantren-charcoal border-pesantren-sage hover:bg-pesantren-sage/60' }}">
                <i class="fa-solid fa-graduation-cap {{ ($lulusJenjang ?? '') === 'MA' ? 'text-pesantren-gold' : 'text-pesantren-primary' }}"></i>
                <span>Lulusan MA</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] {{ ($lulusJenjang ?? '') === 'MA' ? 'bg-white/20 text-white' : 'bg-pesantren-sage text-pesantren-primary' }}">
                    {{ $lulusCounts['MA'] ?? 0 }}
                </span>
            </a>
        </div>

        <!-- Tabel Terpisah Lulusan MTs & Lulusan MA -->
        <div class="space-y-6">
            @foreach ($lulusSections as $section)
                @php $sectionStudents = $section['students']; @endphp
                <div class="bg-pesantren-ivory/95 rounded-3xl shadow-sm overflow-hidden border border-pesantren-sage">
                    <div class="bg-pesantren-sage px-6 py-4 border-b border-pesantren-primary/20 flex items-center justify-between gap-2">
                        <h2 class="font-extrabold text-pesantren-charcoal text-base font-serif flex items-center gap-2">
                            <i class="fa-solid fa-award text-pesantren-primary text-sm"></i>
                            <span>{{ $section['label'] }}</span>
                        </h2>
                        <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20">
                            {{ $sectionStudents->count() }} Siswa
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-pesantren-sage">
                            <thead class="bg-pesantren-sage/60">
                                <tr class="text-left text-xs font-bold text-pesantren-charcoal uppercase tracking-wider">
                                    <th class="py-3.5 px-6">#</th>
                                    <th class="py-3.5 px-6">No. Peserta</th>
                                    <th class="py-3.5 px-6">NIS</th>
                                    <th class="py-3.5 px-6">Nama Lengkap</th>
                                    <th class="py-3.5 px-6">Jenjang</th>
                                    <th class="py-3.5 px-6">Tahun Lulus</th>
                                    <th class="py-3.5 px-6">Email</th>
                                    <th class="py-3.5 px-6">Password</th>
                                    <th class="py-3.5 px-6 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-pesantren-sage bg-pesantren-ivory">
                                @forelse ($sectionStudents as $siswa)
                                @php
                                    $tahunLulus = $siswa->graduation_year ?: ($siswa->updated_at ? $siswa->updated_at->format('Y') : '-');
                                @endphp
                                <tr class="hover:bg-pesantren-sage/30 transition">
                                    <td class="py-3.5 px-6 text-sm text-pesantren-charcoal/80">{{ $loop->iteration }}</td>
                                    <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">{{ $siswa->participant_number ?? '-' }}</td>
                                    <td class="py-3.5 px-6 text-sm font-medium text-pesantren-charcoal">{{ $siswa->nis ?? '-' }}</td>
                                    <td class="py-3.5 px-6 text-sm font-bold text-pesantren-charcoal">{{ $siswa->name }}</td>
                                    <td class="py-3.5 px-6 text-sm text-pesantren-charcoal">
                                        <span class="bg-pesantren-sage text-pesantren-charcoal px-2.5 py-1 rounded-full text-xs font-semibold">
                                            {{ $siswa->jenjang ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-6 text-sm font-bold text-pesantren-primary">{{ $tahunLulus }}</td>
                                    <td class="py-3.5 px-6 text-sm text-pesantren-charcoal">{{ $siswa->email }}</td>
                                    <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">
                                        {{ $siswa->plain_password ?? '(Belum Set)' }}
                                    </td>
                                    <td class="py-3.5 px-6 text-sm text-center font-semibold">
                                        <div class="flex items-center justify-center gap-3">
                                            <a href="{{ route('admin.users.edit', $siswa->id) }}" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                                <i class="fa-solid fa-pen-to-square"></i> Edit
                                            </a>
                                            <a href="{{ route('admin.users.reset-password-form', $siswa->id) }}" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                                <i class="fa-solid fa-key"></i> Reset
                                            </a>
                                            <form method="POST" action="{{ route('admin.users.destroy', $siswa->id) }}" class="inline" onsubmit="return confirm('Hapus akun siswa {{ addslashes($siswa->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="py-10 px-6 text-center text-sm text-pesantren-charcoal/75 italic">
                                        Belum ada siswa lulus pada kategori ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif ($selectedKelas || $hasSearch)
        <!-- TAHAP 3 (atau Siswa Lulus / Hasil Pencarian): Tabel Akun Siswa -->
        <div class="bg-pesantren-ivory/95 rounded-3xl shadow-sm overflow-hidden border border-pesantren-sage">
            <div class="bg-pesantren-sage px-6 py-4 border-b border-pesantren-primary/20 flex items-center justify-between gap-2">
                <h2 class="font-extrabold text-pesantren-charcoal text-base font-serif flex items-center gap-2">
                    <i class="fa-solid fa-users text-pesantren-primary text-sm"></i>
                    <span>
                        @if (!empty($isLulusView))
                            Daftar Siswa Berstatus Lulus / Alumni
                        @elseif ($selectedKelas)
                            {{ $selectedJenjang }} &bull; {{ $selectedKelas }}
                        @else
                            Hasil Pencarian Siswa {{ $selectedJenjang ? "({$selectedJenjang})" : '' }}
                        @endif
                    </span>
                </h2>
                <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20">
                    {{ $siswas->count() }} Siswa
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-pesantren-sage">
                    <thead class="bg-pesantren-sage/60">
                        <tr class="text-left text-xs font-bold text-pesantren-charcoal uppercase tracking-wider">
                            <th class="py-3.5 px-6">#</th>
                            <th class="py-3.5 px-6">No. Peserta</th>
                            <th class="py-3.5 px-6">NIS</th>
                            <th class="py-3.5 px-6">Nama Lengkap</th>
                            <th class="py-3.5 px-6">Jenjang &amp; Kelas</th>
                            <th class="py-3.5 px-6">Email</th>
                            <th class="py-3.5 px-6">Password</th>
                            <th class="py-3.5 px-6 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-pesantren-sage bg-pesantren-ivory">
                        @forelse ($siswas as $siswa)
                        <tr class="hover:bg-pesantren-sage/30 transition">
                            <td class="py-3.5 px-6 text-sm text-pesantren-charcoal/80">{{ $loop->iteration }}</td>
                            <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">{{ $siswa->participant_number ?? '-' }}</td>
                            <td class="py-3.5 px-6 text-sm font-medium text-pesantren-charcoal">{{ $siswa->nis ?? '-' }}</td>
                            <td class="py-3.5 px-6 text-sm font-bold text-pesantren-charcoal">{{ $siswa->name }}</td>
                            <td class="py-3.5 px-6 text-sm text-pesantren-charcoal">
                                <span class="bg-pesantren-sage text-pesantren-charcoal px-2.5 py-1 rounded-full text-xs font-semibold">
                                    {{ $siswa->jenjang ?? '-' }} &bull; {{ $siswa->kelas ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6 text-sm text-pesantren-charcoal">{{ $siswa->email }}</td>
                            <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">
                                {{ $siswa->plain_password ?? '(Belum Set)' }}
                            </td>
                            <td class="py-3.5 px-6 text-sm text-center font-semibold">
                                <div class="flex items-center justify-center gap-3">
                                    <a href="{{ route('admin.users.edit', $siswa->id) }}" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="{{ route('admin.users.reset-password-form', $siswa->id) }}" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                        <i class="fa-solid fa-key"></i> Reset
                                    </a>
                                    <form method="POST" action="{{ route('admin.users.destroy', $siswa->id) }}" class="inline" onsubmit="return confirm('Hapus akun siswa {{ addslashes($siswa->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                            <i class="fa-solid fa-trash"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="py-10 px-6 text-center text-sm text-pesantren-charcoal/75 italic">
                                Belum ada siswa
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif ($selectedJenjang)
        <!-- TAHAP 2: Pilihan Kelas sesuai Jenjang -->
        <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-pesantren-sage">
                <div class="flex items-center gap-3.5">
                    <span class="w-11 h-11 rounded-xl bg-pesantren-primary text-white font-extrabold flex items-center justify-center shrink-0 shadow-xs">
                        {{ $selectedJenjang }}
                    </span>
                    <div>
                        <h2 class="text-lg font-extrabold text-pesantren-charcoal font-serif">Pilih Kelas — Jenjang {{ $selectedJenjang }}</h2>
                        <p class="text-xs text-pesantren-charcoal/80">Klik salah satu kelas untuk melihat dan mengelola daftar akun siswa.</p>
                    </div>
                </div>
                <a href="{{ route('admin.users.siswas') }}"
                   class="inline-flex items-center gap-2 bg-pesantren-sage text-pesantren-charcoal text-xs font-bold rounded-xl px-4 py-2 hover:bg-pesantren-sage/80 transition self-start sm:self-auto">
                    <i class="fa-solid fa-arrow-left text-xs text-pesantren-primary"></i>
                    <span>Kembali ke Pilihan Jenjang</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                @foreach ($jenjangStructure[$selectedJenjang] as $kelasName)
                    <a href="{{ route('admin.users.siswas', ['jenjang' => $selectedJenjang, 'kelas' => $kelasName]) }}"
                       class="group rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:bg-pesantren-ivory hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1 p-5 transition-all duration-300 flex flex-col justify-between gap-4">
                        <div class="flex items-center justify-between">
                            <span class="w-11 h-11 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-door-open text-base"></i>
                            </span>
                            <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20">
                                {{ $kelasCounts[$kelasName] ?? 0 }} Siswa
                            </span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-pesantren-sage">
                            <div>
                                <h3 class="text-base font-extrabold text-pesantren-charcoal group-hover:text-pesantren-primary transition">{{ $kelasName }}</h3>
                                <p class="text-xs text-pesantren-charcoal/75 mt-0.5">Jenjang {{ $selectedJenjang }}</p>
                            </div>
                            <div class="w-8 h-8 rounded-xl bg-pesantren-sage/70 flex items-center justify-center text-pesantren-primary group-hover:bg-pesantren-primary group-hover:text-white transition-all">
                                <i class="fa-solid fa-arrow-right text-xs group-hover:translate-x-0.5 transition-transform"></i>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <!-- TAHAP 1: Pilihan Jenjang (MTs & MA) -->
        <section class="bg-pesantren-ivory/95 rounded-3xl shadow-sm border border-pesantren-sage p-6 space-y-5">
            <div class="pb-4 border-b border-pesantren-sage">
                <h2 class="text-lg font-extrabold text-pesantren-charcoal font-serif">Pilih Jenjang Pendidikan</h2>
                <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Pilih jenjang MTs atau MA terlebih dahulu untuk melihat daftar kelas dan akun siswa.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <a href="{{ route('admin.users.siswas', ['jenjang' => 'MTs']) }}"
                   class="group rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:bg-pesantren-ivory hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1 p-6 transition-all duration-300 flex flex-col justify-between gap-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-4">
                            <span class="w-12 h-12 rounded-2xl bg-pesantren-primary text-white font-extrabold text-base flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform">
                                MTs
                            </span>
                            <div>
                                <h3 class="text-xl font-extrabold text-pesantren-charcoal font-serif group-hover:text-pesantren-primary transition">Jenjang MTs</h3>
                                <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Madrasah Tsanawiyah &bull; Kelas 7–9</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20 shrink-0">
                            {{ $jenjangCounts['MTs'] ?? 0 }} Siswa
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-pesantren-sage text-xs font-bold text-pesantren-primary">
                        <span>Lihat Pilihan Kelas MTs</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition-transform"></i>
                    </div>
                </a>

                <a href="{{ route('admin.users.siswas', ['jenjang' => 'MA']) }}"
                   class="group rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:bg-pesantren-ivory hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1 p-6 transition-all duration-300 flex flex-col justify-between gap-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-4">
                            <span class="w-12 h-12 rounded-2xl bg-pesantren-gold text-pesantren-charcoal font-extrabold text-base flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform">
                                MA
                            </span>
                            <div>
                                <h3 class="text-xl font-extrabold text-pesantren-charcoal font-serif group-hover:text-pesantren-primary transition">Jenjang MA</h3>
                                <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Madrasah Aliyah &bull; Kelas 10–12</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20 shrink-0">
                            {{ $jenjangCounts['MA'] ?? 0 }} Siswa
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-pesantren-sage text-xs font-bold text-pesantren-primary">
                        <span>Lihat Pilihan Kelas MA</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition-transform"></i>
                    </div>
                </a>

                <a href="{{ route('admin.users.siswas', ['status' => 'lulus']) }}"
                   class="group rounded-2xl border border-pesantren-sage bg-pesantren-sage/35 hover:bg-pesantren-ivory hover:shadow-xl hover:border-pesantren-primary hover:-translate-y-1 p-6 transition-all duration-300 flex flex-col justify-between gap-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-4">
                            <span class="w-12 h-12 rounded-2xl bg-pesantren-charcoal text-pesantren-gold font-extrabold text-base flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-award"></i>
                            </span>
                            <div>
                                <h3 class="text-xl font-extrabold text-pesantren-charcoal font-serif group-hover:text-pesantren-primary transition">Siswa Lulus</h3>
                                <p class="text-xs text-pesantren-charcoal/80 mt-0.5">Alumni MTs &amp; MA berstatus Lulus</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20 shrink-0">
                            {{ $lulusCount ?? 0 }} Siswa
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-pesantren-sage text-xs font-bold text-pesantren-primary">
                        <span>Kelola Siswa Lulus</span>
                        <i class="fa-solid fa-arrow-right group-hover:translate-x-0.5 transition-transform"></i>
                    </div>
                </a>
            </div>
        </section>
    @endif

</div>
@endsection
