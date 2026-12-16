@extends('layouts.app')

@section('title', 'Manajemen Pengguna Admin — MIC')

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg p-5 shadow-sm border border-gray-100">
            <div class="text-3xl font-bold text-pesantren-primary">{{ $totalUsers }}</div>
            <div class="text-sm text-gray-600 mt-1">Total Akun</div>
        </div>
        <div class="bg-white rounded-lg p-5 shadow-sm border border-gray-100">
            <div class="text-3xl font-bold text-pesantren-primary">{{ $totalGurus }}</div>
            <div class="text-sm text-gray-600 mt-1">Guru</div>
        </div>
        <div class="bg-white rounded-lg p-5 shadow-sm border border-gray-100">
            <div class="text-3xl font-bold text-pesantren-primary">{{ $totalSiswa }}</div>
            <div class="text-sm text-gray-600 mt-1">Siswa</div>
        </div>
        <div class="bg-white rounded-lg p-5 shadow-sm border border-gray-100">
            <div class="text-3xl font-bold text-pesantren-primary">{{ $totalAdmins }}</div>
            <div class="text-sm text-gray-600 mt-1">Admin</div>
        </div>
    </div>

    <!-- Filter & Aksi -->
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6 border border-gray-100 flex flex-col lg:flex-row justify-between items-center gap-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex-1 w-full flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') ?? '' }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 flex-1 min-w-[200px] focus:outline-none focus:ring-2 focus:ring-pesantren-primary"
                   placeholder="Cari NIS/NIP/Nama/Email...">
            <button type="submit" class="bg-pesantren-primary text-white rounded-lg px-5 py-2 hover:bg-pesantren-primary/90 transition">
                <i class="fas fa-search mr-1"></i> Cari
            </button>
            @if(request()->filled('search'))
                <a href="{{ route('admin.users.index') }}" class="bg-white border border-pesantren-primary text-pesantren-primary rounded-lg px-4 py-2 hover:bg-pesantren-primary/5 transition">
                    Reset
                </a>
            @endif
        </form>
        <div class="flex flex-wrap gap-2 w-full lg:w-auto">
            <a href="{{ route('admin.users.import') }}" class="bg-pesantren-primary text-white font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/90 transition flex items-center justify-center gap-2">
                <i class="fas fa-file-import"></i> Impor Massal
            </a>
            <a href="{{ route('admin.users.cards.pdf') }}" class="bg-pesantren-primary text-white font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/90 transition flex items-center justify-center gap-2" target="_blank">
                <i class="fas fa-id-card"></i> Kartu Peserta PDF
            </a>
            <a href="{{ route('admin.users.promote') }}" class="bg-pesantren-primary text-white font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/90 transition flex items-center justify-center gap-2">
                <i class="fas fa-level-up-alt"></i> Kenaikan Kelas
            </a>
            <a href="{{ route('admin.announcements') }}" class="bg-pesantren-primary text-white font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/90 transition flex items-center justify-center gap-2">
                <i class="fas fa-bullhorn"></i> Pengumuman
            </a>
            <a href="{{ route('admin.settings') }}" class="bg-pesantren-primary text-white font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/90 transition flex items-center justify-center gap-2">
                <i class="fas fa-cog"></i> Pengaturan Instansi
            </a>
            <a href="{{ route('admin.users.create') }}" class="bg-pesantren-gold text-black font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-gold/90 transition flex items-center justify-center gap-2">
                <i class="fas fa-user-plus"></i> Tambah Akun
            </a>
            <a href="{{ route('admin.users.export.excel', request()->only('search')) }}" class="bg-white border border-pesantren-primary text-pesantren-primary font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/5 transition flex items-center justify-center gap-2">
                <i class="fas fa-file-excel"></i> Excel
            </a>
            <a href="{{ route('admin.users.export.pdf', request()->only('search')) }}" class="bg-white border border-pesantren-primary text-pesantren-primary font-semibold rounded-lg px-4 py-2 hover:bg-pesantren-primary/5 transition flex items-center justify-center gap-2" target="_blank">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>

    <!-- BAGIAN 1: DAFTAR AKUN GURU -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-8 border border-gray-100">
        <div class="bg-pesantren-sage px-6 py-4 border-b border-pesantren-primary">
            <h3 class="font-bold text-pesantren-charcoal text-lg flex items-center gap-2">
                <i class="fas fa-chalkboard-teacher text-pesantren-primary"></i> Daftar Akun Guru ({{ $gurus->count() }})
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="py-3 px-6">#</th>
                        <th class="py-3 px-6">NIP</th>
                        <th class="py-3 px-6">Nama Lengkap</th>
                        <th class="py-3 px-6">Kelas Ajar</th>
                        <th class="py-3 px-6">Email</th>
                        <th class="py-3 px-6">Password</th>
                        <th class="py-3 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse ($gurus as $guru)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="py-3 px-6 text-sm text-gray-500">{{ $loop->iteration }}</td>
                        <td class="py-3 px-6 text-sm font-medium text-gray-900">
                            {{ $guru->nip ?? '-' }}
                        </td>
                        <td class="py-3 px-6 text-sm font-medium text-gray-900">{{ $guru->name }}</td>
                        <td class="py-3 px-6 text-sm text-gray-600">
                            @if (is_array($guru->taught_classes) && count($guru->taught_classes) > 0)
                                <span class="bg-gray-100 text-gray-700 px-2 py-1 rounded text-xs">
                                    {{ implode(', ', \App\Models\Exam::normalizeClassList($guru->taught_classes)) }}
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-6 text-sm text-gray-600">{{ $guru->email }}</td>
                        <td class="py-3 px-6 text-sm font-mono font-bold text-pesantren-primary">
                            {{ $guru->plain_password ?? '(Belum Set)' }}
                        </td>
                        <td class="py-3 px-6 text-sm text-center font-medium">
                            <div class="flex items-center justify-center gap-3">
                                <a href="{{ route('admin.users.edit', $guru->id) }}" class="text-pesantren-primary hover:text-pesantren-primary/80 transition">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="{{ route('admin.users.reset-password-form', $guru->id) }}" class="text-pesantren-primary hover:text-pesantren-primary/80 transition">
                                    <i class="fas fa-key"></i> Reset
                                </a>
                                <form method="POST" action="{{ route('admin.users.destroy', $guru->id) }}" class="inline" onsubmit="return confirm('Hapus akun guru {{ addslashes($guru->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-pesantren-primary hover:text-pesantren-primary/80 transition">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-gray-500 italic">Data Guru tidak ditemukan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- BAGIAN 2: DAFTAR AKUN SISWA PER KELAS -->
    <div class="mb-4">
        <h3 class="font-bold text-gray-800 text-xl flex items-center gap-2">
            <i class="fas fa-user-graduate text-pesantren-primary"></i> Daftar Akun Siswa (Per Kelas)
        </h3>
    </div>

    @forelse ($siswaGrouped as $kelasName => $siswas)
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-6 border border-gray-100">
        <div class="bg-pesantren-sage px-6 py-3 border-b border-pesantren-primary">
                <h4 class="font-bold text-pesantren-charcoal text-md">
                    {{ $kelasName ?: 'Belum Ditentukan' }}
                    <span class="text-xs font-normal text-pesantren-primary">({{ $siswas->count() }} Siswa)</span>
                </h4>
            </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="py-3 px-6">#</th>
                        <th class="py-3 px-6">NIS</th>
                        <th class="py-3 px-6">Nama Lengkap</th>
                        <th class="py-3 px-6">Jenjang & Kelas</th>
                        <th class="py-3 px-6">Email</th>
                        <th class="py-3 px-6">Password</th>
                        <th class="py-3 px-6 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach ($siswas as $siswa)
                    <tr class="hover:bg-gray-50/50 transition">
                        <td class="py-3 px-6 text-sm text-gray-500">{{ $loop->iteration }}</td>
                        <td class="py-3 px-6 text-sm font-medium text-gray-900">
                            {{ $siswa->nis ?? '-' }}
                        </td>
                        <td class="py-3 px-6 text-sm font-medium text-gray-900">{{ $siswa->name }}</td>
                        <td class="py-3 px-6 text-sm text-gray-600">
                            <span class="bg-pesantren-sage text-pesantren-primary px-2.5 py-0.5 rounded-full text-xs font-medium">
                                {{ $siswa->jenjang ?? '-' }} &bull; {{ $siswa->kelas ?? '-' }}
                            </span>
                        </td>
                        <td class="py-3 px-6 text-sm text-gray-600">{{ $siswa->email }}</td>
                        <td class="py-3 px-6 text-sm font-mono font-bold text-pesantren-primary">
                            {{ $siswa->plain_password ?? '(Belum Set)' }}
                        </td>
                        <td class="py-3 px-6 text-sm text-center font-medium">
                            <div class="flex items-center justify-center gap-3">
                                <a href="{{ route('admin.users.edit', $siswa->id) }}" class="text-pesantren-primary hover:text-pesantren-primary/80 transition">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="{{ route('admin.users.reset-password-form', $siswa->id) }}" class="text-pesantren-primary hover:text-pesantren-primary/80 transition">
                                    <i class="fas fa-key"></i> Reset
                                </a>
                                <form method="POST" action="{{ route('admin.users.destroy', $siswa->id) }}" class="inline" onsubmit="return confirm('Hapus akun siswa {{ addslashes($siswa->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-pesantren-primary hover:text-pesantren-primary/80 transition">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @empty
    <div class="bg-white rounded-lg p-6 text-center text-gray-500 italic border border-gray-100">
        Data Siswa tidak ditemukan.
    </div>
    @endforelse

</div>
@endsection
