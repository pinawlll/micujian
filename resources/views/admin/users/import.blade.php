@extends('layouts.app')

@section('title', 'Impor Akun Massal - Admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 py-2">

    @include('admin._hero', [
        'badgeText' => 'Manajemen Akun',
        'icon' => 'fa-solid fa-file-import',
        'title' => 'Impor Akun Massal dari Excel',
        'subtitle' => 'Daftarkan banyak akun Guru dan Siswa sekaligus menggunakan template Excel resmi MICXAM.',
        'actions' => '<a href="' . route('admin.users.import.template') . '" class="bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-black px-5 py-3 rounded-2xl shadow-lg transition inline-flex items-center gap-2 text-xs hover:scale-105"><i class="fa-solid fa-download"></i><span>Unduh Template (.xlsx)</span></a>',
    ])

    @if(session('import_success'))
    <div class="p-5 bg-pesantren-sage border-l-4 border-pesantren-primary rounded-r-2xl shadow-sm">
        <p class="text-pesantren-charcoal font-bold">{{ session('import_success') }}</p>
        @if(session('import_errors') && count(session('import_errors')) > 0)
        <div class="mt-3 p-3.5 bg-pesantren-ivory rounded-xl border border-pesantren-gold">
            <p class="text-sm font-bold text-pesantren-charcoal">Baris berikut dilewati:</p>
            <ul class="mt-1 text-sm text-pesantren-charcoal list-disc list-inside space-y-0.5">
                @foreach(session('import_errors') as $err)
                <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Langkah 1 -->
        <div class="bg-pesantren-ivory/95 shadow-sm rounded-3xl p-6 border border-pesantren-sage flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <div class="flex items-center gap-3 pb-3 border-b border-pesantren-sage">
                    <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-white font-extrabold flex items-center justify-center text-sm shrink-0">1</span>
                    <div>
                        <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Unduh Template Excel</h2>
                        <p class="text-xs text-pesantren-charcoal/80">Isi data Guru dan Siswa sesuai kolom.</p>
                    </div>
                </div>

                <div class="p-4 bg-pesantren-sage/60 rounded-2xl border border-pesantren-primary/15">
                    <h3 class="text-xs font-extrabold text-pesantren-charcoal uppercase tracking-wider mb-2">Kolom Wajib &amp; Opsional:</h3>
                    <ul class="text-xs text-pesantren-charcoal list-disc list-inside space-y-1.5 leading-relaxed">
                        <li><strong>nama</strong> (wajib)</li>
                        <li><strong>nis</strong> untuk Siswa, <strong>nip</strong> untuk Guru</li>
                        <li><strong>email</strong> (boleh kosong, otomatis dibuat dari NIS/NIP)</li>
                        <li><strong>role</strong>: <code class="bg-pesantren-ivory px-1.5 py-0.5 rounded text-pesantren-primary font-mono">siswa</code> atau <code class="bg-pesantren-ivory px-1.5 py-0.5 rounded text-pesantren-primary font-mono">guru</code></li>
                        <li><strong>kelas</strong>: 7, 8, 9, 10, 11, 12 (khusus Siswa)</li>
                        <li><strong>jenjang</strong>: MTs atau MA (otomatis dari kelas jika kosong)</li>
                        <li><strong>password</strong>: kata sandi akun</li>
                        <li><strong>tempat_lahir, tanggal_lahir, jenis_kelamin</strong>: opsional</li>
                    </ul>
                </div>
            </div>

            <a href="{{ route('admin.users.import.template') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-pesantren-gold text-pesantren-charcoal text-xs sm:text-sm font-bold rounded-xl hover:bg-pesantren-gold/90 shadow-xs transition">
                <i class="fa-solid fa-download text-xs"></i>
                <span>Unduh Template Excel (.xlsx)</span>
            </a>
        </div>

        <!-- Langkah 2 -->
        <div class="bg-pesantren-ivory/95 shadow-sm rounded-3xl p-6 border border-pesantren-sage flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-pesantren-sage">
                    <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-white font-extrabold flex items-center justify-center text-sm shrink-0">2</span>
                    <div>
                        <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Unggah File Excel</h2>
                        <p class="text-xs text-pesantren-charcoal/80">Format .xlsx, .xls, atau .csv (maks. 5MB).</p>
                    </div>
                </div>

                <form action="{{ route('admin.users.import.execute') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    <div>
                        <label for="file" class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-2">Pilih File Excel</label>
                        <input type="file" id="file" name="file" accept=".xlsx,.xls,.csv" required class="block w-full text-sm text-pesantren-charcoal bg-white border border-pesantren-primary/30 rounded-xl p-2 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-pesantren-sage file:text-pesantren-charcoal hover:file:bg-pesantren-sage/80 cursor-pointer">
                        @error('file')<p class="mt-1 text-xs text-rose-700 font-semibold">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="w-full inline-flex justify-center items-center gap-2 px-6 py-3 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-pesantren-primary/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-pesantren-primary shadow-sm transition">
                        <i class="fa-solid fa-file-arrow-up text-xs"></i>
                        <span>Impor Sekarang</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
