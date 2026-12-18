<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionImportController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentExamController;
use App\Http\Controllers\TeacherDashboardController;
use App\Http\Controllers\TeacherExamController;
use App\Http\Controllers\TeacherStudentController;
use App\Http\Controllers\AdminUserImportController;
use App\Http\Controllers\AdminAnnouncementController;
use App\Http\Controllers\AdminInstitutionSettingController;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Exam;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Web Routes - MIC Ujian Online
|--------------------------------------------------------------------------
*/

// 1. Route Utama ('/')
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index');
        }
        if ($user->role === 'siswa') {
            if ($user->jenjang === 'MTs') {
                return redirect()->route('dashboard.mts');
            }
            if ($user->jenjang === 'MA') {
                return redirect()->route('dashboard.ma');
            }
            return redirect()->route('dashboard.siswa');
        }
        return redirect()->route('dashboard.guru');
    }

    return redirect()->route('login');
});

// 2. Route Guest / Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    Route::get('/register', [\App\Http\Controllers\RegisterController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\RegisterController::class, 'register'])->name('register.process');

    // Lupa / Reset Password Mandiri (Siswa & Guru dengan verifikasi tanggal lahir)
    Route::get('/forgot-password', [ForgotPasswordController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});

// 3. Route Terotentikasi Umum (Auth + PreventBackHistory)
Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    // Dispatcher /dashboard umum
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'show'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Daftar Ujian (Khusus Guru & Siswa — Admin tidak memiliki akses ke modul ujian)
    Route::middleware(RoleMiddleware::class . ':guru,siswa')->group(function () {
        Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
        Route::get('/exams/ma', [ExamController::class, 'ma'])->name('exams.ma');
        Route::get('/exams/mts', [ExamController::class, 'mts'])->name('exams.mts');
    });

    // Dashboard & Fitur Khusus Guru
    Route::middleware(RoleMiddleware::class . ':guru')->group(function () {
        Route::get('/dashboard/guru', [TeacherDashboardController::class, 'index'])->name('dashboard.guru');

        Route::get('/exams/panduan-membuat-soal', fn () => view('exams.teacher.guide'))->name('exams.guide');
        Route::get('/exams/create', [ExamController::class, 'create'])->name('exams.create');
        Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
        Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
        Route::put('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
        Route::delete('/exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy');
        Route::patch('/exams/{exam}/toggle-status', [ExamController::class, 'toggleStatus'])->name('exams.toggle');

        Route::post('/exams/{exam}/questions', [QuestionController::class, 'store'])->name('questions.store');
        Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

        // Impor Massal Soal Ujian (Dokumen Word/PDF/TXT dan Copy-Paste Teks)
        Route::post('/exams/{exam}/questions/import', [QuestionImportController::class, 'import'])->name('questions.import');
        Route::get('/exams/questions/template/document', [QuestionImportController::class, 'downloadDocTemplate'])->name('questions.template.document');

        Route::get('/exams/{exam}/results', [ExamController::class, 'results'])->name('exams.results');
        Route::get('/exams/{exam}/export/excel', [TeacherExamController::class, 'exportExcel'])->name('exams.export.excel');
        Route::get('/exams/{exam}/export/pdf', [TeacherExamController::class, 'exportPdf'])->name('exams.export.pdf');
        Route::get('/exams/{exam}/monitoring', [TeacherExamController::class, 'monitoring'])->name('exams.monitoring');
        Route::get('/monitoring', function () {
            $teacherId = Auth::id();
            $exam = Exam::where('teacher_id', $teacherId)->where('is_active', true)->latest()->first()
                 ?? Exam::where('teacher_id', $teacherId)->latest()->first();
            if ($exam) {
                return redirect()->route('exams.monitoring', $exam->id);
            }
            return redirect()->route('exams.index')->with('info', 'Belum ada ujian milik Anda. Silakan buat ujian terlebih dahulu.');
        })->name('monitoring.index');

        // Detail Hasil Ujian, Koreksi Essay, & Penetapan Status Evaluasi oleh Guru
        Route::get('/teacher/attempts/{attempt}/result', [TeacherExamController::class, 'showResult'])
            ->name('teacher.exams.result');
        Route::post('/teacher/attempts/{attempt}/update-essay', [TeacherExamController::class, 'updateEssayScore'])
            ->name('teacher.exams.update_essay');
        Route::post('/teacher/attempts/{attempt}/update-status', [TeacherExamController::class, 'updateAttemptStatus'])
            ->name('teacher.exams.update_status');

        // Daftar Siswa Berdasarkan Kelas Ajar Guru
        Route::get('/teacher/students', [TeacherStudentController::class, 'index'])
            ->name('teacher.students.index');
        Route::get('/kelas-ajar', [TeacherStudentController::class, 'index'])
            ->name('teacher.students');

        // Persetujuan Permintaan Melanjutkan Ujian Siswa yang Terkunci
        Route::post('/teacher/resume-requests/{resumeRequest}/approve', [TeacherExamController::class, 'approveResumeRequest'])
            ->name('teacher.resume_requests.approve');
    });

    // Dashboard & Fitur Khusus Siswa
    Route::middleware(RoleMiddleware::class . ':siswa')->group(function () {
        Route::get('/dashboard/siswa', [StudentDashboardController::class, 'index'])->name('dashboard.siswa');
        Route::get('/dashboard/ma', [StudentDashboardController::class, 'ma'])->name('dashboard.ma');
        Route::get('/dashboard/mts', [StudentDashboardController::class, 'mts'])->name('dashboard.mts');

        Route::get('/riwayat-ujian', [StudentDashboardController::class, 'history'])->name('student.exams.history');
        Route::get('/teman-sekelas', [StudentDashboardController::class, 'classmates'])->name('student.classmates');
        Route::get('/kartu-peserta', [StudentDashboardController::class, 'card'])->name('student.card');
        Route::get('/kartu-peserta/pdf', [StudentDashboardController::class, 'cardPdf'])->name('student.card.pdf');
        Route::get('/student/exams', [StudentExamController::class, 'index'])->name('student.exams.index');
        Route::get('/exams/{exam}/take', [StudentExamController::class, 'take'])->name('student.exams.take')->middleware('exam.ownership');
        Route::post('/exams/{exam}/save-answer', [StudentExamController::class, 'saveAnswer'])->name('student.exams.save_answer')->middleware('exam.ownership');
        Route::post('/exams/{exam}/submit', [StudentExamController::class, 'submit'])->name('student.exams.submit')->middleware('exam.ownership');
        Route::post('/exams/{exam}/violation', [StudentExamController::class, 'logViolation'])->name('student.exams.violation')->middleware('exam.ownership');
        Route::get('/attempts/{attempt}/result', [StudentExamController::class, 'result'])->name('student.exams.result')->middleware('exam.ownership');

        // Pengajuan & Pengecekan Status Melanjutkan Ujian (Siswa Terkunci)
        Route::post('/exams/{exam}/resume-request', [StudentExamController::class, 'requestResume'])->name('student.exams.resume_request');
        Route::get('/exams/{exam}/resume-status', [StudentExamController::class, 'resumeStatus'])->name('student.exams.resume_status');
    });

    // Route Khusus Admin (Hanya Manajemen & Ekspor Akun Guru/Siswa)
    Route::middleware(RoleMiddleware::class . ':admin')->group(function () {
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::get('/admin/users/guru', [AdminUserController::class, 'gurus'])->name('admin.users.gurus');
        Route::get('/admin/users/siswa', [AdminUserController::class, 'siswas'])->name('admin.users.siswas');
        Route::get('/admin/users/export/excel/{role?}', [AdminUserController::class, 'exportExcel'])
            ->whereIn('role', ['guru', 'siswa'])
            ->name('admin.users.export.excel');
        Route::get('/admin/users/export/pdf/{role?}', [AdminUserController::class, 'exportPdf'])
            ->whereIn('role', ['guru', 'siswa'])
            ->name('admin.users.export.pdf');
        Route::get('/admin/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
        Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/{user}/edit', [AdminUserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [AdminUserController::class, 'update'])->name('admin.users.update');
        Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
        Route::get('/admin/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('admin.users.reset-password-form');
        Route::post('/admin/users/{user}/reset-password', [AdminUserController::class, 'doResetPassword'])->name('admin.users.reset-password');
    });

    // 5. Route Fitur Pengaturan Instansi & Tambahan Admin
    Route::middleware(RoleMiddleware::class . ':admin')->group(function () {
        Route::get('/admin/settings', [AdminInstitutionSettingController::class, 'index'])->name('admin.settings');
        Route::put('/admin/settings', [AdminInstitutionSettingController::class, 'update'])->name('admin.settings.update');

        Route::get('/admin/users/import', [AdminUserImportController::class, 'show'])->name('admin.users.import');
        Route::post('/admin/users/import', [AdminUserImportController::class, 'import'])->name('admin.users.import.execute');
        Route::get('/admin/users/import/template/download', [AdminUserImportController::class, 'downloadTemplate'])->name('admin.users.import.template');

        Route::prefix('/admin/users/create/import')->name('admin.users.import.students.')->group(function () {
            Route::post('/preview', [AdminUserImportController::class, 'previewStudents'])->name('preview');
            Route::post('/confirm', [AdminUserImportController::class, 'confirmStudents'])->name('confirm');
            Route::post('/cancel', [AdminUserImportController::class, 'cancelPreview'])->name('cancel');
            Route::get('/template/{format}', [AdminUserImportController::class, 'downloadStudentTemplate'])
                ->whereIn('format', ['xlsx', 'docx', 'pdf'])
                ->name('template');
        });

        Route::get('/admin/users/cards', [AdminUserController::class, 'cardsPreview'])->name('admin.users.cards.preview');
        Route::get('/admin/users/cards/pdf', [AdminUserController::class, 'cardsPdf'])->name('admin.users.cards.pdf');

        Route::get('/admin/users/promote', [AdminUserController::class, 'promoteForm'])->name('admin.users.promote');
        Route::post('/admin/users/promote', [AdminUserController::class, 'doPromote'])->name('admin.users.promote.execute');

        Route::get('/admin/announcements', [AdminAnnouncementController::class, 'index'])->name('admin.announcements');
        Route::post('/admin/announcements', [AdminAnnouncementController::class, 'store'])->name('admin.announcements.store');
        Route::put('/admin/announcements/{id}', [AdminAnnouncementController::class, 'update'])->name('admin.announcements.update');
        Route::delete('/admin/announcements/{id}', [AdminAnnouncementController::class, 'destroy'])->name('admin.announcements.destroy');
    });
});

// Fallback penyajian file publik (/storage/question-images/..., /storage/avatars/..., /storage/profile-photos/...)
Route::get('/storage/{folder}/{filename}', function (string $folder, string $filename) {
    $allowedFolders = ['question-images', 'avatars', 'profile-photos'];
    $safeFolder = basename($folder);
    $safeName = basename($filename);
    $path = $safeFolder . '/' . $safeName;

    if (!in_array($safeFolder, $allowedFolders, true) || $safeName === '' || !Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return Storage::disk('public')->response($path);
})->where([
    'folder'   => 'question-images|avatars|profile-photos',
    'filename' => '[A-Za-z0-9._-]+',
])->name('storage.public-asset');
