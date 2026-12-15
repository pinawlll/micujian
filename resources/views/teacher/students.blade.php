@extends('layouts.app')

@section('title', 'Daftar Siswa Kelas Ajar')

@section('content')
<div class="space-y-6">

    <!-- Header Banner Halaman Kelas Ajar -->
    <div class="bg-gradient-to-r from-pesantren-primary via-[#1c5d46] to-pesantren-charcoal rounded-3xl p-6 sm:p-8 text-white shadow-xl relative overflow-hidden border-b-4 border-pesantren-gold">
        <!-- Glow Ornaments -->
        <div class="absolute -top-12 -right-12 w-56 h-56 bg-pesantren-gold/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-12 -left-12 w-56 h-56 bg-pesantren-sage/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-5">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold text-pesantren-sage">
                    <i class="fa-solid fa-graduation-cap text-pesantren-gold"></i>
                    <span>Pengelolaan Siswa & Akademik</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold font-serif tracking-tight">
                    Daftar Siswa Kelas Ajar
                </h1>
                <p class="text-xs text-pesantren-sage/90 font-medium leading-relaxed">
                    Daftar seluruh siswa terdaftar pada kelas-kelas yang Anda ampu sebagai Guru Pengajar.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('profile.show') }}" class="bg-white/15 hover:bg-white/25 text-white font-bold px-4 py-3 rounded-2xl border border-white/25 backdrop-blur-md shadow-md transition duration-200 flex items-center space-x-2 text-xs hover:scale-105">
                    <i class="fa-solid fa-gear text-pesantren-gold"></i>
                    <span>Kelola Kelas Ajar di Profil</span>
                </a>
            </div>
        </div>
    </div>

    @if(empty($taughtClasses))
        <!-- State: Guru Belum Memilih Kelas Ajar di Profil -->
        <div class="bg-white/95 rounded-3xl p-10 border border-slate-200 text-center space-y-4 shadow-sm max-w-2xl mx-auto my-8">
            <div class="w-16 h-16 bg-amber-50 text-amber-600 rounded-3xl flex items-center justify-center mx-auto text-3xl shadow-sm border border-amber-200">
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>
            <div class="space-y-1">
                <h2 class="text-lg font-black text-pesantren-charcoal font-serif">Belum Menentukan Kelas yang Diampu</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
                    Anda belum memilih kelas ajar pada profil akun Anda. Silakan tentukan kelas yang Anda ajar agar sistem dapat menampilkan data siswa yang relevan.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('profile.show') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-pesantren-primary hover:bg-[#123c2d] text-white text-xs font-bold rounded-2xl transition shadow-md hover:scale-105">
                    <i class="fa-solid fa-sliders"></i>
                    <span>Atur Kelas Ajar Sekarang</span>
                </a>
            </div>
        </div>
    @else
        <!-- Statistik Ringkasan Siswa Kelas Ajar -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white/95 p-4 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-3.5">
                <div class="w-11 h-11 bg-pesantren-sage/60 text-pesantren-primary rounded-xl flex items-center justify-center text-lg">
                    <i class="fa-solid fa-chalkboard"></i>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold">Kelas Diampu</div>
                    <div class="text-xl font-black text-pesantren-charcoal">{{ count($taughtClasses) }} Kelas</div>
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

        <!-- Filter Tab Kelas & Pencarian Siswa -->
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Navigasi Tab Kelas yang Diampu -->
                <div class="flex flex-wrap items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                    <a href="{{ route('teacher.students.index', array_merge(request()->except('kelas', 'page'), ['kelas' => 'all'])) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 {{ $selectedClass === 'all' ? 'bg-pesantren-primary text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                        <i class="fa-solid fa-border-all text-[11px]"></i>
                        <span>Semua Kelas</span>
                        <span class="ml-1 px-1.5 py-0.2 rounded-md text-[10px] {{ $selectedClass === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $totalStudents }}
                        </span>
                    </a>

                    @foreach($taughtClasses as $cls)
                        @php
                            $cCount = $classCounts[$cls] ?? 0;
                            $isMA = str_contains($cls, '10') || str_contains($cls, '11') || str_contains($cls, '12');
                        @endphp
                        <a href="{{ route('teacher.students.index', array_merge(request()->except('kelas', 'page'), ['kelas' => $cls])) }}"
                           class="px-3 py-2 rounded-xl text-xs font-bold transition flex items-center gap-1.5 {{ $selectedClass === $cls ? 'bg-pesantren-primary text-white shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-600' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $isMA ? 'bg-amber-400' : 'bg-emerald-500' }}"></span>
                            <span>{{ $cls }}</span>
                            <span class="ml-1 px-1.5 py-0.2 rounded-md text-[10px] {{ $selectedClass === $cls ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                                {{ $cCount }}
                            </span>
                        </a>
                    @endforeach
                </div>

                <!-- Form Pencarian Cepat Nama / NIS -->
                <form method="GET" action="{{ route('teacher.students.index') }}" class="flex items-center gap-2">
                    @if($selectedClass !== 'all')
                        <input type="hidden" name="kelas" value="{{ $selectedClass }}">
                    @endif
                    <div class="relative w-full sm:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" 
                               name="search" 
                               value="{{ $search }}" 
                               placeholder="Cari nama atau NIS siswa..." 
                               class="w-full pl-8 pr-3 py-2 text-xs rounded-xl border border-slate-200 focus:outline-none focus:border-pesantren-primary bg-slate-50 focus:bg-white shadow-2xs">
                    </div>
                    <button type="submit" class="bg-pesantren-primary hover:bg-[#123c2d] text-white px-3.5 py-2 rounded-xl text-xs font-bold transition shadow-2xs">
                        Cari
                    </button>
                    @if(!empty($search))
                        <a href="{{ route('teacher.students.index', ['kelas' => $selectedClass]) }}" class="text-xs text-slate-400 hover:text-slate-600 p-2" title="Reset Pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    @endif
                </form>
            </div>
        </div>

        <!-- Tabel Daftar Siswa -->
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-wrap justify-between items-center gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-pesantren-charcoal flex items-center gap-2 font-serif">
                        <i class="fa-solid fa-users-viewfinder text-pesantren-primary"></i> 
                        <span>
                            {{ $selectedClass === 'all' ? 'Seluruh Siswa Kelas Ajar' : 'Siswa ' . $selectedClass }}
                        </span>
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">
                        Menampilkan total <strong class="text-pesantren-charcoal">{{ $students->count() }}</strong> siswa terdaftar
                        @if(!empty($search))
                            dengan kata kunci &ldquo;{{ $search }}&rdquo;
                        @endif
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[11px] font-bold tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3.5 px-5 text-center w-12">No</th>
                            <th class="py-3.5 px-5">Siswa</th>
                            <th class="py-3.5 px-5 font-mono">NIS Siswa</th>
                            <th class="py-3.5 px-5 text-center">Jenjang</th>
                            <th class="py-3.5 px-5 text-center">Kelas</th>
                            <th class="py-3.5 px-5 text-center">Jenis Kelamin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $idx => $student)
                            @php
                                $jenjangSiswa = $student->jenjang ?? (str_contains($student->kelas, 'Kelas 7') || str_contains($student->kelas, 'Kelas 8') || str_contains($student->kelas, 'Kelas 9') ? 'MTs' : 'MA');
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-5 text-center font-bold text-slate-400 text-xs">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="py-3.5 px-5">
                                    <div class="flex items-center space-x-3">
                                        @if($student->avatar)
                                            <img src="{{ asset('storage/' . $student->avatar) }}" 
                                                 alt="{{ $student->name }}" 
                                                 class="w-8 h-8 rounded-xl object-cover border border-slate-200 shadow-2xs"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                            <div class="hidden w-8 h-8 rounded-xl bg-pesantren-sage text-pesantren-primary font-black flex items-center justify-center text-xs shadow-2xs">
                                                {{ strtoupper(substr($student->name, 0, 1)) }}
                                            </div>
                                        @else
                                            <div class="w-8 h-8 rounded-xl bg-pesantren-sage text-pesantren-primary font-black flex items-center justify-center text-xs shadow-2xs">
                                                {{ strtoupper(substr($student->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-bold text-pesantren-charcoal text-xs">
                                                {{ $student->name }}
                                            </div>
                                            <div class="text-[11px] text-slate-400">
                                                {{ $student->email ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-5 font-mono text-xs font-bold text-pesantren-primary">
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
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-pesantren-sage/50 text-pesantren-primary border border-pesantren-primary/20">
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
                                    <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mx-auto mb-2 text-xl">
                                        <i class="fa-solid fa-user-slash"></i>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-600">
                                        @if(!empty($search))
                                            Tidak ditemukan siswa dengan kata kunci &ldquo;{{ $search }}&rdquo;.
                                        @else
                                            Belum ada siswa yang terdaftar di {{ $selectedClass === 'all' ? 'kelas ajar Anda' : 'kelas ' . $selectedClass }}.
                                        @endif
                                    </p>
                                    @if(!empty($search))
                                        <a href="{{ route('teacher.students.index', ['kelas' => $selectedClass]) }}" class="inline-flex items-center gap-1 mt-2 text-xs font-bold text-pesantren-primary hover:underline">
                                            <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                            <span>Kembalikan semua daftar</span>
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

