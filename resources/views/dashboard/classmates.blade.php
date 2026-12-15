@extends('layouts.app')

@section('title', 'Daftar Teman Sekelas - ' . ($user->kelas ?? 'Kelas Siswa'))

@section('content')
<div class="space-y-6">

    <!-- Tombol Navigasi Kembali ke Dashboard -->
    <div class="flex items-center justify-between">
        <a href="{{ route($dashboardRoute) }}" 
           class="inline-flex items-center gap-2 text-xs font-bold text-pesantren-primary hover:text-emerald-950 bg-white/90 hover:bg-white px-4 py-2.5 rounded-2xl border border-slate-200 shadow-xs transition hover:-translate-x-0.5 duration-200">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali ke Dashboard</span>
        </a>

        <div class="text-xs text-slate-500 font-medium hidden sm:block">
            <span>{{ $user->jenjang ? 'Unit ' . $user->jenjang : 'Santri MIC' }}</span>
            <span class="mx-1.5">&bull;</span>
            <span class="font-bold text-pesantren-charcoal">{{ $user->kelas ?? 'Kelas Siswa' }}</span>
        </div>
    </div>

    <!-- Header Banner Halaman Teman Sekelas -->
    <div class="bg-gradient-to-r from-pesantren-primary via-[#1c5d46] to-pesantren-charcoal rounded-3xl p-6 sm:p-8 text-white shadow-xl relative overflow-hidden border-b-4 border-pesantren-gold">
        <!-- Glow Ornaments -->
        <div class="absolute -top-12 -right-12 w-56 h-56 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-12 -left-12 w-56 h-56 bg-pesantren-sage/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-5">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-gold">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>{{ $user->jenjang ? 'Unit ' . $user->jenjang : 'Pesantren MIC' }} &bull; {{ $user->kelas ?? 'Kelas Belum Diisi' }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold font-serif tracking-tight">
                    Daftar Teman Sekelas
                </h1>
                <p class="text-xs text-pesantren-sage/90 font-medium leading-relaxed">
                    Daftar seluruh santri dan santriwati yang terdaftar bersama Anda di {{ $user->kelas ? 'kelas ' . $user->kelas : 'kelas ini' }} ({{ $user->jenjang ? 'Unit ' . $user->jenjang : 'Pesantren MIC' }}).
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-4 py-2 bg-pesantren-gold/20 border border-pesantren-gold/40 backdrop-blur-md rounded-2xl text-xs font-extrabold tracking-wider uppercase text-pesantren-gold">
                    <i class="fa-solid fa-users mr-1"></i> {{ $totalStudents }} Santri Terdaftar
                </span>
            </div>
        </div>
    </div>

    @if(!$user->kelas)
        <!-- Peringatan Jika Akun Siswa Belum Menentukan Kelas -->
        <div class="bg-white/95 rounded-3xl p-8 border border-amber-200 text-center space-y-4 shadow-sm max-w-2xl mx-auto my-6">
            <div class="w-16 h-16 bg-amber-50 text-amber-600 rounded-3xl flex items-center justify-center mx-auto text-3xl shadow-xs border border-amber-200">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
            <div class="space-y-1">
                <h2 class="text-lg font-black text-pesantren-charcoal font-serif">Kelas Belum Ditentukan</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                    Informasi kelas pada akun Anda belum terisi. Silakan lengkapi atau perbarui kelas Anda di profil agar sistem dapat menampilkan data teman sekelas Anda.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('profile.show') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-pesantren-primary hover:bg-[#123c2d] text-white text-xs font-bold rounded-2xl transition shadow-md hover:scale-105">
                    <i class="fa-solid fa-user-pen"></i>
                    <span>Perbarui Kelas di Profil</span>
                </a>
            </div>
        </div>
    @else
        <!-- Statistik Ringkasan Teman Sekelas -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white/95 p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-pesantren-sage/60 text-pesantren-primary rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-chalkboard"></i>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold">Kelas Anda</div>
                    <div class="text-lg font-black text-pesantren-charcoal truncate" title="{{ $user->kelas }}">{{ $user->kelas }}</div>
                </div>
            </div>

            <div class="bg-white/95 p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold">Total Siswa</div>
                    <div class="text-xl font-black text-pesantren-charcoal">{{ $totalStudents }} Siswa</div>
                </div>
            </div>

            <div class="bg-white/95 p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-mars"></i>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold">Laki-laki</div>
                    <div class="text-xl font-black text-pesantren-charcoal">{{ $maleCount }} Siswa</div>
                </div>
            </div>

            <div class="bg-white/95 p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-pink-50 text-pink-600 rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-venus"></i>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold">Perempuan</div>
                    <div class="text-xl font-black text-pesantren-charcoal">{{ $femaleCount }} Siswa</div>
                </div>
            </div>
        </div>

        <!-- Filter Pencarian Siswa -->
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-xs p-4 flex flex-col sm:flex-row justify-between items-center gap-3">
            <div class="text-xs font-bold text-pesantren-charcoal flex items-center gap-2">
                <i class="fa-solid fa-users-viewfinder text-pesantren-primary text-base"></i>
                <span>Daftar Siswa {{ $user->kelas }}</span>
            </div>

            <form method="GET" action="{{ route('student.classmates') }}" class="w-full sm:w-auto flex items-center gap-2">
                <div class="relative w-full sm:w-72">
                    <input type="text" 
                           name="search" 
                           value="{{ $search ?? '' }}" 
                           placeholder="Cari nama atau NIS siswa..." 
                           class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 focus:border-pesantren-primary focus:ring-1 focus:ring-pesantren-primary outline-none bg-slate-50/60">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                </div>
                <button type="submit" class="px-4 py-2 bg-pesantren-primary hover:bg-emerald-950 text-white rounded-xl text-xs font-bold transition shadow-xs">
                    Cari
                </button>
                @if(!empty($search))
                    <a href="{{ route('student.classmates') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition" title="Reset Pencarian">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </form>
        </div>

        <!-- Tabel Daftar Teman Sekelas -->
        <div class="bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3.5 px-5 text-center w-12">No</th>
                            <th class="py-3.5 px-5">Nama Lengkap Siswa</th>
                            <th class="py-3.5 px-5 font-mono">NIS Siswa</th>
                            <th class="py-3.5 px-5 text-center">Jenjang</th>
                            <th class="py-3.5 px-5 text-center">Kelas</th>
                            <th class="py-3.5 px-5 text-center">Jenis Kelamin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($classmates as $idx => $student)
                            @php
                                $isCurrentUser = ($student->id === $user->id);
                                $jenjangSiswa = $student->jenjang ?? (str_contains($student->kelas, 'Kelas 7') || str_contains($student->kelas, 'Kelas 8') || str_contains($student->kelas, 'Kelas 9') ? 'MTs' : 'MA');
                            @endphp
                            <tr class="transition {{ $isCurrentUser ? 'bg-amber-50/50 hover:bg-amber-50/80' : 'hover:bg-slate-50/80' }}">
                                <td class="py-3.5 px-5 text-center font-bold text-xs {{ $isCurrentUser ? 'text-amber-800' : 'text-slate-400' }}">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center space-x-3">
                                        @if($student->avatar)
                                            <img src="{{ asset('storage/' . $student->avatar) }}" 
                                                 alt="{{ $student->name }}" 
                                                 class="w-9 h-9 rounded-xl object-cover border {{ $isCurrentUser ? 'border-amber-300 ring-2 ring-pesantren-gold/40' : 'border-slate-200' }} shadow-2xs"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                            <div class="hidden w-9 h-9 rounded-xl {{ $isCurrentUser ? 'bg-pesantren-gold text-pesantren-primary font-black' : 'bg-pesantren-sage text-pesantren-primary font-black' }} flex items-center justify-center text-xs shadow-2xs">
                                                {{ strtoupper(substr($student->name, 0, 1)) }}
                                            </div>
                                        @else
                                            <div class="w-9 h-9 rounded-xl {{ $isCurrentUser ? 'bg-pesantren-gold text-pesantren-primary font-black' : 'bg-pesantren-sage text-pesantren-primary font-black' }} flex items-center justify-center text-xs shadow-2xs">
                                                {{ strtoupper(substr($student->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-bold text-xs flex items-center gap-1.5 {{ $isCurrentUser ? 'text-amber-950 font-black' : 'text-pesantren-charcoal' }}">
                                                <span>{{ $student->name }}</span>
                                                @if($isCurrentUser)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-pesantren-gold text-pesantren-primary shadow-2xs tracking-wide">
                                                        <i class="fa-solid fa-user-check text-[9px]"></i> Anda
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-400">
                                                {{ $student->email ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-5 font-mono text-xs font-bold {{ $isCurrentUser ? 'text-amber-900' : 'text-pesantren-primary' }}">
                                    {{ $student->nis ?? '-' }}
                                </td>
                                <td class="py-3.5 px-5 text-center">
                                    @if($jenjangSiswa === 'MA')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            Madrasah Aliyah (MA)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                            Madrasah Tsanawiyah (MTs)
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold {{ $isCurrentUser ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-pesantren-sage/50 text-pesantren-primary border border-pesantren-primary/20' }}">
                                        {{ $student->kelas ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-center text-xs">
                                    @if($student->jenis_kelamin === 'Laki-laki')
                                        <span class="inline-flex items-center gap-1 text-blue-700 font-semibold bg-blue-50 px-2.5 py-0.5 rounded-full border border-blue-200 text-[11px]">
                                            <i class="fa-solid fa-mars text-[10px]"></i> Laki-laki
                                        </span>
                                    @elseif($student->jenis_kelamin === 'Perempuan')
                                        <span class="inline-flex items-center gap-1 text-pink-700 font-semibold bg-pink-50 px-2.5 py-0.5 rounded-full border border-pink-200 text-[11px]">
                                            <i class="fa-solid fa-venus text-[10px]"></i> Perempuan
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <div class="w-14 h-14 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-2 text-2xl text-slate-400">
                                        <i class="fa-solid fa-user-slash"></i>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-600">Tidak ada teman sekelas yang ditemukan.</p>
                                    @if(!empty($search))
                                        <p class="text-xs text-slate-400 mt-1">Tidak ada hasil yang cocok dengan kata kunci &ldquo;{{ $search }}&rdquo;.</p>
                                        <a href="{{ route('student.classmates') }}" class="inline-block mt-3 px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition">
                                            Reset Pencarian
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

</div>
@endsection

