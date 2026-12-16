@extends('layouts.app')

@section('title', 'Pengumuman Ujian - Admin')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium mb-4 inline-block">← Kembali ke Dashboard Admin</a>
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Pengumuman Ujian</h1>
    <p class="text-gray-600 dark:text-gray-400 mb-8">Pengumuman yang dipasang akan muncul di halaman utama Guru dan Siswa.</p>

    @if(session('success'))
    <div class="mb-6 p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
        <p class="text-green-800 dark:text-green-300 font-medium">{{ session('success') }}</p>
    </div>
    @endif

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 mb-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Buat Pengumuman Baru</h2>
        <form action="{{ route('admin.announcements.store') }}" method="POST">
            @csrf
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Judul Pengumuman</label>
                <input type="text" name="title" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Judul Pengumuman">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Isi Pengumuman</label>
                <textarea name="content" rows="4" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none" placeholder="Isi pengumuman..."></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ditujukan ke</label>
                    <select name="target_role" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                        <option value="all">Semua</option>
                        <option value="guru">Guru</option>
                        <option value="siswa">Siswa</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal Mulai</label>
                    <input type="datetime-local" name="starts_at" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal Berakhir</label>
                    <input type="datetime-local" name="ends_at" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none">
                </div>
            </div>
            <label class="inline-flex items-center">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Aktif</span>
            </label>
            <div class="mt-4">
                <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">Pasang Pengumuman</button>
            </div>
        </form>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Daftar Pengumuman</h2>
        @forelse($announcements as $ann)
        <div class="border-b border-gray-200 dark:border-gray-700 py-4 last:border-b-0">
            <div class="flex justify-between items-start">
                <div>
                    <h3 class="font-medium text-gray-900 dark:text-white">{{ $ann->title }}</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $ann->content }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Target: {{ strtoupper($ann->target_role) }} • Status: {{ $ann->is_active ? 'Aktif' : 'Nonaktif' }} • {{ $ann->created_at->format('d M Y H:i') }}</p>
                </div>
                <form action="{{ route('admin.announcements.destroy', $ann->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-rose-600 hover:text-rose-800 text-sm font-medium">Hapus</button>
                </form>
            </div>
        </div>
        @empty
        <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada pengumuman.</p>
        @endforelse
    </div>
</div>
@endsection
