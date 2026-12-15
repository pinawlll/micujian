@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6 py-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Import Data Siswa</h1>
            <p class="text-xs text-slate-500 mt-1">Unggah file Excel (.xlsx / .csv) untuk memasukkan data siswa secara otomatis.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="bg-white border border-slate-200 text-slate-700 px-4 py-2 rounded-xl text-xs font-semibold">
            Dashboard
        </a>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 space-y-6">
        <div class="bg-indigo-50 border border-indigo-200 p-4 rounded-2xl text-xs text-indigo-800 space-y-2">
            <div class="font-bold">Format Kolom File Excel:</div>
            <p>Pastikan baris pertama (header) file Excel Anda memiliki nama kolom persis seperti berikut:</p>
            <code class="bg-white px-2 py-1 rounded text-indigo-900 font-mono block">nama | nis | email | role | password</code>
        </div>

        <form action="{{ route('students.import') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Pilih File Excel / CSV</label>
                <input type="file" name="file" required accept=".xlsx, .xls, .csv" 
                       class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
            </div>

            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-2xl text-sm transition shadow-md">
                Unggah & Import Data
            </button>
        </form>
    </div>
</div>
@endsection