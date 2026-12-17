@extends('layouts.app')

@section('title', 'Daftar Akun Siswa — MIC')

@push('styles')
<style>
    .mic-jenjang-card {
        transition: transform .5s cubic-bezier(.22, 1, .36, 1), box-shadow .5s ease, border-color .5s ease, background-color .5s ease;
    }

    .mic-jenjang-card:hover {
        transform: translateY(-8px);
    }

    .mic-jenjang-stage {
        background:
            radial-gradient(circle at 78% 16%, rgba(198, 164, 91, .24), transparent 40%),
            radial-gradient(circle at 16% 86%, rgba(23, 77, 58, .14), transparent 44%),
            linear-gradient(180deg, #FBF9F1 0%, #F7F5ED 46%, #DCE8DF 100%);
    }

    .mic-jenjang-art {
        transform-origin: 50% 82%;
        transition: transform .7s cubic-bezier(.22, 1, .36, 1);
        will-change: transform;
    }

    .mic-jenjang-card:hover .mic-jenjang-art {
        transform: scale(1.04) translateY(-3px);
    }

    .mic-jenjang-arrow {
        transition: transform .35s cubic-bezier(.22, 1, .36, 1), background-color .35s ease, color .35s ease;
    }

    .mic-jenjang-card:hover .mic-jenjang-arrow {
        transform: translateX(3px);
    }

    @media (prefers-reduced-motion: reduce) {
        .mic-jenjang-card,
        .mic-jenjang-art,
        .mic-jenjang-arrow {
            transition: none !important;
        }

        .mic-jenjang-card:hover,
        .mic-jenjang-card:hover .mic-jenjang-art,
        .mic-jenjang-card:hover .mic-jenjang-arrow {
            transform: none !important;
        }
    }
</style>
@endpush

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
                           placeholder="Cari NIS / Nama / Email Siswa...">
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
                                    <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">{{ $siswa->nis ?? '-' }}</td>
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
                                            <form method="POST" action="{{ route('admin.users.destroy', array_filter(['user' => $siswa->id, 'jenjang' => $selectedJenjang, 'kelas' => $selectedKelas])) }}" class="inline"
                                                  data-mic-confirm="Hapus akun siswa {{ $siswa->name }}? Tindakan ini tidak dapat dibatalkan."
                                                  data-mic-confirm-title="Hapus Akun Siswa"
                                                  data-mic-confirm-danger="1"
                                                  data-mic-confirm-ok="Ya, Hapus">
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
                            <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">{{ $siswa->nis ?? '-' }}</td>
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
                                    <form method="POST" action="{{ route('admin.users.destroy', array_filter(['user' => $siswa->id, 'jenjang' => $selectedJenjang, 'kelas' => $selectedKelas])) }}" class="inline"
                                          data-mic-confirm="Hapus akun siswa {{ $siswa->name }}? Tindakan ini tidak dapat dibatalkan."
                                          data-mic-confirm-title="Hapus Akun Siswa"
                                          data-mic-confirm-danger="1"
                                          data-mic-confirm-ok="Ya, Hapus">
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
                            <td colspan="7" class="py-10 px-6 text-center text-sm text-pesantren-charcoal/75 italic">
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
        <!-- TAHAP 1: Pilihan Jenjang (MTs, MA, & Siswa Lulus) -->
        <section class="relative overflow-hidden bg-pesantren-ivory/95 rounded-[32px] shadow-[0_18px_50px_-28px_rgba(23,77,58,0.35)] border border-pesantren-sage/90 p-5 sm:p-8 space-y-6 sm:space-y-7">
            <div class="pointer-events-none absolute -right-16 -top-24 w-60 h-60 rounded-full bg-pesantren-gold/10 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-24 -bottom-28 w-72 h-72 rounded-full bg-pesantren-primary/10 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl space-y-2.5">
                    <div class="inline-flex items-center gap-2.5">
                        <span class="h-px w-8 bg-pesantren-gold/80"></span>
                        <span class="text-[10px] font-extrabold uppercase tracking-[0.24em] text-pesantren-gold">Tahap 1</span>
                    </div>
                    <h2 class="font-serif text-2xl sm:text-[28px] leading-tight font-bold text-pesantren-primary">Pilih Jenjang Pendidikan</h2>
                    <p class="font-sans text-[13px] sm:text-sm leading-relaxed text-pesantren-charcoal/75">
                        Pilih jenjang MTs atau MA terlebih dahulu untuk melihat daftar kelas dan akun siswa.
                    </p>
                </div>
                <div class="hidden sm:inline-flex items-center gap-2 rounded-full border border-pesantren-sage bg-white/70 px-4 py-2 text-[11px] font-bold text-pesantren-primary/80 shadow-sm backdrop-blur-sm shrink-0">
                    <span class="h-1.5 w-1.5 rounded-full bg-pesantren-gold"></span>
                    MTs &bull; MA &bull; Lulus
                </div>
            </div>

            <div class="relative grid grid-cols-1 md:grid-cols-3 gap-5 lg:gap-6">
                <!-- MTs -->
                <a href="{{ route('admin.users.siswas', ['jenjang' => 'MTs']) }}"
                   class="mic-jenjang-card group relative flex flex-col overflow-hidden rounded-[26px] border border-pesantren-primary/10 bg-white shadow-[0_12px_32px_-24px_rgba(23,77,58,0.45)] hover:shadow-[0_30px_60px_-26px_rgba(23,77,58,0.5)] hover:border-pesantren-primary/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pesantren-gold focus-visible:ring-offset-2 focus-visible:ring-offset-pesantren-ivory">
                    <div class="mic-jenjang-stage relative h-[188px] sm:h-[200px] overflow-hidden border-b border-pesantren-primary/10">
                        <span class="absolute right-4 top-4 z-10 inline-flex items-center gap-1.5 rounded-full border border-pesantren-primary/15 bg-white/90 px-3 py-1.5 text-[11px] font-extrabold text-pesantren-primary shadow-sm backdrop-blur-sm">
                            <span class="h-1.5 w-1.5 rounded-full bg-pesantren-gold"></span>
                            {{ $jenjangCounts['MTs'] ?? 0 }} Siswa
                        </span>
                        <div class="mic-jenjang-art absolute inset-x-0 bottom-0 flex justify-center px-4">
                            <svg viewBox="0 0 320 190" class="w-full max-w-[300px] h-auto" aria-hidden="true" focusable="false">
                                <defs>
                                    <linearGradient id="micMtsDome" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="#1C5D47"/>
                                        <stop offset="1" stop-color="#123E2F"/>
                                    </linearGradient>
                                </defs>
                                <circle cx="160" cy="96" r="72" fill="#DCE8DF" opacity=".55"/>
                                <circle cx="160" cy="96" r="52" fill="#C6A45B" opacity=".16"/>
                                <circle cx="54" cy="44" r="3" fill="#C6A45B"/>
                                <circle cx="272" cy="56" r="2.5" fill="#C6A45B"/>
                                <path d="M246 32l2.5 6.5L255 41l-6.5 2.5L246 50l-2.5-6.5L237 41l6.5-2.5z" fill="#C6A45B" opacity=".7"/>
                                <path d="M72 64l1.8 4.6L78.4 70l-4.6 1.8L72 76.4l-1.8-4.6L65.6 70l4.6-1.8z" fill="#174D3A" opacity=".3"/>
                                <ellipse cx="160" cy="168" rx="128" ry="10" fill="#174D3A" opacity=".12"/>
                                <g stroke="#174D3A" stroke-width="2.2" stroke-linejoin="round">
                                    <path d="M52 160V76h22v84z" fill="#FFFDF7"/>
                                    <path d="M50 76c0-12 8-20 13-26 5 6 13 14 13 26z" fill="#174D3A"/>
                                    <rect x="47" y="86" width="32" height="6" rx="3" fill="#C6A45B"/>
                                    <path d="M63 50v-8" stroke="#C6A45B" stroke-width="2.5" stroke-linecap="round"/>
                                    <rect x="58" y="102" width="10" height="20" rx="5" fill="#C6A45B" opacity=".75"/>
                                    <path d="M246 160V76h22v84z" fill="#FFFDF7"/>
                                    <path d="M244 76c0-12 8-20 13-26 5 6 13 14 13 26z" fill="#174D3A"/>
                                    <rect x="241" y="86" width="32" height="6" rx="3" fill="#C6A45B"/>
                                    <path d="M257 50v-8" stroke="#C6A45B" stroke-width="2.5" stroke-linecap="round"/>
                                    <rect x="252" y="102" width="10" height="20" rx="5" fill="#C6A45B" opacity=".75"/>
                                </g>
                                <g stroke="#174D3A" stroke-width="2.4" stroke-linejoin="round">
                                    <rect x="82" y="158" width="156" height="7" rx="3.5" fill="#174D3A"/>
                                    <rect x="88" y="102" width="144" height="57" rx="6" fill="#FFFDF7"/>
                                    <rect x="82" y="96" width="156" height="9" rx="4" fill="#174D3A"/>
                                    <path d="M120 96C120 78 138 73 160 48C182 73 200 78 200 96Z" fill="url(#micMtsDome)"/>
                                    <path d="M160 48V96M138 62c-6 8-9 19-9 34M182 62c6 8 9 19 9 34" fill="none" stroke="#C6A45B" stroke-width="1.4" opacity=".4"/>
                                    <rect x="114" y="92" width="92" height="7" rx="3.5" fill="#C6A45B"/>
                                    <path d="M160 48V28" fill="none" stroke="#C6A45B" stroke-width="2.5" stroke-linecap="round"/>
                                    <path d="M161 13c-5.2 1-9 5.7-9 11 0 6.2 5.1 11.2 11.3 11.2 2.5 0 4.8-.8 6.7-2.1-4.7-.2-9.1-2.6-11.4-6.8-1.8-3.3-1.8-7.5-.1-11.1.7-1.2 1.6-1.9 2.5-2.2z" fill="#C6A45B" stroke="none"/>
                                    <path d="M145 159v-23a15 15 0 0130 0v23z" fill="#174D3A"/>
                                    <path d="M151 159v-20a9 9 0 0118 0v20z" fill="#C6A45B" stroke="none"/>
                                    <path d="M104 148v-12a9 9 0 0118 0v12z" fill="#C6A45B"/>
                                    <path d="M198 148v-12a9 9 0 0118 0v12z" fill="#C6A45B"/>
                                </g>
                            </svg>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-4 p-5 sm:p-6">
                        <div class="space-y-2">
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-[0.2em] text-pesantren-gold">Madrasah Tsanawiyah</span>
                            <h3 class="font-serif text-[22px] leading-snug font-bold text-pesantren-primary">Jenjang MTs</h3>
                            <p class="font-sans text-[13px] leading-relaxed text-pesantren-charcoal/75">
                                Pendidikan menengah pertama berbasis madrasah untuk Kelas 7&ndash;9.
                            </p>
                        </div>

                        <div class="mt-auto space-y-3.5">
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-pesantren-sage/55 px-2.5 py-1 text-[10px] font-bold text-pesantren-primary/85">
                                    <i class="fa-solid fa-layer-group text-[9px] text-pesantren-gold"></i>
                                    Kelas 7&ndash;9
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-pesantren-sage/55 px-2.5 py-1 text-[10px] font-bold text-pesantren-primary/85">
                                    <i class="fa-solid fa-mosque text-[9px] text-pesantren-gold"></i>
                                    MTs
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-pesantren-sage/80 bg-pesantren-ivory/80 px-4 py-3 transition-colors duration-300 group-hover:border-pesantren-primary group-hover:bg-pesantren-primary">
                                <span class="text-xs font-bold tracking-wide text-pesantren-primary transition-colors duration-300 group-hover:text-white">Lihat Pilihan Kelas MTs</span>
                                <span class="mic-jenjang-arrow flex h-8 w-8 items-center justify-center rounded-full bg-pesantren-primary text-white group-hover:bg-pesantren-gold group-hover:text-pesantren-charcoal shrink-0">
                                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- MA -->
                <a href="{{ route('admin.users.siswas', ['jenjang' => 'MA']) }}"
                   class="mic-jenjang-card group relative flex flex-col overflow-hidden rounded-[26px] border border-pesantren-primary/10 bg-white shadow-[0_12px_32px_-24px_rgba(23,77,58,0.45)] hover:shadow-[0_30px_60px_-26px_rgba(23,77,58,0.5)] hover:border-pesantren-primary/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pesantren-gold focus-visible:ring-offset-2 focus-visible:ring-offset-pesantren-ivory">
                    <div class="mic-jenjang-stage relative h-[188px] sm:h-[200px] overflow-hidden border-b border-pesantren-primary/10">
                        <span class="absolute right-4 top-4 z-10 inline-flex items-center gap-1.5 rounded-full border border-pesantren-primary/15 bg-white/90 px-3 py-1.5 text-[11px] font-extrabold text-pesantren-primary shadow-sm backdrop-blur-sm">
                            <span class="h-1.5 w-1.5 rounded-full bg-pesantren-gold"></span>
                            {{ $jenjangCounts['MA'] ?? 0 }} Siswa
                        </span>
                        <div class="mic-jenjang-art absolute inset-x-0 bottom-0 flex justify-center px-4">
                            <svg viewBox="0 0 320 190" class="w-full max-w-[300px] h-auto" aria-hidden="true" focusable="false">
                                <defs>
                                    <linearGradient id="micMaCap" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="#1C5D47"/>
                                        <stop offset="1" stop-color="#123E2F"/>
                                    </linearGradient>
                                </defs>
                                <circle cx="160" cy="98" r="72" fill="#DCE8DF" opacity=".5"/>
                                <circle cx="160" cy="98" r="52" fill="#C6A45B" opacity=".14"/>
                                <path d="M76 160V94c0-40 34-64 84-64s84 24 84 64v66" fill="none" stroke="#174D3A" stroke-width="2" opacity=".18"/>
                                <path d="M94 160V96c0-31 28-52 66-52s66 21 66 52v64" fill="#FFFDF7" opacity=".5"/>
                                <circle cx="54" cy="52" r="3" fill="#C6A45B"/>
                                <circle cx="270" cy="66" r="2.5" fill="#C6A45B"/>
                                <path d="M74 38l2.2 5.6 5.6 2.2-5.6 2.2L74 53.6l-2.2-5.6L66.2 45.8l5.6-2.2z" fill="#C6A45B" opacity=".65"/>
                                <path d="M252 34l2 5 5 2-5 2-2 5-2-5-5-2 5-2z" fill="#174D3A" opacity=".3"/>
                                <ellipse cx="160" cy="166" rx="120" ry="9" fill="#174D3A" opacity=".1"/>
                                <g stroke="#174D3A" stroke-width="2.4" stroke-linejoin="round">
                                    <path d="M132 72l28 10 28-10v20c0 10-56 10-56 0z" fill="#C6A45B"/>
                                    <path d="M160 32l70 25-70 25-70-25z" fill="url(#micMaCap)"/>
                                    <path d="M160 43l40 14-40 14-40-14z" fill="none" stroke="#C6A45B" stroke-width="1.2" opacity=".55"/>
                                    <path d="M222 58c8 12 10 25 8 39" fill="none" stroke="#C6A45B" stroke-width="2.5" stroke-linecap="round"/>
                                    <circle cx="230" cy="101" r="4.5" fill="#C6A45B" stroke="none"/>
                                    <path d="M160 116c-20-11-46-13-74-8V94c28-5 54-3 74 8z" fill="#FFFDF7"/>
                                    <path d="M160 116c20-11 46-13 74-8V94c-28-5-54-3-74 8z" fill="#FFFDF7"/>
                                    <path d="M160 116v38" fill="none" stroke="#C6A45B" stroke-width="2.4"/>
                                    <path d="M104 104c18-3 34-1 46 6M104 116c18-3 34-1 46 6M104 128c12-2 23-1 34 3" fill="none" stroke="#174D3A" stroke-width="1.5" opacity=".32" stroke-linecap="round"/>
                                    <path d="M216 104c-18-3-34-1-46 6M216 116c-18-3-34-1-46 6M216 128c-12-2-23-1-34 3" fill="none" stroke="#174D3A" stroke-width="1.5" opacity=".32" stroke-linecap="round"/>
                                    <path d="M86 154h148" fill="none" stroke="#C6A45B" stroke-width="2.5" stroke-linecap="round"/>
                                </g>
                            </svg>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-4 p-5 sm:p-6">
                        <div class="space-y-2">
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-[0.2em] text-pesantren-gold">Madrasah Aliyah</span>
                            <h3 class="font-serif text-[22px] leading-snug font-bold text-pesantren-primary">Jenjang MA</h3>
                            <p class="font-sans text-[13px] leading-relaxed text-pesantren-charcoal/75">
                                Pendidikan menengah atas dengan pendalaman akademik untuk Kelas 10&ndash;12.
                            </p>
                        </div>

                        <div class="mt-auto space-y-3.5">
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-pesantren-sage/55 px-2.5 py-1 text-[10px] font-bold text-pesantren-primary/85">
                                    <i class="fa-solid fa-layer-group text-[9px] text-pesantren-gold"></i>
                                    Kelas 10&ndash;12
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-pesantren-sage/55 px-2.5 py-1 text-[10px] font-bold text-pesantren-primary/85">
                                    <i class="fa-solid fa-graduation-cap text-[9px] text-pesantren-gold"></i>
                                    MA
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-pesantren-sage/80 bg-pesantren-ivory/80 px-4 py-3 transition-colors duration-300 group-hover:border-pesantren-primary group-hover:bg-pesantren-primary">
                                <span class="text-xs font-bold tracking-wide text-pesantren-primary transition-colors duration-300 group-hover:text-white">Lihat Pilihan Kelas MA</span>
                                <span class="mic-jenjang-arrow flex h-8 w-8 items-center justify-center rounded-full bg-pesantren-primary text-white group-hover:bg-pesantren-gold group-hover:text-pesantren-charcoal shrink-0">
                                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </a>

                <!-- Siswa Lulus -->
                <a href="{{ route('admin.users.siswas', ['status' => 'lulus']) }}"
                   class="mic-jenjang-card group relative flex flex-col overflow-hidden rounded-[26px] border border-pesantren-primary/10 bg-white shadow-[0_12px_32px_-24px_rgba(23,77,58,0.45)] hover:shadow-[0_30px_60px_-26px_rgba(23,77,58,0.5)] hover:border-pesantren-primary/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pesantren-gold focus-visible:ring-offset-2 focus-visible:ring-offset-pesantren-ivory">
                    <div class="mic-jenjang-stage relative h-[188px] sm:h-[200px] overflow-hidden border-b border-pesantren-primary/10">
                        <span class="absolute right-4 top-4 z-10 inline-flex items-center gap-1.5 rounded-full border border-pesantren-primary/15 bg-white/90 px-3 py-1.5 text-[11px] font-extrabold text-pesantren-primary shadow-sm backdrop-blur-sm">
                            <span class="h-1.5 w-1.5 rounded-full bg-pesantren-gold"></span>
                            {{ $lulusCount ?? 0 }} Siswa
                        </span>
                        <div class="mic-jenjang-art absolute inset-x-0 bottom-0 flex justify-center px-4">
                            <svg viewBox="0 0 320 190" class="w-full max-w-[300px] h-auto" aria-hidden="true" focusable="false">
                                <defs>
                                    <linearGradient id="micLulusPaper" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0" stop-color="#FFFDF7"/>
                                        <stop offset="1" stop-color="#F7F5ED"/>
                                    </linearGradient>
                                </defs>
                                <circle cx="160" cy="98" r="72" fill="#DCE8DF" opacity=".55"/>
                                <circle cx="160" cy="98" r="50" fill="#C6A45B" opacity=".15"/>
                                <rect x="44" y="48" width="6" height="12" rx="2" fill="#C6A45B" transform="rotate(28 47 54)"/>
                                <circle cx="274" cy="50" r="4" fill="#C6A45B"/>
                                <rect x="266" y="74" width="5" height="10" rx="2" fill="#174D3A" opacity=".3" transform="rotate(-24 268 79)"/>
                                <path d="M88 34l2.4 6 6 2.4-6 2.4-2.4 6-2.4-6-6-2.4 6-2.4z" fill="#174D3A" opacity=".32"/>
                                <path d="M246 28l2 5 5 2-5 2-2 5-2-5-5-2 5-2z" fill="#C6A45B" opacity=".8"/>
                                <circle cx="66" cy="84" r="2.5" fill="#174D3A" opacity=".25"/>
                                <ellipse cx="160" cy="168" rx="122" ry="9" fill="#174D3A" opacity=".1"/>
                                <!-- laurel -->
                                <g fill="#C6A45B" opacity=".8">
                                    <path d="M88 154c-18-24-18-56 6-82" fill="none" stroke="#C6A45B" stroke-width="2.6" stroke-linecap="round"/>
                                    <path d="M232 154c18-24 18-56-6-82" fill="none" stroke="#C6A45B" stroke-width="2.6" stroke-linecap="round"/>
                                    <path d="M76 138c-9-4-13-11-13-19 8 1 14 6 16 14z"/>
                                    <path d="M88 118c-9-2-15-8-17-16 8 0 15 4 19 11z"/>
                                    <path d="M88 96c-7-4-10-11-10-18 7 2 12 8 13 15z"/>
                                    <path d="M96 78c-5-5-6-12-4-18 5 3 8 9 8 16z"/>
                                    <path d="M244 138c9-4 13-11 13-19-8 1-14 6-16 14z"/>
                                    <path d="M232 118c9-2 15-8 17-16-8 0-15 4-19 11z"/>
                                    <path d="M232 96c7-4 10-11 10-18-7 2-12 8-13 15z"/>
                                    <path d="M224 78c5-5 6-12 4-18-5 3-8 9-8 16z"/>
                                </g>
                                <!-- diploma scroll -->
                                <g stroke="#174D3A" stroke-width="2.4" stroke-linejoin="round">
                                    <rect x="106" y="66" width="108" height="82" rx="4" fill="url(#micLulusPaper)"/>
                                    <path d="M126 88h68M126 99h56M126 110h68" fill="none" stroke="#174D3A" stroke-width="1.6" opacity=".28" stroke-linecap="round"/>
                                    <rect x="96" y="58" width="24" height="98" rx="12" fill="#DCE8DF"/>
                                    <rect x="200" y="58" width="24" height="98" rx="12" fill="#DCE8DF"/>
                                    <path d="M108 66v82M212 66v82" fill="none" stroke="#174D3A" stroke-width="1.4" opacity=".35"/>
                                    <rect x="124" y="120" width="72" height="20" rx="5" fill="#174D3A"/>
                                    <path d="M148 140l-9 25 11-6 6 9 7-26z" fill="#C6A45B"/>
                                    <path d="M172 140l9 25-11-6-6 9-7-26z" fill="#C6A45B"/>
                                    <circle cx="160" cy="130" r="13" fill="#C6A45B"/>
                                    <circle cx="160" cy="130" r="8" fill="none" stroke="#174D3A" stroke-width="1.6"/>
                                    <path d="M160 125l1.6 3.4 3.7.5-2.7 2.6.7 3.7-3.3-1.8-3.3 1.8.7-3.7-2.7-2.6 3.7-.5z" fill="#174D3A" stroke="none"/>
                                </g>
                            </svg>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col gap-4 p-5 sm:p-6">
                        <div class="space-y-2">
                            <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-[0.2em] text-pesantren-gold">Alumni &amp; Kelulusan</span>
                            <h3 class="font-serif text-[22px] leading-snug font-bold text-pesantren-primary">Siswa Lulus</h3>
                            <p class="font-sans text-[13px] leading-relaxed text-pesantren-charcoal/75">
                                Arsip alumni MTs &amp; MA yang telah menyelesaikan pendidikannya.
                            </p>
                        </div>

                        <div class="mt-auto space-y-3.5">
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-pesantren-sage/55 px-2.5 py-1 text-[10px] font-bold text-pesantren-primary/85">
                                    <i class="fa-solid fa-award text-[9px] text-pesantren-gold"></i>
                                    Alumni
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-pesantren-sage/55 px-2.5 py-1 text-[10px] font-bold text-pesantren-primary/85">
                                    <i class="fa-solid fa-scroll text-[9px] text-pesantren-gold"></i>
                                    Berstatus Lulus
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-2xl border border-pesantren-sage/80 bg-pesantren-ivory/80 px-4 py-3 transition-colors duration-300 group-hover:border-pesantren-primary group-hover:bg-pesantren-primary">
                                <span class="text-xs font-bold tracking-wide text-pesantren-primary transition-colors duration-300 group-hover:text-white">Kelola Siswa Lulus</span>
                                <span class="mic-jenjang-arrow flex h-8 w-8 items-center justify-center rounded-full bg-pesantren-primary text-white group-hover:bg-pesantren-gold group-hover:text-pesantren-charcoal shrink-0">
                                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        </section>
    @endif

</div>
@endsection
