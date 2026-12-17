@extends('layouts.app')

@section('title', 'Pengumuman Ujian - Admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 py-2">

    @include('admin._hero', [
        'badgeText' => 'Informasi & Komunikasi',
        'icon' => 'fa-solid fa-bullhorn',
        'title' => 'Pengumuman Ujian',
        'subtitle' => 'Pengumuman yang dipasang akan tampil otomatis di halaman utama Guru dan Siswa sesuai target role.',
    ])

    @if(session('success'))
    <div class="p-4 bg-pesantren-sage border-l-4 border-pesantren-primary rounded-r-2xl shadow-sm">
        <p class="text-pesantren-charcoal font-bold text-sm">{{ session('success') }}</p>
    </div>
    @endif

    <div class="bg-pesantren-ivory/95 shadow-sm rounded-3xl p-6 border border-pesantren-sage">
        <div class="flex items-center gap-3 mb-5 pb-3 border-b border-pesantren-sage">
            <div class="w-9 h-9 rounded-xl bg-pesantren-primary text-white flex items-center justify-center shrink-0">
                <i class="fa-solid fa-plus text-xs"></i>
            </div>
            <div>
                <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Buat Pengumuman Baru</h2>
                <p class="text-xs text-pesantren-charcoal/80">Isi judul, konten, serta jadwal tayang pengumuman.</p>
            </div>
        </div>

        <form action="{{ route('admin.announcements.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Judul Pengumuman</label>
                <input type="text" name="title" required class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" placeholder="Judul Pengumuman">
            </div>
            <div>
                <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Isi Pengumuman</label>
                <textarea name="content" rows="4" required class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none" placeholder="Isi pengumuman..."></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Ditujukan ke</label>
                    <select name="target_role" required class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none">
                        <option value="all">Semua</option>
                        <option value="guru">Guru</option>
                        <option value="siswa">Siswa</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Tanggal Mulai</label>
                    <input type="datetime-local" name="starts_at" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-pesantren-charcoal uppercase tracking-wider mb-1.5">Tanggal Berakhir</label>
                    <input type="datetime-local" name="ends_at" class="w-full px-3.5 py-2.5 border border-pesantren-primary/30 rounded-xl bg-white text-pesantren-charcoal text-sm focus:ring-2 focus:ring-pesantren-primary focus:border-pesantren-primary outline-none">
                </div>
            </div>
            <label class="inline-flex items-center cursor-pointer pt-1">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-pesantren-primary/40 text-pesantren-primary focus:ring-pesantren-primary">
                <span class="ml-2 text-sm font-semibold text-pesantren-charcoal">Aktifkan pengumuman sekarang</span>
            </label>
            <div class="pt-2">
                <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-pesantren-primary text-white text-xs sm:text-sm font-bold rounded-xl hover:bg-pesantren-primary/90 shadow-sm transition">
                    <i class="fa-solid fa-bullhorn text-xs"></i>
                    <span>Pasang Pengumuman</span>
                </button>
            </div>
        </form>
    </div>

    <div class="bg-pesantren-ivory/95 shadow-sm rounded-3xl p-6 border border-pesantren-sage">
        <div class="flex items-center justify-between gap-2 mb-4 pb-3 border-b border-pesantren-sage">
            <h2 class="text-base font-extrabold text-pesantren-charcoal font-serif">Daftar Pengumuman</h2>
            <span class="px-3 py-1 rounded-full bg-pesantren-sage text-pesantren-primary text-xs font-bold">{{ $announcements->count() }} Item</span>
        </div>
        @forelse($announcements as $ann)
        <div class="border-b border-pesantren-sage py-4 last:border-b-0">
            <div class="flex justify-between items-start gap-4">
                <div class="min-w-0">
                    <h3 class="font-bold text-pesantren-charcoal text-sm">{{ $ann->title }}</h3>
                    <p class="text-sm text-pesantren-charcoal/90 mt-1 leading-relaxed">{{ $ann->content }}</p>
                    <div class="flex flex-wrap items-center gap-2 mt-2.5">
                        <span class="px-2.5 py-0.5 rounded-lg bg-pesantren-sage text-pesantren-charcoal text-xs font-bold">Target: {{ strtoupper($ann->target_role) }}</span>
                        <span class="px-2.5 py-0.5 rounded-lg {{ $ann->is_active ? 'bg-pesantren-primary text-white' : 'bg-pesantren-gold/40 text-pesantren-charcoal' }} text-xs font-bold">{{ $ann->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        <span class="text-xs text-pesantren-charcoal/75">{{ $ann->created_at->format('d M Y H:i') }}</span>
                    </div>
                </div>
                <form action="{{ route('admin.announcements.destroy', $ann->id) }}" method="POST"
                      data-mic-confirm="Apakah Anda yakin ingin menghapus pengumuman ini?"
                      data-mic-confirm-title="Hapus Pengumuman"
                      data-mic-confirm-danger="1"
                      data-mic-confirm-ok="Ya, Hapus">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-pesantren-sage text-pesantren-charcoal hover:bg-pesantren-gold/50 text-xs font-bold transition">
                        <i class="fa-solid fa-trash"></i> Hapus
                    </button>
                </form>
            </div>
        </div>
        @empty
        <p class="text-sm text-pesantren-charcoal/80 italic py-4 text-center">Belum ada pengumuman.</p>
        @endforelse
    </div>
</div>
@endsection
