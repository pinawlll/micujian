@extends('layouts.app')

@section('title', 'Kenaikan Kelas Massal - Admin')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium mb-4 inline-block">← Kembali ke Manajemen Akun</a>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Kenaikan Kelas Massal</h1>
    <p class="text-gray-600 dark:text-gray-400 mb-8">Pindahkan semua siswa dari satu kelas ke kelas lain (untuk pergantian tahun ajaran).</p>

    @if(session('success'))
    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
        <p class="text-green-800 dark:text-green-300 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    <form action="{{ route('admin.users.promote.execute') }}" method="POST">
        @csrf
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jenjang Asal</label>
                    <select name="from_jenjang" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="">Pilih...</option>
                        <option value="MTs">MTs</option>
                        <option value="MA">MA</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kelas Asal</label>
                    <select name="from_kelas" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="">Pilih...</option>
                        @for($i = 7; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                        <option value="Lulus">Lulus</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kelas Tujuan</label>
                    <select name="to_kelas" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="">Pilih...</option>
                        @for($i = 7; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                        <option value="Lulus">Lulus</option>
                    </select>
                </div>
            </div>
        </div>

        <button type="submit" onclick="return confirm('Apakah Anda yakin ingin memproses kenaikan kelas massal ini? Semua siswa pada kelas yang dipilih akan dipindahkan.');" class="w-full sm:w-auto px-6 py-2.5 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            Proses Kenaikan Kelas
        </button>
    </form>
</div>
@endsection
