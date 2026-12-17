@extends('layouts.app')

@section('title', 'Pengaturan Instansi - Admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 py-2">

    @include('admin._hero', [
        'badgeText' => 'Pengaturan Sistem',
        'icon' => 'fa-solid fa-cog',
        'title' => 'Pengaturan Instansi',
        'subtitle' => 'Kelola data Ketua Pimpinan Pondok Pesantren MIC yang tampil otomatis di Kartu Peserta dan cetakan PDF.',
    ])

    @if(session('success'))
    <div class="p-4 bg-pesantren-sage border-l-4 border-pesantren-primary rounded-r-2xl shadow-sm">
        <p class="text-pesantren-charcoal font-bold text-sm">{{ session('success') }}</p>
    </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-pesantren-ivory/95 shadow-sm rounded-3xl p-6 border border-pesantren-sage">
            <div class="flex items-center gap-3 mb-5 pb-3 border-b border-pesantren-sage">
                <div class="w-9 h-9 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-user-tie text-xs"></i>
                </div>
                <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Data Pimpinan</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Nama Lengkap Ketua Pimpinan</label>
                    <input type="text" name="kepala_pimpinan_nama" value="{{ old('kepala_pimpinan_nama', $pimpinan['nama'] ?? '') }}" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" required placeholder="Ketua Pimpinan MIC">
                    <p class="text-xs text-pesantren-charcoal/75 mt-1">Contoh: K.H. Ahmad Suhaimi, Lc.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Gelar Akademik</label>
                    <input type="text" name="kepala_pimpinan_gelar" value="{{ old('kepala_pimpinan_gelar', $pimpinan['gelar'] ?? '') }}" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" placeholder="Lc., M.Pd., dsb.">
                </div>
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">NIP / NIY Pimpinan</label>
                    <input type="text" name="kepala_pimpinan_nip_niy" value="{{ old('kepala_pimpinan_nip_niy', $pimpinan['nip_niy'] ?? '') }}" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" placeholder="19820512 200801 1 002">
                </div>
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Jabatan Pimpinan</label>
                    <input type="text" name="jabatan_pimpinan" value="{{ old('jabatan_pimpinan', $pimpinan['jabatan'] ?? '') }}" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" required placeholder="Ketua Pimpinan Pondok Pesantren">
                </div>
            </div>
        </div>

        <div class="bg-pesantren-ivory/95 shadow-sm rounded-3xl p-6 border border-pesantren-sage">
            <div class="flex items-center gap-3 mb-5 pb-3 border-b border-pesantren-sage">
                <div class="w-9 h-9 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-mosque text-xs"></i>
                </div>
                <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Data Instansi</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Nama Instansi</label>
                    <input type="text" name="nama_instansi" value="{{ old('nama_instansi', $pimpinan['instansi'] ?? '') }}" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" placeholder="Pondok Pesantren MIC Samarinda">
                </div>
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Alamat Instansi</label>
                    <input type="text" name="alamat_instansi" value="{{ old('alamat_instansi', $pimpinan['alamat'] ?? '') }}" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" placeholder="Jl. Sultan Sulaiman, Samarinda">
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-pesantren-primary/90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-pesantren-primary shadow-sm transition">
                <i class="fa-solid fa-floppy-disk text-xs text-pesantren-gold"></i>
                <span>Simpan Pengaturan</span>
            </button>
            <a href="{{ route('admin.users.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-3 bg-pesantren-sage text-pesantren-charcoal text-xs sm:text-sm font-bold rounded-xl hover:bg-pesantren-sage/80 transition">
                Kembali
            </a>
        </div>
    </form>
</div>
@endsection
