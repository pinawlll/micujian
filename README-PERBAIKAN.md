# MIC Ujian — catatan perbaikan

Proyek ini merupakan versi perbaikan dari ZIP yang dikirim untuk menyambungkan beberapa bagian yang sebelumnya belum terhubung.

## Perbaikan utama
- Menambahkan route untuk daftar ujian, membuat/mengedit/menghapus ujian, mengelola soal, pengerjaan ujian, pengumpulan jawaban, dan melihat hasil.
- Menambahkan middleware `role` untuk membatasi halaman berdasarkan role.
- Memperbaiki penyimpanan tanggal mulai/selesai ujian melalui model `Exam`.
- Memperbaiki penyimpanan status pengerjaan (`in_progress` / `submitted`).
- Dashboard siswa menampilkan ujian yang tersedia dan riwayat pengerjaan.
- Dashboard guru menyediakan tautan ke pengelolaan ujian dan hasil.
- Halaman pengerjaan memiliki timer sisi browser dan pengumpulan jawaban.
- Nilai pilihan ganda dihitung otomatis. Esai menggunakan pencocokan kata kunci sederhana sebagai penilaian awal; guru tetap perlu meninjau hasilnya.

## Yang belum dianggap selesai
- Unggah/impor soal dari file belum dibuat.
- Jawaban belum disimpan otomatis setiap kali siswa memilih/mengetik; penyimpanan dilakukan saat siswa mengumpulkan ujian.
- Timer sisi browser bukan pengamanan penuh terhadap manipulasi browser; perlu pengujian dan penguatan sisi server sebelum digunakan untuk ujian resmi.
- Penilaian esai berbasis kata kunci sederhana tidak memahami makna jawaban dan perlu ditinjau guru.
- Proyek perlu diuji lagi pada laptop pengembangan dengan versi PHP, ekstensi, dan database yang sesuai.

## Cara menjalankan di komputer pengembangan
1. Salin `.env.example` menjadi `.env`.
2. Sesuaikan konfigurasi database MySQL di `.env` (misalnya database `mic_ujian`).
3. Jalankan `php artisan key:generate`.
4. Jalankan `php artisan migrate:fresh --seed` **hanya jika data lama boleh dihapus**. Perintah ini menghapus tabel/data yang sudah ada.
5. Jalankan `php artisan serve`, lalu buka alamat lokal yang ditampilkan.
6. Akun demo dari seeder:
   - Admin: username `admin01`, password `password`
   - Guru: username `guru01`, password `password`
   - Siswa: NIS `20260001`, password `password`

Ganti password demo sebelum sistem digunakan secara nyata.
