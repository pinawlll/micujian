@extends('layouts.app')

@section('title', 'Daftar Akun Guru — MIC')

@section('content')
<div class="space-y-6 py-2">

    @include('admin._hero', [
        'badgeText' => 'Manajemen Akun Guru',
        'icon' => 'fa-solid fa-chalkboard-user',
        'title' => "Daftar Akun Guru ({$totalGurus})",
        'subtitle' => 'Kelola akun pengajar, NIP, kelas ajar yang diampu, serta ekspor data guru ke Excel dan PDF.',
        'actions' => '<a href="' . route('admin.users.create') . '" class="bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-black px-5 py-3 rounded-2xl shadow-lg transition duration-200 inline-flex items-center gap-2 text-xs hover:scale-105"><i class="fa-solid fa-user-plus text-sm"></i><span>Tambah Akun</span></a>',
    ])

    <!-- Pencarian & Export Guru -->
    <div class="bg-pesantren-ivory/95 rounded-2xl shadow-sm border border-pesantren-sage p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.users.gurus') }}" class="flex-1 w-full">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-pesantren-charcoal/60 pointer-events-none">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ request('search') ?? '' }}"
                           class="w-full rounded-xl border border-pesantren-primary/30 bg-white pl-10 pr-4 py-2.5 text-sm text-pesantren-charcoal focus:outline-none focus:ring-2 focus:ring-pesantren-primary"
                           placeholder="Cari NIP / Nama / Email Guru...">
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-2 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl px-5 py-2.5 hover:bg-pesantren-primary/90 transition">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        <span>Cari</span>
                    </button>
                    @if(request()->filled('search'))
                        <a href="{{ route('admin.users.gurus') }}"
                           class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 bg-pesantren-sage text-pesantren-charcoal text-xs sm:text-sm font-bold rounded-xl px-4 py-2.5 hover:bg-pesantren-sage/80 transition">
                            <i class="fa-solid fa-xmark text-xs"></i>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="flex items-center gap-2 shrink-0 pt-2 lg:pt-0 border-t lg:border-t-0 border-pesantren-sage">
            <span class="text-xs font-bold text-pesantren-charcoal/80 mr-1">Export Guru:</span>
            <a href="{{ route('admin.users.export.excel', array_merge(['role' => 'guru'], request()->only('search'))) }}"
               class="inline-flex items-center gap-1.5 bg-pesantren-sage text-pesantren-charcoal border border-pesantren-primary/25 text-xs sm:text-sm font-bold rounded-xl px-3.5 py-2 hover:bg-pesantren-sage/75 transition">
                <i class="fa-solid fa-file-excel text-pesantren-primary"></i>
                <span>Excel</span>
            </a>
            <a href="{{ route('admin.users.export.pdf', array_merge(['role' => 'guru'], request()->only('search'))) }}"
               target="_blank"
               class="inline-flex items-center gap-1.5 bg-pesantren-sage text-pesantren-charcoal border border-pesantren-primary/25 text-xs sm:text-sm font-bold rounded-xl px-3.5 py-2 hover:bg-pesantren-sage/75 transition">
                <i class="fa-solid fa-file-pdf text-pesantren-primary"></i>
                <span>PDF</span>
            </a>
        </div>
    </div>

    <!-- Tabel Daftar Akun Guru -->
    <div class="bg-pesantren-ivory/95 rounded-3xl shadow-sm overflow-hidden border border-pesantren-sage">
        <div class="bg-pesantren-sage px-6 py-4 border-b border-pesantren-primary/20 flex items-center justify-between gap-2">
            <h2 class="font-extrabold text-pesantren-charcoal text-base font-serif flex items-center gap-2">
                <i class="fa-solid fa-list-ul text-pesantren-primary text-sm"></i>
                <span>Data Pengajar Terdaftar</span>
            </h2>
            <span class="px-3 py-1 rounded-full bg-pesantren-ivory text-pesantren-primary text-xs font-bold border border-pesantren-primary/20">
                {{ $gurus->count() }} Guru
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-pesantren-sage">
                <thead class="bg-pesantren-sage/60">
                    <tr class="text-left text-xs font-bold text-pesantren-charcoal uppercase tracking-wider">
                        <th class="py-3.5 px-6">#</th>
                        <th class="py-3.5 px-6">NIP</th>
                        <th class="py-3.5 px-6">Nama Lengkap</th>
                        <th class="py-3.5 px-6">Kelas Ajar</th>
                        <th class="py-3.5 px-6">Email</th>
                        <th class="py-3.5 px-6">Password</th>
                        <th class="py-3.5 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-pesantren-sage bg-pesantren-ivory">
                    @forelse ($gurus as $guru)
                    <tr class="hover:bg-pesantren-sage/30 transition">
                        <td class="py-3.5 px-6 text-sm text-pesantren-charcoal/80">{{ $loop->iteration }}</td>
                        <td class="py-3.5 px-6 text-sm font-mono font-semibold text-pesantren-charcoal">{{ $guru->nip ?? '-' }}</td>
                        <td class="py-3.5 px-6 text-sm font-bold text-pesantren-charcoal">{{ $guru->name }}</td>
                        <td class="py-3.5 px-6 text-sm text-pesantren-charcoal">
                            @if (is_array($guru->taught_classes) && count($guru->taught_classes) > 0)
                                <span class="bg-pesantren-sage text-pesantren-charcoal px-2.5 py-1 rounded-lg text-xs font-semibold">
                                    {{ implode(', ', \App\Models\Exam::normalizeClassList($guru->taught_classes)) }}
                                </span>
                            @else
                                <span class="text-pesantren-charcoal/60">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-6 text-sm text-pesantren-charcoal">{{ $guru->email }}</td>
                        <td class="py-3.5 px-6 text-sm font-mono font-bold text-pesantren-primary">
                            {{ $guru->plain_password ?? '(Belum Set)' }}
                        </td>
                        <td class="py-3.5 px-6 text-sm text-center font-semibold">
                            <div class="flex items-center justify-center gap-3">
                                <a href="{{ route('admin.users.edit', $guru->id) }}" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </a>
                                <a href="{{ route('admin.users.reset-password-form', $guru->id) }}" class="text-pesantren-primary hover:text-pesantren-charcoal transition">
                                    <i class="fa-solid fa-key"></i> Reset
                                </a>
                                <form method="POST" action="{{ route('admin.users.destroy', $guru->id) }}" class="inline"
                                      data-mic-confirm="Hapus akun guru {{ $guru->name }}? Tindakan ini tidak dapat dibatalkan."
                                      data-mic-confirm-title="Hapus Akun Guru"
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
                        <td colspan="7" class="py-10 text-center text-pesantren-charcoal/80 italic">Data Guru tidak ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
