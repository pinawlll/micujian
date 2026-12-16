@extends('layouts.app')

@section('title', 'Pengaturan Instansi - Admin')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium mb-4 inline-block">← Kembali ke Dashboard Admin</a>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Pengaturan Instansi</h1>
    <p class="text-gray-600 dark:text-gray-400 mb-8">Kelola data Ketua Pimpinan Pondok Pesantren MIC. Data ini akan muncul secara otomatis di tanda tangan setiap cetakan PDF (Rekap Akun Admin, Kartu Peserta, Rekap Hasil Ujian Guru).</p>

    @if(session('success'))
    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
        <p class="text-green-800 dark:text-green-300 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Data Pimpinan</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap Ketua Pimpinan</label>
                    <input type="text" name="kepala_pimpinan_nama" value="{{ old('kepala_pimpinan_nama', $pimpinan['nama'] ?? '') }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required placeholder="Ketua Pimpinan MIC">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Contoh: K.H. Ahmad Suhaimi, Lc.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Gelar Akademik</label>
                    <input type="text" name="kepala_pimpinan_gelar" value="{{ old('kepala_pimpinan_gelar', $pimpinan['gelar'] ?? '') }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Lc., M.Pd., dsb.">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">NIP / NIY Pimpinan</label>
                    <input type="text" name="kepala_pimpinan_nip_niy" value="{{ old('kepala_pimpinan_nip_niy', $pimpinan['nip_niy'] ?? '') }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="19820512 200801 1 002">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jabatan Pimpinan</label>
                    <input type="text" name="jabatan_pimpinan" value="{{ old('jabatan_pimpinan', $pimpinan['jabatan'] ?? '') }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" required placeholder="Ketua Pimpinan Pondok Pesantren">
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Data Instansi</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Instansi</label>
                    <input type="text" name="nama_instansi" value="{{ old('nama_instansi', $pimpinan['instansi'] ?? '') }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Pondok Pesantren MIC Samarinda">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Alamat Instansi</label>
                    <input type="text" name="alamat_instansi" value="{{ old('alamat_instansi', $pimpinan['alamat'] ?? '') }}" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Jl. Sultan Sulaiman, Samarinda">
                </div>
            </div>
        </div>

        <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            Simpan Pengaturan
        </button>
    </form>
</div>
@endsection
