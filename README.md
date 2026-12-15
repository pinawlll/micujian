# MIC Samarinda - Sistem Ujian Berbasis Komputer

Starter project Laravel/PHP untuk modul ujian. Tema UI hijau dan struktur dibuat agar mudah diintegrasikan dengan modul PMB, pembayaran, arsip, dan data siswa.

## Stack
- Laravel
- PHP
- Blade
- MySQL
- Bootstrap 5 via CDN (untuk starter UI)

## Fitur starter
- Login NIS untuk siswa dan username untuk guru/admin
- Dashboard berdasarkan role
- CRUD ujian dasar untuk guru
- CRUD soal pilihan ganda/esai
- Halaman daftar ujian siswa
- Halaman pengerjaan ujian
- Submit jawaban
- Penilaian otomatis pilihan ganda
- Rekap nilai sederhana

## Instalasi
1. Buat project Laravel baru, lalu salin folder `app`, `database`, `resources`, `routes`, dan `public` dari starter ini.
2. Atur `.env` MySQL.
3. Jalankan `php artisan migrate --seed`.
4. Jalankan `php artisan serve`.

Akun demo setelah seeding:
- Guru: username `guru01`, password `password`
- Admin: username `admin01`, password `password`
- Siswa: NIS `20260001`, password `password`

> Password demo hanya untuk development. Ganti sebelum digunakan sungguhan.
