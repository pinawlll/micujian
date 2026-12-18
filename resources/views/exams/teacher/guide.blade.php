@extends('layouts.app')

@section('title', 'Panduan Membuat Soal — MIC')

@push('styles')
<style>
    html {
        scroll-behavior: smooth;
    }

    .mic-guide-anchor {
        scroll-margin-top: 6.5rem;
    }

    @media (prefers-reduced-motion: reduce) {
        html {
            scroll-behavior: auto;
        }
    }
</style>
@endpush

@section('content')
<div id="panduan-soal" class="max-w-6xl mx-auto space-y-6 py-2">

    <!-- Header -->
    <div class="relative overflow-hidden bg-pesantren-primary text-white rounded-3xl p-6 md:p-8 shadow-lg border-b-4 border-pesantren-gold">
        <div class="pointer-events-none absolute -right-16 -top-20 w-56 h-56 rounded-full bg-pesantren-gold/15 blur-2xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -left-20 -bottom-24 w-64 h-64 rounded-full bg-white/5 blur-2xl" aria-hidden="true"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-2xl space-y-3">
                <span class="inline-flex items-center gap-2 rounded-full bg-pesantren-gold/20 border border-pesantren-gold/40 px-3 py-1 text-[10px] font-extrabold uppercase tracking-[0.2em] text-pesantren-gold">
                    <i class="fa-solid fa-graduation-cap text-[10px]"></i>
                    Panduan Guru
                </span>
                <h1 class="text-2xl md:text-3xl font-extrabold font-serif tracking-tight">Panduan Membuat Soal</h1>
                <p class="text-xs md:text-sm text-pesantren-sage leading-relaxed">
                    Langkah sederhana menyusun soal ujian mulai dari membuat ujian, menulis pertanyaan, menentukan kunci jawaban, hingga memastikan soal siap dikerjakan siswa.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 shrink-0">
                <a href="{{ route('exams.create') }}"
                   class="px-5 py-2.5 bg-pesantren-gold hover:bg-pesantren-gold/90 text-pesantren-charcoal font-extrabold rounded-2xl text-xs transition shadow-md flex items-center justify-center gap-2 whitespace-nowrap">
                    <i class="fa-solid fa-plus"></i>
                    <span>Buat Ujian Baru</span>
                </a>
                <a href="{{ route('exams.index') }}"
                   class="px-5 py-2.5 bg-white/10 hover:bg-white/20 text-white font-extrabold rounded-2xl text-xs transition border border-pesantren-gold/40 flex items-center justify-center gap-2 whitespace-nowrap">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Daftar Ujian</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Ringkasan Alur -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm p-4 flex items-start gap-3">
            <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">1</span>
            <div>
                <h3 class="text-xs font-extrabold text-pesantren-charcoal">Buat Ujian</h3>
                <p class="text-[11px] text-slate-500 leading-relaxed mt-0.5">Isi identitas ujian, target kelas, durasi, dan token.</p>
            </div>
        </div>
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm p-4 flex items-start gap-3">
            <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">2</span>
            <div>
                <h3 class="text-xs font-extrabold text-pesantren-charcoal">Tulis Soal</h3>
                <p class="text-[11px] text-slate-500 leading-relaxed mt-0.5">Tambahkan pilihan jawaban atau jawaban acuan essay.</p>
            </div>
        </div>
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm p-4 flex items-start gap-3">
            <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">3</span>
            <div>
                <h3 class="text-xs font-extrabold text-pesantren-charcoal">Tentukan Kunci</h3>
                <p class="text-[11px] text-slate-500 leading-relaxed mt-0.5">Pilih kunci pilihan ganda atau isi kata kunci essay.</p>
            </div>
        </div>
        <div class="bg-white/95 rounded-2xl border border-slate-200/80 shadow-sm p-4 flex items-start gap-3">
            <span class="w-9 h-9 rounded-xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">4</span>
            <div>
                <h3 class="text-xs font-extrabold text-pesantren-charcoal">Simpan &amp; Periksa</h3>
                <p class="text-[11px] text-slate-500 leading-relaxed mt-0.5">Pastikan daftar soal lengkap sebelum ujian diaktifkan.</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[250px_minmax(0,1fr)] gap-6 items-start">

        <!-- Daftar Isi -->
        <aside class="lg:sticky lg:top-24 bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-4 lg:p-5 space-y-3">
            <h2 class="text-[10px] font-extrabold uppercase tracking-[0.2em] text-pesantren-gold flex items-center gap-2">
                <i class="fa-solid fa-list-ul"></i>
                Daftar Isi
            </h2>
            <nav class="flex lg:flex-col gap-1.5 overflow-x-auto lg:overflow-visible pb-1 lg:pb-0">
                <a href="#buat-ujian" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">1. Membuat Ujian Baru</a>
                <a href="#tambah-soal" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">2. Menulis Soal</a>
                <a href="#pilihan-jawaban" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">3. Pilihan Jawaban</a>
                <a href="#kunci-jawaban" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">4. Kunci Jawaban</a>
                <a href="#bobot-nilai" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">5. Bobot &amp; Nilai</a>
                <a href="#gambar-soal" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">6. Gambar Soal</a>
                <a href="#simpan-soal" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">7. Menyimpan Soal</a>
                <a href="#masukkan-ujian" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">8. Soal Masuk Ujian</a>
                <a href="#impor-massal" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">9. Impor Banyak Soal</a>
                <a href="#contoh-soal" class="shrink-0 rounded-xl px-3 py-2 text-[11px] font-bold text-slate-600 hover:bg-pesantren-sage/50 hover:text-pesantren-primary transition whitespace-nowrap">10. Contoh Soal</a>
            </nav>
        </aside>

        <!-- Isi Panduan -->
        <main class="space-y-5">

            <!-- 1. Membuat Ujian Baru -->
            <section id="buat-ujian" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">01</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Membuat Ujian Baru</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Mulai dari halaman <strong class="text-pesantren-charcoal">Buat Ujian Baru</strong> untuk menyiapkan wadah ujian sebelum soal ditambahkan.</p>
                    </div>
                </div>

                <ol class="space-y-3 text-[13px] text-slate-600 leading-relaxed">
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">1</span>
                        <span>Buka menu <strong class="text-pesantren-charcoal">Daftar Ujian</strong>, lalu klik tombol <strong class="text-pesantren-charcoal">+ Buat Ujian Baru</strong>.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">2</span>
                        <span>Isi <strong class="text-pesantren-charcoal">Judul Ujian</strong>, <strong class="text-pesantren-charcoal">Mata Pelajaran</strong>, dan pilih <strong class="text-pesantren-charcoal">Jenjang Unit Pendidikan</strong> (MTs atau MA).</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">3</span>
                        <span>Centang <strong class="text-pesantren-charcoal">Target Kelas Ujian</strong> yang dapat mengerjakan ujian tersebut.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">4</span>
                        <span>Atur <strong class="text-pesantren-charcoal">Durasi Pengerjaan</strong> dan <strong class="text-pesantren-charcoal">Waktu Mulai</strong>. Waktu selesai akan terisi otomatis mengikuti durasi.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">5</span>
                        <span>Lengkapi <strong class="text-pesantren-charcoal">Deskripsi / Petunjuk Ujian</strong>, <strong class="text-pesantren-charcoal">Token Kunci Ujian</strong>, opsi pengacakan soal/opsi, dan status aktif. Klik <strong class="text-pesantren-charcoal">Simpan &amp; Lanjut Buat Soal</strong>.</span>
                    </li>
                </ol>

                <div class="rounded-2xl bg-pesantren-sage/35 border border-pesantren-sage p-4 text-[12px] text-pesantren-charcoal/80 leading-relaxed">
                    <i class="fa-solid fa-circle-info text-pesantren-primary mr-1.5"></i>
                    Setelah disimpan, Anda akan diarahkan ke halaman <strong>Kelola Ujian &amp; Soal</strong>. Semua soal yang Anda tambahkan di halaman ini langsung masuk ke ujian tersebut.
                </div>
            </section>

            <!-- 2. Menulis Soal -->
            <section id="tambah-soal" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">02</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Menulis Soal Baru</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Gunakan kartu <strong class="text-pesantren-charcoal">Tambah Soal Baru Secara Manual</strong> di halaman kelola ujian.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-extrabold text-pesantren-primary">
                            <span class="w-7 h-7 rounded-lg bg-pesantren-gold/20 text-pesantren-primary flex items-center justify-center"><i class="fa-solid fa-list-check text-[11px]"></i></span>
                            Pilihan Ganda
                        </div>
                        <p class="text-[12px] text-slate-600 leading-relaxed">Pilih tipe <strong>Pilihan Ganda</strong>, tulis pertanyaan, tentukan <strong>Jumlah Pilihan Jawaban</strong> (4 atau 5), isi pilihan A&ndash;D atau A&ndash;E, lalu pilih satu kunci jawaban yang benar.</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <div class="flex items-center gap-2 text-xs font-extrabold text-pesantren-primary">
                            <span class="w-7 h-7 rounded-lg bg-pesantren-gold/20 text-pesantren-primary flex items-center justify-center"><i class="fa-solid fa-pen-nib text-[11px]"></i></span>
                            Essay Makna
                        </div>
                        <p class="text-[12px] text-slate-600 leading-relaxed">Pilih tipe <strong>Soal Essay (Penilaian Otomatis Berbasis Makna)</strong>, tulis pertanyaan uraian, lalu isi jawaban acuan dan kata kunci.</p>
                    </div>
                </div>

                <ul class="space-y-2.5 text-[13px] text-slate-600 leading-relaxed list-none">
                    <li class="flex gap-2.5"><i class="fa-solid fa-check text-pesantren-gold mt-1 text-[11px]"></i><span>Tulis pertanyaan dengan kalimat yang jelas dan tidak ambigu di kolom <strong class="text-pesantren-charcoal">Pertanyaan Soal</strong>.</span></li>
                    <li class="flex gap-2.5"><i class="fa-solid fa-check text-pesantren-gold mt-1 text-[11px]"></i><span>Tidak perlu menulis nomor urut secara manual &mdash; sistem menampilkan urutan soal secara otomatis.</span></li>
                    <li class="flex gap-2.5"><i class="fa-solid fa-check text-pesantren-gold mt-1 text-[11px]"></i><span>Gunakan gambar pendukung bila pertanyaan membutuhkan diagram, grafik, atau ilustrasi (lihat bagian <a href="#gambar-soal" class="text-pesantren-primary font-bold hover:underline">Gambar Soal</a>).</span></li>
                </ul>
            </section>

            <!-- 3. Pilihan Jawaban -->
            <section id="pilihan-jawaban" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">03</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Menambahkan Pilihan Jawaban</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Bagian pilihan jawaban hanya muncul saat tipe soal <strong class="text-pesantren-charcoal">Pilihan Ganda</strong> dipilih.</p>
                    </div>
                </div>

                <ol class="space-y-3 text-[13px] text-slate-600 leading-relaxed">
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">1</span>
                        <span>Pada bagian pilihan jawaban, pilih <strong class="text-pesantren-charcoal">Jumlah Pilihan Jawaban</strong>: <strong class="text-pesantren-charcoal">4 Pilihan (A&ndash;D)</strong> atau <strong class="text-pesantren-charcoal">5 Pilihan (A&ndash;E)</strong>.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">2</span>
                        <span>Isi kolom <strong class="text-pesantren-charcoal">Pilihan A</strong>, <strong class="text-pesantren-charcoal">Pilihan B</strong>, <strong class="text-pesantren-charcoal">Pilihan C</strong>, dan <strong class="text-pesantren-charcoal">Pilihan D</strong>. Keempatnya wajib diisi.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">3</span>
                        <span>Jika memilih <strong class="text-pesantren-charcoal">5 Pilihan (A&ndash;E)</strong>, kolom <strong class="text-pesantren-charcoal">Pilihan E</strong> muncul otomatis dan wajib diisi. Pengaturan ini tersedia di formulir tambah soal maupun saat mengedit soal.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">4</span>
                        <span>Buat pengecoh yang masuk akal, panjang pilihan relatif seimbang, dan hindari pilihan yang saling tumpang tindih.</span>
                    </li>
                </ol>

                <div class="rounded-2xl bg-pesantren-sage/35 border border-pesantren-sage p-4 text-[12px] text-pesantren-charcoal/80 leading-relaxed space-y-1.5">
                    <p><i class="fa-solid fa-lightbulb text-pesantren-gold mr-1.5"></i>Jika memilih 4 pilihan, kolom dan kunci jawaban E tidak digunakan sehingga soal tetap aman jika suatu saat diubah kembali ke 4 pilihan.</p>
                    <p><i class="fa-solid fa-file-import text-pesantren-primary mr-1.5"></i>Pada fitur impor, opsi A&ndash;E dikenali otomatis sesuai format soal yang ditulis.</p>
                    <p><i class="fa-solid fa-pen-nib text-pesantren-primary mr-1.5"></i>Pada soal <strong>Essay</strong>, kolom pilihan jawaban disembunyikan otomatis dan diganti dengan kolom kunci jawaban acuan serta kriteria penilaian.</p>
                </div>
            </section>

            <!-- 4. Kunci Jawaban -->
            <section id="kunci-jawaban" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">04</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Menentukan Kunci Jawaban</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Kunci jawaban menentukan penilaian otomatis siswa.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl border border-pesantren-primary/15 bg-pesantren-ivory/80 p-4 space-y-2">
                        <h3 class="text-xs font-extrabold text-pesantren-primary uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-pesantren-gold"></i>
                            Pilihan Ganda
                        </h3>
                        <p class="text-[13px] text-slate-600 leading-relaxed">
                            Pilih jawaban yang benar pada dropdown <strong class="text-pesantren-charcoal">Kunci Jawaban Benar</strong>. Jika jumlah pilihan 4, kunci tersedia A&ndash;D; jika jumlah pilihan 5, kunci tersedia A&ndash;E. Kunci harus sesuai dengan salah satu pilihan yang diisi. Sistem memberi nilai penuh untuk jawaban yang tepat.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-pesantren-primary/15 bg-pesantren-ivory/80 p-4 space-y-3">
                        <h3 class="text-xs font-extrabold text-pesantren-primary uppercase tracking-wider flex items-center gap-2">
                            <i class="fa-solid fa-pen-to-square text-pesantren-gold"></i>
                            Essay Makna
                        </h3>
                        <ul class="space-y-2 text-[13px] text-slate-600 leading-relaxed">
                            <li class="flex gap-2.5"><i class="fa-solid fa-check text-pesantren-gold mt-1 text-[11px]"></i><span><strong class="text-pesantren-charcoal">Kunci Jawaban Utuh / Acuan Ideal</strong>: tulis jawaban ideal secara lengkap dan jelas.</span></li>
                            <li class="flex gap-2.5"><i class="fa-solid fa-check text-pesantren-gold mt-1 text-[11px]"></i><span><strong class="text-pesantren-charcoal">Kriteria Penilaian / Kata Kunci Tambahan</strong>: tulis kata kunci penting yang dipisahkan koma, misalnya <em>kebersihan, iman, tanggung jawab</em>.</span></li>
                        </ul>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1">
                            <div class="rounded-xl bg-white border border-slate-200 p-3">
                                <span class="text-[10px] font-extrabold text-rose-600 uppercase tracking-wider">Skor 0</span>
                                <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">Jawaban kosong atau tidak memuat kata kunci yang cocok.</p>
                            </div>
                            <div class="rounded-xl bg-white border border-slate-200 p-3">
                                <span class="text-[10px] font-extrabold text-amber-600 uppercase tracking-wider">Skor 75</span>
                                <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">Kata kunci cocok, tetapi jawaban terlalu singkat (kurang dari 5 kata).</p>
                            </div>
                            <div class="rounded-xl bg-white border border-slate-200 p-3">
                                <span class="text-[10px] font-extrabold text-emerald-700 uppercase tracking-wider">Skor 100</span>
                                <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">Kata kunci cocok dan dijelaskan dalam kalimat utuh (5 kata atau lebih).</p>
                            </div>
                        </div>
                        <p class="text-[12px] text-slate-500 leading-relaxed">
                            Nilai essay bersifat rekomendasi otomatis. Guru tetap dapat memeriksa dan menyesuaikan nilai essay pada halaman hasil ujian.
                        </p>
                    </div>
                </div>
            </section>

            <!-- 5. Bobot dan Nilai -->
            <section id="bobot-nilai" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">05</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Mengatur Bobot dan Nilai</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Sistem menghitung bobot nilai secara otomatis dan konsisten untuk semua peserta.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <h3 class="text-xs font-extrabold text-pesantren-primary uppercase tracking-wider">Nilai Pilihan Ganda</h3>
                        <p class="text-[13px] text-slate-600 leading-relaxed">Setiap soal pilihan ganda bernilai setara. Nilai PG dihitung dari persentase jawaban benar terhadap total soal PG (skala 0&ndash;100).</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <h3 class="text-xs font-extrabold text-pesantren-primary uppercase tracking-wider">Nilai Essay</h3>
                        <p class="text-[13px] text-slate-600 leading-relaxed">Setiap soal essay berbobot 2 poin. Nilai essay dihitung dari total perolehan poin terhadap nilai maksimal (skala 0&ndash;100), lalu dapat dikoreksi guru.</p>
                    </div>
                </div>

                <div class="rounded-2xl bg-pesantren-primary text-white p-4 sm:p-5 space-y-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-pesantren-gold flex items-center gap-2">
                        <i class="fa-solid fa-scale-balanced"></i>
                        Rumus Nilai Akhir
                    </h3>
                    <ul class="text-[12px] sm:text-[13px] text-pesantren-sage leading-relaxed space-y-1.5">
                        <li>&bull; <strong class="text-white">Bobot merata per soal</strong>: setiap soal (baik PG maupun Essay) memiliki bobot yang sama, yaitu <strong class="text-white">100 &divide; total seluruh soal</strong>.</li>
                        <li>&bull; Contoh: jika ujian terdiri dari 20 PG dan 5 Essay (total 25 soal), bobot tiap soal adalah 4 poin. Jika 20 PG benar dan 5 Essay belum dinilai/kosong, nilai akhir = 80.</li>
                        <li>&bull; Nilai PG dan nilai Essay tetap ditampilkan sebagai persentase masing-masing kategori (skala 0&ndash;100).</li>
                    </ul>
                </div>

                <p class="text-[13px] text-slate-600 leading-relaxed">
                    Guru tidak perlu mengisi bobot manual pada setiap soal. Untuk memberi penekanan pada materi tertentu, sesuaikan komposisi jumlah soal. Nilai essay dapat disesuaikan melalui halaman hasil/koreksi essay ujian.
                </p>
            </section>

            <!-- 6. Gambar Soal -->
            <section id="gambar-soal" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">06</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Menggunakan Gambar Jika Tersedia</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Gambar pendukung bersifat opsional dan dapat dilampirkan pada soal pilihan ganda maupun essay.</p>
                    </div>
                </div>

                <ol class="space-y-3 text-[13px] text-slate-600 leading-relaxed">
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">1</span>
                        <span>Pada bagian <strong class="text-pesantren-charcoal">Gambar Pendukung Soal (Opsional)</strong>, klik tombol pilih file dan cari gambar yang ingin digunakan.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">2</span>
                        <span>Format yang didukung: <strong class="text-pesantren-charcoal">JPG, JPEG, PNG, atau WEBP</strong> dengan ukuran maksimal <strong class="text-pesantren-charcoal">3MB</strong>.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">3</span>
                        <span>Pratinjau gambar akan muncul. Jika salah pilih, klik <strong class="text-pesantren-charcoal">Batal Pilih</strong> sebelum menyimpan soal.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">4</span>
                        <span>Saat mengedit soal, Anda dapat melihat gambar saat ini, mencentang <strong class="text-pesantren-charcoal">Hapus Gambar</strong>, atau mengunggah gambar pengganti.</span>
                    </li>
                </ol>

                <div class="rounded-2xl bg-pesantren-sage/35 border border-pesantren-sage p-4 text-[12px] text-pesantren-charcoal/80 leading-relaxed">
                    <i class="fa-solid fa-image text-pesantren-primary mr-1.5"></i>
                    Gunakan gambar yang tajam dan mudah dibaca. Hindari gambar yang terlalu kecil atau memuat teks yang tidak terbaca di layar siswa.
                </div>
            </section>

            <!-- 7. Menyimpan Soal -->
            <section id="simpan-soal" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">07</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Menyimpan dan Mengelola Soal</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Setelah soal selesai ditulis, simpan lalu periksa daftar soal ujian.</p>
                    </div>
                </div>

                <ol class="space-y-3 text-[13px] text-slate-600 leading-relaxed">
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">1</span>
                        <span>Klik tombol <strong class="text-pesantren-charcoal">Tambahkan Soal Ini</strong>. Soal langsung tersimpan dan tampil pada daftar <strong class="text-pesantren-charcoal">Daftar Soal Ujian</strong>.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">2</span>
                        <span>Periksa kembali teks soal, pilihan, kunci jawaban, dan gambar. Gunakan tombol <strong class="text-pesantren-charcoal">Edit</strong> untuk memperbaiki, lalu simpan dengan <strong class="text-pesantren-charcoal">Simpan Perubahan Soal</strong>.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">3</span>
                        <span>Gunakan tombol <strong class="text-pesantren-charcoal">Hapus</strong> untuk membuang soal yang tidak diperlukan. Konfirmasi penghapusan akan muncul terlebih dahulu.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">4</span>
                        <span>Jika ada kolom yang belum lengkap, sistem menampilkan pesan kesalahan. Perbaiki kolom tersebut lalu simpan ulang.</span>
                    </li>
                </ol>
            </section>

            <!-- 8. Memasukkan Soal ke Ujian -->
            <section id="masukkan-ujian" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">08</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Memasukkan Soal ke Ujian</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Soal yang ditambahkan melalui halaman kelola ujian langsung terhubung ke ujian tersebut.</p>
                    </div>
                </div>

                <ol class="space-y-3 text-[13px] text-slate-600 leading-relaxed">
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">1</span>
                        <span>Pastikan Anda berada di halaman <strong class="text-pesantren-charcoal">Kelola Ujian &amp; Soal</strong> untuk ujian yang benar.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">2</span>
                        <span>Tambahkan soal satu per satu melalui formulir manual, atau gunakan tombol <strong class="text-pesantren-charcoal">Import Soal (Word / PDF / Teks)</strong> untuk banyak soal sekaligus.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">3</span>
                        <span>Periksa jumlah pada <strong class="text-pesantren-charcoal">Daftar Soal Ujian (Total: ...)</strong>. Pastikan minimal ada satu soal sebelum ujian diaktifkan.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 h-5 rounded-full bg-pesantren-sage text-pesantren-primary text-[10px] font-black flex items-center justify-center shrink-0">4</span>
                        <span>Atur status <strong class="text-pesantren-charcoal">Aktifkan Ujian Ini</strong> pada pengaturan ujian (atau tombol aktif/nonaktif di daftar ujian) agar siswa pada target kelas dapat melihat dan mengerjakan ujian dengan token yang benar.</span>
                    </li>
                </ol>
            </section>

            <!-- 9. Impor Massal -->
            <section id="impor-massal" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">09</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Impor Banyak Soal Sekaligus</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Gunakan fitur impor jika soal sudah ditulis di dokumen Word/PDF atau teks biasa.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <h3 class="text-xs font-extrabold text-pesantren-primary uppercase tracking-wider">Format Pilihan Ganda</h3>
                        <div class="rounded-xl bg-white border border-slate-200 p-3 text-[12px] text-slate-600 leading-relaxed font-mono">
                            <div>1. Teks pertanyaan pilihan ganda...</div>
                            <div>A. Pilihan jawaban A</div>
                            <div>B. Pilihan jawaban B</div>
                            <div>C. Pilihan jawaban C</div>
                            <div>D. Pilihan jawaban D</div>
                            <div>E. Pilihan jawaban E (untuk soal 5 opsi)</div>
                            <div class="font-bold text-emerald-700">Jawaban: B</div>
                        </div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                        <h3 class="text-xs font-extrabold text-pesantren-primary uppercase tracking-wider">Format Essay</h3>
                        <div class="rounded-xl bg-white border border-slate-200 p-3 text-[12px] text-slate-600 leading-relaxed font-mono">
                            <div>2. [ESSAY] Teks pertanyaan uraian...</div>
                            <div class="text-emerald-700">Kunci: Jawaban ideal singkat</div>
                            <div class="text-emerald-700">Kata Kunci: kata1, kata2, kata3</div>
                        </div>
                    </div>
                </div>

                <p class="text-[13px] text-slate-600 leading-relaxed">
                    Fitur impor mendukung dokumen Word/PDF/TXT maupun copy-paste teks, dengan maksimal ukuran file 10MB. Template Word juga tersedia melalui tombol unduh template di dalam jendela impor.
                </p>
            </section>

            <!-- 10. Contoh Soal -->
            <section id="contoh-soal" class="mic-guide-anchor bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-7 space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="w-10 h-10 rounded-2xl bg-pesantren-primary text-pesantren-gold font-black text-xs flex items-center justify-center shrink-0">10</span>
                    <div>
                        <h2 class="font-serif text-xl font-extrabold text-pesantren-primary">Contoh Soal</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Gambaran sederhana cara mengisi formulir soal dengan benar.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
                    <!-- Contoh PG -->
                    <div class="rounded-2xl border border-pesantren-primary/15 overflow-hidden bg-white shadow-xs">
                        <div class="bg-pesantren-primary px-4 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-pesantren-gold">Contoh Pilihan Ganda</span>
                            <span class="text-[10px] font-bold text-pesantren-sage">5 Opsi (A&ndash;E)</span>
                        </div>
                        <div class="p-4 space-y-3 text-[12px] text-slate-600 leading-relaxed">
                            <p class="font-semibold text-pesantren-charcoal">
                                Apa nama kitab suci umat Islam yang diturunkan kepada Nabi Muhammad SAW?
                            </p>
                            <ul class="space-y-1.5 pl-1">
                                <li><span class="font-bold text-pesantren-charcoal">A.</span> Injil</li>
                                <li><span class="font-bold text-pesantren-charcoal">B.</span> Taurat</li>
                                <li class="text-emerald-700 font-bold"><span>C.</span> Al-Qur'an <span class="ml-1 text-[10px] font-extrabold uppercase tracking-wider bg-emerald-50 border border-emerald-200 rounded-full px-2 py-0.5">Kunci</span></li>
                                <li><span class="font-bold text-pesantren-charcoal">D.</span> Zabur</li>
                                <li><span class="font-bold text-pesantren-charcoal">E.</span> Suhuf</li>
                            </ul>
                            <div class="rounded-xl bg-pesantren-ivory/80 border border-pesantren-sage p-3 text-[11px] text-slate-600">
                                <strong class="text-pesantren-primary">Cara mengisi:</strong> pilih tipe <em>Pilihan Ganda</em>, tulis pertanyaan, pilih <strong>Jumlah Pilihan Jawaban 5 Pilihan (A&ndash;E)</strong>, isi Pilihan A&ndash;E, lalu pilih <strong>C</strong> pada Kunci Jawaban Benar. Untuk soal 4 pilihan, pilih <strong>4 Pilihan (A&ndash;D)</strong>.
                            </div>
                        </div>
                    </div>

                    <!-- Contoh Essay -->
                    <div class="rounded-2xl border border-pesantren-primary/15 overflow-hidden bg-white shadow-xs">
                        <div class="bg-pesantren-primary px-4 py-2.5 flex items-center justify-between gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-pesantren-gold">Contoh Essay Makna</span>
                            <span class="text-[10px] font-bold text-pesantren-sage">Uraian</span>
                        </div>
                        <div class="p-4 space-y-3 text-[12px] text-slate-600 leading-relaxed">
                            <p class="font-semibold text-pesantren-charcoal">
                                Jelaskan mengapa menjaga kebersihan lingkungan merupakan bagian dari tanggung jawab seorang muslim!
                            </p>
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2">
                                <p><strong class="text-pesantren-primary">Kunci Jawaban Utuh:</strong> Menjaga kebersihan lingkungan adalah bagian dari iman karena kebersihan mencerminkan tanggung jawab manusia sebagai khalifah di bumi.</p>
                                <p><strong class="text-pesantren-primary">Kriteria / Kata Kunci:</strong> kebersihan, iman, tanggung jawab</p>
                            </div>
                            <div class="rounded-xl bg-pesantren-ivory/80 border border-pesantren-sage p-3 text-[11px] text-slate-600">
                                <strong class="text-pesantren-primary">Cara mengisi:</strong> pilih tipe <em>Soal Essay (Penilaian Otomatis Berbasis Makna)</em>, tulis pertanyaan, lalu lengkapi kedua kolom kunci di atas.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-pesantren-sage/35 border border-pesantren-sage p-4 text-[12px] text-pesantren-charcoal/80 leading-relaxed">
                    <i class="fa-solid fa-circle-check text-pesantren-primary mr-1.5"></i>
                    <strong>Tips singkat:</strong> tulis pertanyaan yang fokus, hindari pilihan jawaban yang saling membingungkan, dan pastikan kunci jawaban sudah sesuai sebelum ujian diaktifkan.
                </div>
            </section>

            <!-- Navigasi Bawah -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-white/95 rounded-3xl border border-slate-200/80 shadow-sm p-4 sm:p-5">
                <p class="text-[12px] text-slate-500 leading-relaxed">
                    Butuh mulai membuat ujian sekarang? Semua langkah di panduan ini mengikuti alur yang sama dengan halaman Ujian.
                </p>
                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="{{ route('exams.index') }}" class="px-4 py-2.5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-list"></i>
                        <span>Daftar Ujian</span>
                    </a>
                    <a href="{{ route('exams.create') }}" class="px-4 py-2.5 rounded-2xl bg-pesantren-primary hover:bg-emerald-900 text-white font-extrabold text-xs transition shadow-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-plus text-pesantren-gold"></i>
                        <span>Buat Ujian Baru</span>
                    </a>
                </div>
            </div>

        </main>
    </div>
</div>
@endsection
