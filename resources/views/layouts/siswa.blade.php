@extends('layouts.app')

@section('title', 'Beranda Siswa')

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
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Selamat Datang, Siswa</h1>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Ujian Mendatang</h2>
            <p class="text-gray-600 dark:text-gray-400">Tidak ada ujian yang dijadwalkan.</p>
        </div>
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Hasil Ujian</h2>
            <p class="text-gray-600 dark:text-gray-400">Belum ada hasil ujian.</p>
        </div>
    </div>
</div>
@endsection