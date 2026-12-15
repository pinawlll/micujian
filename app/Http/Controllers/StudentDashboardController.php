<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class StudentDashboardController extends Controller
{
    /**
     * Dispatcher atau Dashboard Siswa Utama.
     */
    public function index()
    {
        $user = Auth::user();
        if ($user && $user->jenjang === 'MTs') {
            return $this->mts();
        }
        if ($user && $user->jenjang === 'MA') {
            return $this->ma();
        }
        return $this->renderDashboard(null);
    }

    /**
     * Dashboard Siswa Unit Madrasah Aliyah (MA).
     */
    public function ma()
    {
        $user = Auth::user();
        if ($user && $user->jenjang === 'MTs') {
            return redirect()->route('dashboard.mts')
                ->with('info', 'Anda dialihkan ke dashboard Unit MTs sesuai jenjang akun Anda.');
        }
        return $this->renderDashboard('MA');
    }

    /**
     * Dashboard Siswa Unit Madrasah Tsanawiyah (MTs).
     */
    public function mts()
    {
        $user = Auth::user();
        if ($user && $user->jenjang === 'MA') {
            return redirect()->route('dashboard.ma')
                ->with('info', 'Anda dialihkan ke dashboard Unit MA sesuai jenjang akun Anda.');
        }
        return $this->renderDashboard('MTs');
    }

    /**
     * Halaman Daftar Teman Sekelas untuk Siswa yang sedang login.
     */
    public function classmates(Request $request)
    {
        $user = Auth::user();

        // Ambil data siswa dengan role 'siswa', jenjang yang sama, dan kelas yang sama
        $classmatesQuery = User::where('role', 'siswa');

        if ($user->jenjang) {
            $classmatesQuery->where('jenjang', $user->jenjang);
        }

        if ($user->kelas) {
            $classmatesQuery->where('kelas', $user->kelas);
        } else {
            $classmatesQuery->whereNull('kelas');
        }

        // Fitur pencarian nama siswa atau NIS
        $search = trim((string) $request->input('search', ''));
        if (!empty($search)) {
            $classmatesQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        $classmates = $classmatesQuery->orderBy('name')->get();

        $totalStudents = $classmates->count();
        $maleCount = $classmates->where('jenis_kelamin', 'Laki-laki')->count();
        $femaleCount = $classmates->where('jenis_kelamin', 'Perempuan')->count();

        // Tentukan route kembali ke dashboard sesuai jenjang siswa
        $dashboardRoute = 'dashboard.siswa';
        if ($user->jenjang === 'MTs') {
            $dashboardRoute = 'dashboard.mts';
        } elseif ($user->jenjang === 'MA') {
            $dashboardRoute = 'dashboard.ma';
        }

        return view('dashboard.classmates', compact(
            'user',
            'classmates',
            'totalStudents',
            'maleCount',
            'femaleCount',
            'search',
            'dashboardRoute'
        ));
    }

    /**
     * Halaman Khusus Riwayat Ujian Siswa (/riwayat-ujian).
     */
    public function history(Request $request)
    {
        $user = Auth::user();
        $now = now();
        $kolomSelesai = Schema::hasColumn('exams', 'waktu_selesai') ? 'waktu_selesai' : 'ends_at';

        // Helper filter query untuk jenjang dan target kelas siswa
        $applyStudentAccessFilter = function ($query) use ($user) {
            if ($user->jenjang) {
                $query->where(function ($q) use ($user) {
                    $q->where('jenjang', $user->jenjang)
                      ->orWhereNull('jenjang');
                });
            }
            if ($user->kelas) {
                $query->where(function ($q) use ($user) {
                    $q->whereNull('target_classes')
                      ->orWhereJsonContains('target_classes', $user->kelas);
                });
            } else {
                $query->whereNull('target_classes');
            }
        };

        // Query Ujian Riwayat:
        // 1. Siswa telah mengerjakan (memiliki attempt status submitted/completed)
        // ATAU
        // 2. Waktu pelaksanaan ujian sudah berakhir (ends_at < now())
        $historyExamsQuery = Exam::where(function ($q) use ($user, $kolomSelesai, $now) {
            $q->whereHas('attempts', function ($sub) use ($user) {
                $sub->where('student_id', $user->id)
                    ->where(function ($att) {
                        $att->whereIn('status', ['submitted', 'completed'])
                            ->orWhereNotNull('submitted_at')
                            ->orWhereNotNull('completed_at');
                    });
            })->orWhere(function ($sub) use ($kolomSelesai, $now) {
                $sub->whereNotNull($kolomSelesai)
                    ->where($kolomSelesai, '<', $now);
            });
        });

        $applyStudentAccessFilter($historyExamsQuery);

        $search = trim((string) $request->input('search', ''));
        if (!empty($search)) {
            $historyExamsQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $historyExams = $historyExamsQuery
            ->with(['attempts' => function ($query) use ($user) {
                $query->where('student_id', $user->id);
            }])
            ->withCount('questions')
            ->latest()
            ->get();

        $userAttempts = ExamAttempt::with('exam')
            ->where('student_id', $user->id)
            ->get()
            ->keyBy('exam_id');

        $completedCount = $historyExams->filter(function ($exam) use ($userAttempts) {
            $att = $userAttempts[$exam->id] ?? null;
            return $att && (in_array($att->status, ['submitted', 'completed']) || !empty($att->submitted_at) || !empty($att->completed_at));
        })->count();

        $visibleCompletedAttempts = $userAttempts->filter(function ($att) {
            return (in_array($att->status, ['submitted', 'completed']) || !empty($att->submitted_at) || !empty($att->completed_at))
                && ($att->exam && ($att->exam->show_result ?? true));
        });
        $nilaiRataRata = $visibleCompletedAttempts->count() > 0 ? (float) $visibleCompletedAttempts->avg('score') : 0.0;

        $dashboardRoute = 'dashboard.siswa';
        if ($user->jenjang === 'MTs') {
            $dashboardRoute = 'dashboard.mts';
        } elseif ($user->jenjang === 'MA') {
            $dashboardRoute = 'dashboard.ma';
        }

        return view('dashboard.history', compact(
            'user',
            'historyExams',
            'userAttempts',
            'completedCount',
            'nilaiRataRata',
            'search',
            'dashboardRoute'
        ));
    }

    /**
     * Helper render dashboard siswa berdasarkan jenjang dan target kelas.
     */
    protected function renderDashboard(?string $jenjang)
    {
        $user = Auth::user();
        $now  = now();

        $kolomMulai   = Schema::hasColumn('exams', 'waktu_mulai') ? 'waktu_mulai' : 'starts_at';
        $kolomSelesai = Schema::hasColumn('exams', 'waktu_selesai') ? 'waktu_selesai' : 'ends_at';

        // 1. Seluruh pengerjaan siswa yang terdata di database (dikeykan berdasarkan exam_id)
        $userAttempts = ExamAttempt::with('exam')
            ->where('student_id', $user->id)
            ->get()
            ->keyBy('exam_id');

        // Helper filter query untuk jenjang dan target kelas siswa
        $applyStudentAccessFilter = function ($query) use ($jenjang, $user) {
            // Filter Jenjang (MA / MTs)
            if ($jenjang) {
                $query->where(function ($q) use ($jenjang) {
                    $q->where('jenjang', $jenjang)
                      ->orWhereNull('jenjang');
                });
            }

            // Filter Target Kelas Ujian:
            // Siswa hanya melihat ujian jika kelasnya ada di target_classes, atau jika target_classes kosong (terbuka umum)
            if ($user->kelas) {
                $query->where(function ($q) use ($user) {
                    $q->whereNull('target_classes')
                      ->orWhereJsonContains('target_classes', $user->kelas);
                });
            } else {
                $query->whereNull('target_classes');
            }
        };

        // 2. Query Ujian yang SUDAH SELESAI dikerjakan oleh siswa ini
        $completedExamsQuery = Exam::whereHas('attempts', function ($query) use ($user) {
            $query->where('student_id', $user->id)
                  ->where(function ($sub) {
                      $sub->whereIn('status', ['submitted', 'completed'])
                          ->orWhereNotNull('submitted_at')
                          ->orWhereNotNull('completed_at');
                  });
        });
        $applyStudentAccessFilter($completedExamsQuery);

        $completedExams = $completedExamsQuery
            ->withCount('questions')
            ->with(['attempts' => function ($query) use ($user) {
                $query->where('student_id', $user->id);
            }])
            ->latest()
            ->get();

        // 3. Query Ujian yang AKTIF & SIAP DIKERJAKAN
        // Kriteria:
        // a. is_active = true
        // b. Waktu mulai sudah tiba (starts_at IS NULL ATAU starts_at <= now())
        // c. Waktu selesai belum habis (ends_at IS NULL ATAU ends_at >= now())
        // d. Ditujukan untuk jenjang & kelas siswa
        // e. BELUM dikerjakan/diserahkan oleh siswa ini (tidak berstatus submitted/completed)
        $ujianTersediaQuery = Exam::where('is_active', true)
            ->where(function ($query) use ($kolomMulai, $now) {
                $query->whereNull($kolomMulai)
                      ->orWhere($kolomMulai, '<=', $now);
            })
            ->where(function ($query) use ($kolomSelesai, $now) {
                $query->whereNull($kolomSelesai)
                      ->orWhere($kolomSelesai, '>=', $now);
            })
            ->whereDoesntHave('attempts', function ($query) use ($user) {
                $query->where('student_id', $user->id)
                      ->where(function ($sub) {
                          $sub->whereIn('status', ['submitted', 'completed'])
                              ->orWhereNotNull('submitted_at')
                              ->orWhereNotNull('completed_at');
                      });
            });
        $applyStudentAccessFilter($ujianTersediaQuery);

        $ujianTersedia = $ujianTersediaQuery
            ->withCount('questions')
            ->latest()
            ->get();

        // 4. Gabungan seluruh ujian yang relevan untuk tab "Semua"
        $allExams = $ujianTersedia->concat($completedExams)->unique('id');

        // 5. Statistik ringkasan
        $completedAttempts = $userAttempts->filter(function ($att) {
            return in_array($att->status, ['submitted', 'completed']) || !empty($att->submitted_at) || !empty($att->completed_at);
        });

        $ujianSelesai = $completedExams->count();
        $visibleCompletedAttempts = $completedAttempts->filter(function ($att) {
            return ($att->exam && ($att->exam->show_result ?? true));
        });
        $nilaiRataRata = $visibleCompletedAttempts->count() > 0 ? (float) $visibleCompletedAttempts->avg('score') : 0.0;

        $pageTitle = 'Dashboard Siswa';
        $unitLabel = 'Unit Pesantren MIC';
        if ($jenjang === 'MA') {
            $pageTitle = 'Dashboard Siswa - Unit Madrasah Aliyah (MA)';
            $unitLabel = 'Unit Madrasah Aliyah (MA)';
        } elseif ($jenjang === 'MTs') {
            $pageTitle = 'Dashboard Siswa - Unit Madrasah Tsanawiyah (MTs)';
            $unitLabel = 'Unit Madrasah Tsanawiyah (MTs)';
        }

        return view('dashboard.siswa', compact(
            'user',
            'ujianTersedia',
            'completedExams',
            'allExams',
            'ujianSelesai',
            'userAttempts',
            'nilaiRataRata',
            'jenjang',
            'pageTitle',
            'unitLabel'
        ));
    }
}
