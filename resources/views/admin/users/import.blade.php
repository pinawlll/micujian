@extends('layouts.app')

@section('title', 'Impor Akun Massal - Admin')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-6">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">← Kembali ke Manajemen Akun</a>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-2">Impor Akun Massal dari Excel</h1>
        <p class="text-gray-600 dark:text-gray-400 mt-1">Daftarkan banyak Guru dan Siswa sekaligus menggunakan file Excel.</p>
    </div>

    @if(session('import_success'))
    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
        <p class="text-green-800 dark:text-green-300 font-medium">{{ session('import_success') }}</p>
        @if(session('import_errors') && count(session('import_errors')) > 0)
        <div class="mt-3">
            <p class="text-sm font-medium text-amber-700 dark:text-amber-300">Baris berikut dilewati:</p>
            <ul class="mt-1 text-sm text-amber-700 dark:text-amber-300 list-disc list-inside">
                @foreach(session('import_errors') as $err)
                <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
    @endif

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Langkah 1: Unduh Template Excel</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Unduh file template, isi data Guru dan Siswa, lalu unggah kembali file tersebut.</p>
        <a href="{{ route('admin.users.import.template') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            Unduh Template Excel (.xlsx)
        </a>

        <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
            <h3 class="text-sm font-semibold text-blue-900 dark:text-blue-300 mb-2">Kolom yang harus diisi di template:</h3>
            <ul class="text-sm text-blue-800 dark:text-blue-300 list-disc list-inside space-y-1">
                <li><strong>nama</strong> (wajib)</li>
                <li><strong>nis</strong> untuk Siswa, <strong>nip</strong> untuk Guru</li>
                <li><strong>email</strong> (boleh kosong, otomatis dibuat dari NIS/NIP)</li>
                <li><strong>role</strong>: <code>siswa</code> atau <code>guru</code></li>
                <li><strong>kelas</strong>: 7, 8, 9, 10, 11, 12 (hanya untuk Siswa)</li>
                <li><strong>jenjang</strong>: MTs atau MA (otomatis dari kelas jika kosong)</li>
                <li><strong>password</strong>: kata sandi akun</li>
                <li><strong>tempat_lahir, tanggal_lahir, jenis_kelamin</strong>: opsional</li>
            </ul>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-3">Langkah 2: Unggah File Excel</h2>
        <form action="{{ route('admin.users.import.execute') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-4">
                <label for="file" class="block text-sm font-medium text-gray-700 dark:text-gray-300">File Excel (.xlsx, .xls, .csv — maks. 5MB)</label>
                <input type="file" id="file" name="file" accept=".xlsx,.xls,.csv" required class="mt-1 block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 dark:file:bg-indigo-900 dark:file:text-indigo-300">
                @error('file')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-2.5 bg-emerald-600 text-white text-sm font-medium rounded-md hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                Impor Sekarang
            </button>
        </form>
    </div>
</div>
@endsection
