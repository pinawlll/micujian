<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResumeRequest;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class TeacherDashboardController extends Controller
{
    /**
     * Tampilan Dashboard Utama Guru.
     */
    public function index()
    {
        $user = Auth::user();
        $userId = $user->id;
        $now  = now();

        $kolomMulai = Schema::hasColumn('exams', 'waktu_mulai') ? 'waktu_mulai' : 'starts_at';
        $kolomSelesai = Schema::hasColumn('exams', 'waktu_selesai') ? 'waktu_selesai' : 'ends_at';

        // 1. Total Seluruh Ujian Milik Guru yang Sedang Login
        $jumlahUjian = Exam::where('teacher_id', $userId)->count();

        // 2. Card Statistik "Ujian Aktif":
        // Menghitung ujian milik guru ini yang is_active = true DAN sedang dalam rentang waktu pengerjaan saat ini
        $ujianAktif = Exam::where('teacher_id', $userId)
            ->where('is_active', true)
            ->where(function ($q) use ($now, $kolomMulai) {
                $q->whereNull($kolomMulai)->orWhere($kolomMulai, '<=', $now);
            })
            ->where(function ($q) use ($now, $kolomSelesai) {
                $q->whereNull($kolomSelesai)->orWhere($kolomSelesai, '>=', $now);
            })
            ->count();

        // 3. Total Soal dari Seluruh Ujian Milik Guru yang Sedang Login
        $jumlahSoal = Question::whereIn('exam_id', Exam::where('teacher_id', $userId)->select('id'))->count();

        // 4. Otomatisasi Filter "Daftar Ujian Terbaru" Milik Guru yang Sedang Login:
        // HANYA menampilkan:
        // a. Ujian milik guru yang sedang AKTIF atau MENDATANG (ends_at IS NULL atau ends_at >= now).
        // b. Ujian milik guru yang BARU SELESAI dalam kurun waktu 1 hari (kurang dari 24 jam sejak waktu_selesai).
        // Ujian yang telah selesai LEBIH DARI 1 HARI (now() > waktu_selesai + 1 hari) otomatis disembunyikan.
        // Data lama tetap aman di database dan dapat diakses lengkap melalui halaman "Lihat Semua Ujian" (/exams).
        $oneDayAgo = $now->copy()->subHours(24);

        $ujianTerbaru = Exam::where('teacher_id', $userId)
            ->withCount(['questions', 'attempts'])
            ->where(function ($q) use ($kolomSelesai, $oneDayAgo) {
                $q->whereNull($kolomSelesai)
                  ->orWhere($kolomSelesai, '>=', $oneDayAgo);
            })
            ->latest()
            ->get();

        // 5. Tentukan Ujian Target untuk Monitoring Real-Time Guru:
        // Prioritaskan ujian milik guru ini yang sedang berlangsung (aktif saat ini), kemudian ujian aktif mendatang/terbaru
        $targetExam = $ujianTerbaru->first(function ($exam) use ($now, $kolomMulai, $kolomSelesai) {
            if (!$exam->is_active) return false;
            $start = $exam->{$kolomMulai};
            $end = $exam->{$kolomSelesai};
            $isStarted = $start === null || $now->gte($start);
            $isNotEnded = $end === null || $now->lte($end);
            return $isStarted && $isNotEnded;
        }) ?? $ujianTerbaru->firstWhere('is_active', true)
           ?? $ujianTerbaru->first()
           ?? Exam::where('teacher_id', $userId)->where('is_active', true)->latest()->first()
           ?? Exam::where('teacher_id', $userId)->latest()->first();

        // 6. Sinkronisasi Jumlah "Siswa Mengerjakan":
        // Hitung total peserta (ExamAttempt) pada ujian terpantau agar angka di card statistik dashboard
        // sinkron 100% dengan total peserta di halaman monitoring ujian terkait.
        $jumlahPeserta = $targetExam ? ExamAttempt::where('exam_id', $targetExam->id)->count() : 0;
        $monitoringUrl = $targetExam ? route('exams.monitoring', $targetExam->id) : route('monitoring.index');

        // 7. Daftar Permintaan Melanjutkan Ujian Berstatus Pending untuk Ujian Milik Guru Ini
        $pendingResumeRequests = ExamResumeRequest::with(['student', 'exam'])
            ->where('status', ExamResumeRequest::STATUS_PENDING)
            ->whereHas('exam', function ($query) use ($userId) {
                $query->where('teacher_id', $userId);
            })
            ->latest('id')
            ->get();

        return view('dashboard.guru', compact(
            'user',
            'jumlahUjian',
            'ujianAktif',
            'jumlahSoal',
            'jumlahPeserta',
            'ujianTerbaru',
            'targetExam',
            'monitoringUrl',
            'pendingResumeRequests'
        ));
    }

    /**
     * Alias method guru() untuk backward-compatibility.
     */
    public function guru()
    {
        return $this->index();
    }
}

