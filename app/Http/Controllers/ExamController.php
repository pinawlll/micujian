<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ExamController extends Controller
{
    public function index(Request $request, $jenjang = null)
    {
        $user = Auth::user();
        $now  = now();

        // Admin tidak memiliki akses ke halaman pengelolaan maupun daftar ujian
        if ($user && $user->role === 'admin') {
            abort(403, 'Administrator tidak memiliki akses ke modul ujian.');
        }

        // Jika siswa mengakses halaman jenjang yang tidak sesuai akunnya
        if ($user && $user->role === 'siswa') {
            if ($user->jenjang === 'MA' && $jenjang === 'MTs') {
                return redirect()->route('exams.ma')
                    ->with('info', 'Anda dialihkan ke daftar ujian Unit MA sesuai akun Anda.');
            }
            if ($user->jenjang === 'MTs' && $jenjang === 'MA') {
                return redirect()->route('exams.mts')
                    ->with('info', 'Anda dialihkan ke daftar ujian Unit MTs sesuai akun Anda.');
            }
            if ($jenjang === null && $user->jenjang) {
                return ($user->jenjang === 'MA') ? redirect()->route('exams.ma') : redirect()->route('exams.mts');
            }

            $query = Exam::where('is_active', true)
                ->where(function ($q) use ($now) {
                    $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })
                ->whereDoesntHave('attempts', function ($q) use ($user) {
                    $q->where('student_id', $user->id)
                      ->where(function ($sub) {
                          $sub->whereIn('status', ['submitted', 'completed'])
                              ->orWhereNotNull('submitted_at');
                      });
                });

            if ($jenjang) {
                $query->where(function ($q) use ($jenjang) {
                    $q->where('jenjang', $jenjang)->orWhereNull('jenjang');
                });
            }

            // Batasi akses ujian siswa hanya ke target kelas yang sesuai
            if ($user->kelas) {
                $query->where(function ($q) use ($user) {
                    $q->whereNull('target_classes')
                      ->orWhereJsonContains('target_classes', $user->kelas);
                });
            } else {
                $query->whereNull('target_classes');
            }

            $exams = $query->withCount('questions')->latest()->paginate(12);
            $activeExams = $exams;
            $finishedExams = collect();
            
            // Tambahkan data attempt untuk kartu dashboard
            $exams->load(['attempts' => function ($q) use ($user) {
                $q->where('student_id', $user->id)
                  ->orderBy('created_at', 'desc')
                  ->limit(1);
            }]);
            
            // Buat map attempt siswa untuk view
            $userAttempts = $exams->flatMap(function ($exam) {
                return $exam->attempts->isNotEmpty() 
                    ? [$exam->id => $exam->attempts->first()] 
                    : [];
            })->keyBy->id;
            
        } else {
            // Untuk Guru: Ambil seluruh ujian milik guru yang sedang login (atau filtered by jenjang)
            $query = Exam::where('teacher_id', $user->id)->withCount(['questions', 'attempts']);

            if ($jenjang) {
                $query->where('jenjang', $jenjang);
            }

            $allExams = $query->latest()->get();

            // Ujian Aktif & Mendatang: belum mulai atau sedang berlangsung (now() <= waktu_selesai)
            $activeExams = $allExams->filter(function ($exam) use ($now) {
                $end = $exam->waktu_selesai ?? $exam->ends_at;
                return $end === null || $now->lte($end);
            });

            // Riwayat Ujian Selesai: sudah melewati batas waktu selesai (now() > waktu_selesai)
            $finishedExams = $allExams->filter(function ($exam) use ($now) {
                $end = $exam->waktu_selesai ?? $exam->ends_at;
                return $end !== null && $now->gt($end);
            });

            $exams = $allExams;
            $userAttempts = collect();
        }

        $pageTitle = 'Daftar Ujian';
        $currentJenjang = $jenjang;
        if ($jenjang === 'MA') {
            $pageTitle = 'Daftar Ujian - Unit Madrasah Aliyah (MA)';
        } elseif ($jenjang === 'MTs') {
            $pageTitle = 'Daftar Ujian - Unit Madrasah Tsanawiyah (MTs)';
        } else {
            $pageTitle = 'Daftar Ujian - Seluruh Unit (MICXAM)';
        }

        return view('exams.index', compact('exams', 'activeExams', 'finishedExams', 'currentJenjang', 'pageTitle', 'userAttempts'));
    }

    public function ma(Request $request)
    {
        return $this->index($request, 'MA');
    }

    public function mts(Request $request)
    {
        return $this->index($request, 'MTs');
    }

    public function create()
    {
        $teacher = Auth::user();
        $taughtClasses = $teacher->taught_classes ?? [];
        return view('exams.teacher.create', compact('taughtClasses'));
    }

    public function store(Request $request)
    {
        $allowedTargetClasses = $request->filled('jenjang')
            ? Exam::getClassesByJenjang($request->input('jenjang'))
            : Exam::getAllClasses();

        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'subject'             => 'required|string|max:255',
            'jenjang'             => 'nullable|in:MA,MTs',
            'target_classes'      => 'nullable|array',
            'target_classes.*'    => ['string', 'max:50', Rule::in($allowedTargetClasses)],
            'description'         => 'nullable|string',
            'duration_minutes'    => 'required|integer|min:1',
            'starts_at'           => 'nullable|date',
            'ends_at'             => 'nullable|date|after_or_equal:starts_at',
            'token'               => 'nullable|string|max:10',
            'show_result'         => 'nullable',
            'randomize_questions' => 'nullable',
            'randomize_options'   => 'nullable',
        ], [
            'jenjang.in'          => 'Pilihan jenjang harus MA atau MTs.',
            'target_classes.*.in' => 'Target kelas tidak valid untuk jenjang yang dipilih (gunakan Kelas 7-9 untuk MTs atau Kelas 10-12 untuk MA).',
        ]);

        // Otomatisasi Waktu Selesai Berdasarkan Waktu Mulai + Durasi Menit
        if (!empty($validated['starts_at'])) {
            $validated['ends_at'] = Carbon::parse($validated['starts_at'])->addMinutes((int) $validated['duration_minutes']);
        } else {
            $validated['starts_at'] = null;
            $validated['ends_at']   = null;
        }

        $validated['teacher_id']          = Auth::id();
        $validated['is_active']           = $request->has('is_active') ? 1 : 0;
        $validated['show_result']         = $request->has('show_result') ? 1 : 0;
        $validated['jenjang']             = $request->input('jenjang');
        $validated['target_classes']      = $request->input('target_classes', []);
        $validated['token']               = !empty($validated['token']) ? strtoupper(trim($validated['token'])) : Exam::generateToken();
        $validated['randomize_questions'] = $request->has('randomize_questions') ? 1 : 0;
        $validated['randomize_options']   = $request->has('randomize_options') ? 1 : 0;

        $exam = Exam::create($validated);

        return redirect()->route('exams.edit', $exam->id)
            ->with('success', 'Ujian berhasil dibuat! Silakan tambahkan soal.');
    }

    public function edit(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $exam->load('questions');
        $teacher = Auth::user();
        $taughtClasses = $teacher->taught_classes ?? [];
        return view('exams.teacher.edit', compact('exam', 'taughtClasses'));
    }

    public function update(Request $request, Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $effectiveJenjang = $request->filled('jenjang')
            ? $request->input('jenjang')
            : $exam->jenjang;
        $allowedTargetClasses = $effectiveJenjang
            ? Exam::getClassesByJenjang($effectiveJenjang)
            : Exam::getAllClasses();

        $validated = $request->validate([
            'title'               => 'required|string|max:255',
            'subject'             => 'required|string|max:255',
            'jenjang'             => 'nullable|in:MA,MTs',
            'target_classes'      => 'nullable|array',
            'target_classes.*'    => ['string', 'max:50', Rule::in($allowedTargetClasses)],
            'description'         => 'nullable|string',
            'duration_minutes'    => 'required|integer|min:1',
            'starts_at'           => 'nullable|date',
            'ends_at'             => 'nullable|date|after_or_equal:starts_at',
            'token'               => 'nullable|string|max:10',
            'show_result'         => 'nullable',
            'randomize_questions' => 'nullable',
            'randomize_options'   => 'nullable',
        ], [
            'jenjang.in'          => 'Pilihan jenjang harus MA atau MTs.',
            'target_classes.*.in' => 'Target kelas tidak valid untuk jenjang yang dipilih (gunakan Kelas 7-9 untuk MTs atau Kelas 10-12 untuk MA).',
        ]);

        // Otomatisasi Waktu Selesai Berdasarkan Waktu Mulai + Durasi Menit
        if (!empty($validated['starts_at'])) {
            $validated['ends_at'] = Carbon::parse($validated['starts_at'])->addMinutes((int) $validated['duration_minutes']);
        } else {
            $validated['starts_at'] = null;
            $validated['ends_at']   = null;
        }

        $hasFullSettingsForm = $request->boolean('has_exam_settings_form');

        $validated['is_active']           = $request->has('is_active') ? 1 : 0;
        $validated['show_result']         = ($hasFullSettingsForm || $request->has('show_result'))
            ? ($request->has('show_result') ? 1 : 0)
            : (int) ($exam->show_result ?? true);
        $validated['jenjang']             = $request->exists('jenjang')
            ? $request->input('jenjang')
            : $exam->jenjang;
        $validated['target_classes']      = ($hasFullSettingsForm || $request->exists('target_classes'))
            ? Exam::normalizeClassList((array) $request->input('target_classes', []))
            : ($exam->target_classes ?? []);
        $validated['token']               = !empty($validated['token']) ? strtoupper(trim($validated['token'])) : ($exam->token ?? Exam::generateToken());
        $validated['randomize_questions'] = ($hasFullSettingsForm || $request->has('randomize_questions'))
            ? ($request->has('randomize_questions') ? 1 : 0)
            : (int) ($exam->randomize_questions ?? false);
        $validated['randomize_options']   = ($hasFullSettingsForm || $request->has('randomize_options'))
            ? ($request->has('randomize_options') ? 1 : 0)
            : (int) ($exam->randomize_options ?? false);

        $exam->update($validated);

        $redirectRoute = 'exams.index';
        if ($exam->jenjang === 'MA') {
            $redirectRoute = 'exams.ma';
        } elseif ($exam->jenjang === 'MTs') {
            $redirectRoute = 'exams.mts';
        }

        return redirect()->route($redirectRoute)
            ->with('success', 'Data ujian berhasil diperbarui.');
    }

    public function destroy(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $exam->load('questions');
        foreach ($exam->questions as $question) {
            $question->deleteImageFile();
        }

        $exam->delete();

        return redirect()->route('exams.index')
            ->with('success', 'Ujian berhasil dihapus.');
    }

    public function toggleStatus(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $exam->update([
            'is_active' => !$exam->is_active,
        ]);

        $statusText = $exam->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status ujian '{$exam->title}' berhasil {$statusText}.");
    }

    public function results(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $exam->load(['questions', 'attempts.student', 'attempts.answers']);
        $attempts = $exam->attempts;

        // Auto-Sync Skor Permanen ke Database menggunakan Single Source of Truth
        foreach ($attempts as $attempt) {
            $attempt->recalculateScore(true);
        }

        $totalQuestions = $exam->questions->count();
        $mcqMax = $exam->questions->filter(fn ($q) => !$q->isEssay())->count();
        $essayMax = $totalQuestions - $mcqMax;

        return view('exams.teacher.results', compact(
            'exam',
            'attempts',
            'totalQuestions',
            'mcqMax',
            'essayMax'
        ));
    }

    public function monitoring(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        return (new TeacherExamController())->monitoring($exam);
    }

    /**
     * Memastikan guru hanya dapat mengelola dan mengakses ujian miliknya sendiri.
     */
    protected function authorizeExamOwnership(Exam $exam): void
    {
        if (!$exam->teacher_id || (int) $exam->teacher_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola atau melihat ujian ini.');
        }
    }
}