@extends('layouts.app')

@section('title', 'Beranda Guru')

@section('content')
@if(Auth::check())
    @php $announcements = \App\Models\Announcement::active()->where('target_role', 'all')->orWhere('target_role', Auth::user()->role)->get() @endphp
    <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4 mb-6">
        <h3 class="font-medium text-indigo-700 mb-2">Pengumuman</h3>
        @if($announcements->count())
            <ul class="text-sm text-indigo-800 space-y-1">
                @foreach($announcements as $a)
                    <li>{{$a->title}}</li>
                @endforeach
            </ul>
        @else
            <p class="text-indigo-600">Tidak ada pengumuman.</p>
        @endif
    </div>
@endif

<div class="container mx-auto max-w-6xl px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Selamat Datang, Admin</h1>
        <a href="{{ route('admin.users.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">Dashboard</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Ringkasan</h2>
            <p class="text-gray-600 dark:text-gray-400">Total Pengguna: 0</p>
            <p class="text-gray-600 dark:text-gray-400">Pengumuman Aktif: 0</p>
        </div>
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Aktivitas Terkini</h2>
            <p class="text-gray-600 dark:text-gray-400">Terakhir Login: -</p>
        </div>
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Pengumuman Terkini</h2>
            <div class="text-sm text-gray-600 dark:text-gray-400">Tidak ada pengumuman aktif.</div>
        </div>
    </div>
</div>
@endsection