@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6 py-2">

    <!-- Header Banner -->
    <div class="bg-pesantren-primary text-white rounded-3xl p-6 md:p-8 shadow-lg border-b-4 border-pesantren-gold flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-extrabold font-serif tracking-tight">Buat Ujian Baru</h1>
            <p class="text-xs text-pesantren-sage mt-1">Isi formulir di bawah ini untuk membuat sesi ujian baru bagi siswa.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 sm:justify-end">
            <a href="{{ route('exams.index') }}" class="px-5 py-2.5 bg-pesantren-gold/20 hover:bg-pesantren-gold/30 text-white font-extrabold rounded-2xl text-xs transition border border-pesantren-gold/40 flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <a href="{{ route('exams.guide') }}" class="px-5 py-2.5 bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-extrabold rounded-2xl text-xs transition shadow-md flex items-center gap-2 whitespace-nowrap">
                <i class="fa-solid fa-book-open"></i>
                <span>Panduan Membuat Soal</span>
            </a>
        </div>
    </div>

    <!-- Form Container -->
    <div class="bg-white/95 rounded-3xl p-6 md:p-8 border border-slate-200/80 shadow-md space-y-6">
        <form action="{{ route('exams.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Form Fields Component -->
            @include('exams.teacher.form')

            <div class="flex justify-end pt-4 border-t border-slate-100">
                <button type="submit" class="px-8 py-3.5 bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold rounded-2xl text-xs transition shadow-lg flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan & Lanjut Buat Soal</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection