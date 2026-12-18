<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResumeRequest;
use App\Models\Answer;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class TeacherExamController extends Controller
{
    /**
     * Menampilkan daftar ujian khusus Guru dengan pemisahan Ujian Aktif/Mendatang vs Riwayat Selesai.
     */
    public function index(Request $request)
    {
        $now = now();
        $user = Auth::user();

        // Ambil seluruh ujian milik guru yang sedang login dengan relasi jumlah soal & peserta
        $allExams = Exam::where('teacher_id', $user->id)
            ->withCount(['questions', 'attempts'])
            ->latest()
            ->get();

        // 1. Ujian Aktif & Mendatang: belum mulai atau sedang berlangsung (now() <= waktu_selesai)
        $activeExams = $allExams->filter(function ($exam) use ($now) {
            $end = $exam->waktu_selesai ?? $exam->ends_at;
            return $end === null || $now->lte($end);
        });

        // 2. Riwayat Ujian Selesai: sudah melewati batas waktu selesai (now() > waktu_selesai)
        $finishedExams = $allExams->filter(function ($exam) use ($now) {
            $end = $exam->waktu_selesai ?? $exam->ends_at;
            return $end !== null && $now->gt($end);
        });

        $exams = $allExams;

        return view('exams.index', compact('exams', 'activeExams', 'finishedExams'));
    }

    /**
     * Halaman Pemantauan Aktivitas Tab & Integritas Siswa untuk Guru.
     * Mengambil seluruh record ExamAttempt dari tabel pengerjaan tanpa ada data peserta yang terlewat atau tersaring secara keliru.
     */
    public function monitoring(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $attempts = ExamAttempt::with('student')
            ->where('exam_id', $exam->id)
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->get();

        $exam->setRelation('attempts', $attempts);

        $view = view()->exists('exams.teacher.monitoring') 
            ? 'exams.teacher.monitoring' 
            : 'exams.monitoring';

        return view($view, compact('exam', 'attempts'));
    }

    /**
     * Menampilkan rincian jawaban siswa per butir soal untuk Guru.
     * Mengkalkulasi estimasi nilai awal otomatis berbasis kata kunci untuk Essay Makna.
     */
    public function showResult(ExamAttempt $attempt)
    {
        $this->authorizeAttemptOwnership($attempt);

        $attempt->load([
            'exam.questions',
            'student',
            'answers',
        ]);

        // Pastikan skor attempt selalu tersinkronisasi dengan Single Source of Truth
        $attempt->recalculateScore(true);

        // ID soal esai yang masih menunggu pemeriksaan guru (status review aktual)
        $pendingReviewIds = $attempt->pendingEssayReviewIds();

        $questions = $attempt->exam->questions ?? collect();

        // Ambil data jawaban siswa dari relasi answers (di-keyBy question_id)
        $answersCollection = $attempt->answers ?? Answer::where('exam_attempt_id', $attempt->id)->get();
        $answersMap = $answersCollection->keyBy(function ($item) {
            return (int) $item->question_id;
        });

        // Dekode Feedback evaluasi (terutama untuk catatan essay)
        $feedbacks = $attempt->feedback;
        while (is_string($feedbacks)) {
            $decoded = json_decode($feedbacks, true);
            if ($decoded === null && $feedbacks !== 'null') {
                break;
            }
            $feedbacks = $decoded;
        }
        if (!is_array($feedbacks)) {
            $feedbacks = [];
        }

        // Kalkulasi evaluasi kata kunci awal untuk setiap butir soal essay
        $suggestedScores = [];
        $evalDetails = [];
        $currentScores = [];

        foreach ($questions as $q) {
            $qId = (int) $q->id;
            $qType = strtolower(trim((string)$q->type));
            $isEssay = method_exists($q, 'isEssay') 
                ? $q->isEssay() 
                : (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

            if ($isEssay) {
                $ansObj = $answersMap->get($qId);
                $feedbackItem = $feedbacks[$qId] ?? ($feedbacks[(string)$qId] ?? null);

                // Ekstraksi jawaban siswa
                $rawStudentAns = '';
                if ($ansObj && $ansObj->answer !== null && trim((string)$ansObj->answer) !== '') {
                    $rawStudentAns = trim((string)$ansObj->answer);
                } elseif ($feedbackItem && isset($feedbackItem['student_answer']) && trim((string)$feedbackItem['student_answer']) !== '') {
                    $rawStudentAns = trim((string)$feedbackItem['student_answer']);
                } elseif ($ansObj && !empty($ansObj->student_answer)) {
                    $rawStudentAns = trim((string)$ansObj->student_answer);
                }

                // Hitung estimasi skor sistem berbasis kata kunci
                $eval = $q->evaluateAnswer((string)$rawStudentAns);
                $suggestedScores[$qId] = $eval['score'];
                $evalDetails[$qId] = $eval;

                // Tentukan nilai saat ini (prioritas: nilai override manual / feedback > points_awarded > nilai rekomendasi sistem)
                if ($feedbackItem && isset($feedbackItem['score'])) {
                    $currentScores[$qId] = (int) $feedbackItem['score'];
                } elseif ($ansObj && $ansObj->points_awarded !== null && (float)$ansObj->points_awarded > 0) {
                    $currentScores[$qId] = (int) round(($ansObj->points_awarded / 2) * 100);
                } else {
                    $currentScores[$qId] = $eval['score'];
                }
            }
        }

        // =========================================================================
        // FITUR: ANALISIS BUTIR SOAL & STATISTIK KESUKARAN (REAL-TIME)
        // =========================================================================
        $exam = $attempt->exam;

        // Ambil seluruh attempt peserta ujian ini (seluruh peserta yang terdaftar / pernah mengerjakan)
        $allExamAttempts = ExamAttempt::where('exam_id', $exam->id)->get();

        $totalExamParticipants = max(1, $allExamAttempts->count());
        $attemptIds = $allExamAttempts->pluck('id');

        // Ambil seluruh jawaban dari seluruh siswa pada ujian ini
        $allAnswersGrouped = Answer::whereIn('exam_attempt_id', $attemptIds)
            ->get()
            ->groupBy(function ($item) {
                return (int) $item->question_id;
            });

        $itemAnalysis = [];
        $mcqStats = [];
        $easiestQuestion = null;
        $hardestQuestion = null;
        $highestPercentCorrect = -1;
        $lowestPercentCorrect = 101;

        $countMudah = 0;
        $countSedang = 0;
        $countSukar = 0;

        foreach ($questions as $qIdx => $q) {
            $qId = (int) $q->id;
            $qType = strtolower(trim((string)$q->type));
            $isEssay = (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

            $qAnswers = $allAnswersGrouped->get($qId, collect());

            if (!$isEssay) {
                $normCorrect = mb_strtoupper(trim((string)$q->correct_answer));

                // Ekstraksi teks dan kunci pilihan A, B, C, D (dan E)
                $rawOptions = $q->options;
                if (is_string($rawOptions)) $rawOptions = json_decode($rawOptions, true) ?? [];
                if (!is_array($rawOptions)) $rawOptions = [];

                $optionsMap = [];
                foreach (['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4] as $letter => $idx) {
                    $val = $rawOptions[$letter] 
                        ?? $rawOptions[strtolower($letter)] 
                        ?? $rawOptions[$idx] 
                        ?? $q->{'option_' . strtolower($letter)} 
                        ?? null;
                    if ($val !== null && trim((string)$val) !== '') {
                        $optionsMap[$letter] = trim((string)$val);
                    }
                }
                if (empty($optionsMap)) {
                    foreach (['A', 'B', 'C', 'D'] as $fallbackLetter) {
                        $val = $q->{'option_' . strtolower($fallbackLetter)} ?? null;
                        if ($val !== null && trim((string)$val) !== '') {
                            $optionsMap[$fallbackLetter] = trim((string)$val);
                        }
                    }
                }

                $optionCounts = [];
                foreach (array_keys($optionsMap) as $optLetter) {
                    $optionCounts[$optLetter] = 0;
                }

                $correctCount = 0;
                $wrongCount = 0;
                $unansweredCount = 0;

                foreach ($qAnswers as $ans) {
                    $rawAns = trim((string)$ans->answer);

                    if ($rawAns === '') {
                        $unansweredCount++;
                        $wrongCount++;
                        continue;
                    }

                    $upperAns = mb_strtoupper($rawAns);

                    // Tentukan huruf opsi yang dipilih siswa
                    $selectedLetter = null;
                    if (isset($optionCounts[$upperAns])) {
                        $selectedLetter = $upperAns;
                    } else {
                        foreach ($optionsMap as $l => $optText) {
                            if ($optText !== null && mb_strtoupper(trim((string)$optText)) === $upperAns) {
                                $selectedLetter = $l;
                                break;
                            }
                        }
                        if (!$selectedLetter && preg_match('/^([A-E])[\.\)]/i', $rawAns, $matches)) {
                            $candidate = strtoupper($matches[1]);
                            if (isset($optionCounts[$candidate])) {
                                $selectedLetter = $candidate;
                            }
                        }
                    }

                    if ($selectedLetter && isset($optionCounts[$selectedLetter])) {
                        $optionCounts[$selectedLetter]++;
                    }

                    // Evaluasi jawaban benar / salah
                    $isCorrect = false;
                    if ($ans->points_awarded !== null && (float)$ans->points_awarded >= 1.0) {
                        $isCorrect = true;
                    } elseif ($selectedLetter !== null && $selectedLetter === $normCorrect) {
                        $isCorrect = true;
                    } elseif (isset($optionsMap[$normCorrect]) && mb_strtoupper(trim((string)$optionsMap[$normCorrect])) === $upperAns) {
                        $isCorrect = true;
                    }

                    if ($isCorrect) {
                        $correctCount++;
                    } else {
                        $wrongCount++;
                    }
                }

                // Siswa yang belum/tidak menjawab dihitung sebagai salah
                $missingStudents = max(0, $totalExamParticipants - $qAnswers->count());
                $unansweredCount += $missingStudents;
                $wrongCount += $missingStudents;

                // Hitung persentase benar & salah
                $percentCorrect = $totalExamParticipants > 0 ? round(($correctCount / $totalExamParticipants) * 100, 1) : 0;
                $percentWrong = $totalExamParticipants > 0 ? round(($wrongCount / $totalExamParticipants) * 100, 1) : 0;

                // Kategorisasi Tingkat Kesukaran:
                // > 70% Benar   => "Mudah" (Hijau)
                // 30% - 70% Benar => "Sedang" (Kuning)
                // < 30% Benar   => "Sukar / Sulit" (Merah)
                if ($percentCorrect > 70) {
                    $difficulty = 'Mudah';
                    $difficultyClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                    $difficultyBadgeColor = 'emerald';
                    $countMudah++;
                } elseif ($percentCorrect >= 30) {
                    $difficulty = 'Sedang';
                    $difficultyClass = 'bg-amber-100 text-amber-800 border-amber-300';
                    $difficultyBadgeColor = 'amber';
                    $countSedang++;
                } else {
                    $difficulty = 'Sukar / Sulit';
                    $difficultyClass = 'bg-rose-100 text-rose-800 border-rose-300';
                    $difficultyBadgeColor = 'rose';
                    $countSukar++;
                }

                // Analisis Pengecoh Terbanyak (Top Distractor)
                $topDistractor = null;
                $topDistractorCount = 0;
                foreach ($optionCounts as $l => $cnt) {
                    if ($l !== $normCorrect && $cnt > $topDistractorCount) {
                        $topDistractorCount = $cnt;
                        $topDistractor = $l;
                    }
                }

                $statItem = [
                    'question_id'          => $qId,
                    'question_number'      => $qIdx + 1,
                    'question_text'        => $q->question ?? ($q->question_text ?? ''),
                    'correct_answer'       => $normCorrect,
                    'correct_count'        => $correctCount,
                    'wrong_count'          => $wrongCount,
                    'unanswered_count'     => $unansweredCount,
                    'percent_correct'      => $percentCorrect,
                    'percent_wrong'        => $percentWrong,
                    'difficulty'           => $difficulty,
                    'difficulty_class'     => $difficultyClass,
                    'difficulty_color'     => $difficultyBadgeColor,
                    'option_counts'        => $optionCounts,
                    'options_map'          => $optionsMap,
                    'top_distractor'       => $topDistractor,
                    'top_distractor_count' => $topDistractorCount,
                ];

                $itemAnalysis[$qId] = $statItem;
                $mcqStats[] = $statItem;

                if ($percentCorrect > $highestPercentCorrect) {
                    $highestPercentCorrect = $percentCorrect;
                    $easiestQuestion = $statItem;
                }
                if ($percentCorrect < $lowestPercentCorrect) {
                    $lowestPercentCorrect = $percentCorrect;
                    $hardestQuestion = $statItem;
                }
            } else {
                // Untuk Essay, hitung rata-rata perolehan nilai essay
                $essayEarnedSum = 0;
                foreach ($qAnswers as $ans) {
                    $essayEarnedSum += (float) ($ans->points_awarded ?? 0);
                }
                $avgEssayPoints = $totalExamParticipants > 0 ? round($essayEarnedSum / $totalExamParticipants, 2) : 0;
                $avgEssayPercent = round(($avgEssayPoints / 2) * 100, 1);

                $itemAnalysis[$qId] = [
                    'question_id'       => $qId,
                    'question_number'   => $qIdx + 1,
                    'question_text'     => $q->question ?? ($q->question_text ?? ''),
                    'is_essay'          => true,
                    'avg_points'        => $avgEssayPoints,
                    'avg_percent'       => $avgEssayPercent,
                ];
            }
        }

        $overallAnalysis = [
            'total_participants' => $totalExamParticipants,
            'total_mcq'          => count($mcqStats),
            'count_mudah'        => $countMudah,
            'count_sedang'       => $countSedang,
            'count_sukar'        => $countSukar,
            'avg_mcq_accuracy'   => count($mcqStats) > 0 ? round(collect($mcqStats)->avg('percent_correct'), 1) : 0,
            'easiest_question'   => $easiestQuestion,
            'hardest_question'   => $hardestQuestion,
        ];

        return view('exams.teacher.show-result', compact(
            'attempt',
            'questions',
            'answersMap',
            'feedbacks',
            'suggestedScores',
            'evalDetails',
            'currentScores',
            'pendingReviewIds',
            'itemAnalysis',
            'overallAnalysis'
        ));
    }

    /**
     * Menyimpan pembaruan / override nilai essay oleh Guru (mendukung AJAX & Form Submit).
     */
    public function updateEssayScore(Request $request, ExamAttempt $attempt)
    {
        $this->authorizeAttemptOwnership($attempt);

        // Kumpulkan pasangan question_id => score yang dikirim
        $scoreInputs = [];
        if ($request->has('scores') && is_array($request->input('scores'))) {
            $scoreInputs = $request->input('scores');
        } elseif ($request->has('question_id')) {
            $scoreInputs[$request->input('question_id')] = $request->input('score');
        }

        if (empty($scoreInputs)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada data nilai yang dikirimkan.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Tidak ada data nilai yang dikirimkan.');
        }

        // Validasi: hanya soal esai yang benar-benar milik ujian attempt ini yang boleh dinilai.
        $attempt->loadMissing('exam.questions');
        $essayQuestionIds = ($attempt->exam?->questions ?? collect())
            ->filter(fn ($q) => $q->isEssay())
            ->map(fn ($q) => (int) $q->id)
            ->all();

        foreach (array_keys($scoreInputs) as $questionId) {
            if (!in_array((int) $questionId, $essayQuestionIds, true)) {
                $message = 'Nilai hanya dapat diberikan untuk soal esai yang termasuk dalam ujian ini.';

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return redirect()->back()->with('error', $message);
            }
        }

        // Dekode feedback lama
        $feedbacks = $attempt->feedback;
        while (is_string($feedbacks)) {
            $decoded = json_decode($feedbacks, true);
            if ($decoded === null && $feedbacks !== 'null') {
                break;
            }
            $feedbacks = $decoded;
        }
        if (!is_array($feedbacks)) {
            $feedbacks = [];
        }

        $teacherNotes = $request->input('notes', []);
        $singleNote = $request->input('teacher_note');

        // Simpan setiap nilai essay ke tabel answers dan feedback attempt
        foreach ($scoreInputs as $questionId => $scoreVal) {
            $qId = (int) $questionId;
            $score = max(0, min(100, (int) round((float) $scoreVal)));
            $pointsAwarded = round(($score / 100) * 2, 2);

            // Perbarui record di tabel answers TANPA menghapus teks jawaban essay siswa yang sudah ada
            $existing = $feedbacks[$qId] ?? ($feedbacks[(string)$qId] ?? []);
            $ansRecord = Answer::where('exam_attempt_id', $attempt->id)
                ->where('question_id', $qId)
                ->first();

            $existingText = ($ansRecord && $ansRecord->answer !== null && trim((string)$ansRecord->answer) !== '')
                ? trim((string)$ansRecord->answer)
                : ($existing['student_answer'] ?? '');

            if ($ansRecord) {
                $ansRecord->update([
                    'points_awarded' => $pointsAwarded,
                ]);
            } else {
                Answer::create([
                    'exam_attempt_id' => $attempt->id,
                    'question_id'     => $qId,
                    'answer'          => $existingText,
                    'points_awarded'  => $pointsAwarded,
                ]);
            }

            // Catat ke array feedback untuk rincian guru
            $note = $teacherNotes[$qId] ?? ($teacherNotes[(string)$qId] ?? $singleNote);

            $feedbacks[$qId] = array_merge($existing, [
                'student_answer'     => $existingText !== '' ? $existingText : ($existing['student_answer'] ?? null),
                'score'              => $score,
                'earned_points'      => $pointsAwarded,
                'is_manual_override' => true,
                'manual_override'    => true,
                'teacher_note'       => $note !== null && trim($note) !== '' ? trim($note) : ($existing['teacher_note'] ?? null),
                'reviewed_at'        => now()->toIso8601String(),
            ]);
        }

        // Simpan feedback dan status review
        $updatePayload = [
            'feedback' => json_encode($feedbacks, JSON_UNESCAPED_UNICODE),
        ];

        // Status review tidak dimatikan global di sini; recalculateScore() akan
        // menghitung ulang dari seluruh jawaban esai yang masih pending.

        // Jika attempt sebelumnya masih berstatus in_progress, tandai sebagai submitted/selesai
        if ($attempt->status === 'in_progress') {
            $updatePayload['status'] = 'submitted';
            if (empty($attempt->submitted_at)) {
                $updatePayload['submitted_at'] = now();
            }
        }

        $attempt->update($updatePayload);

        // Rekalkulasi dan simpan skor permanen via Single Source of Truth
        $scoreResult = $attempt->recalculateScore(true);
        $finalScore = $scoreResult['score'];
        $essayScore = $scoreResult['essay_score'];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'           => true,
                'message'           => 'Nilai Essay berhasil diperbarui!',
                'new_attempt_score' => $finalScore,
                'new_essay_score'   => $essayScore,
                'updated_scores'    => $scoreInputs,
            ]);
        }

        return redirect()->back()->with('success', "Nilai Essay berhasil diperbarui! Nilai Akhir Ujian saat ini: {$finalScore}");
    }

    /**
     * Memperbarui keputusan status hasil ujian siswa oleh Guru (Sah / Valid, Perlu Review, Remedial, Diskualifikasi).
     */
    public function updateAttemptStatus(Request $request, ExamAttempt $attempt)
    {
        $this->authorizeAttemptOwnership($attempt);

        $validated = $request->validate([
            'teacher_status' => 'required|string|in:Sah / Valid,Perlu Review,Remedial / Ujian Ulang,Diskualifikasi',
            'teacher_note'   => 'nullable|string|max:1000',
        ], [
            'teacher_status.required' => 'Pilihan status keputusan evaluasi wajib dipilih.',
            'teacher_status.in'       => 'Pilihan status tidak valid.',
            'teacher_note.max'        => 'Catatan guru maksimal 1000 karakter.',
        ]);

        $updateData = [
            'teacher_status' => $validated['teacher_status'],
            'teacher_note'   => !empty($validated['teacher_note']) ? trim($validated['teacher_note']) : null,
        ];

        // Jika guru memberikan status Remedial / Ujian Ulang, buka kunci blokir agar siswa bisa ujian ulang
        if ($validated['teacher_status'] === 'Remedial / Ujian Ulang' && $attempt->status === 'blocked') {
            $updateData['status'] = 'in_progress';
        }

        $attempt->update($updateData);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'        => true,
                'message'        => 'Status evaluasi siswa berhasil ditetapkan menjadi ' . $validated['teacher_status'],
                'teacher_status' => $validated['teacher_status'],
                'teacher_note'   => $validated['teacher_note'] ?? null,
                'final_status'   => $attempt->final_status_label,
            ]);
        }

        return redirect()->back()->with('success', 'Keputusan status evaluasi siswa berhasil diperbarui menjadi: ' . $validated['teacher_status']);
    }

    /**
     * Menyetujui permintaan siswa untuk melanjutkan ujian yang terkunci.
     * Hanya guru pengampu ujian (teacher_id) yang berwenang.
     */
    public function approveResumeRequest(Request $request, ExamResumeRequest $resumeRequest)
    {
        $resumeRequest->loadMissing('exam');

        if (!$resumeRequest->exam || (int) $resumeRequest->exam->teacher_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui permintaan ujian ini.');
        }

        $result = DB::transaction(function () use ($resumeRequest) {
            $lockedRequest = ExamResumeRequest::whereKey($resumeRequest->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedRequest) {
                return ['ok' => false, 'message' => 'Permintaan tidak ditemukan.'];
            }

            if ($lockedRequest->status !== ExamResumeRequest::STATUS_PENDING) {
                return ['ok' => true, 'already_processed' => true, 'message' => 'Permintaan ini sudah diproses sebelumnya.'];
            }

            $lockedRequest->update([
                'status' => ExamResumeRequest::STATUS_APPROVED,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $attempt = ExamAttempt::where('exam_id', $lockedRequest->exam_id)
                ->where('student_id', $lockedRequest->student_id)
                ->lockForUpdate()
                ->first();

            if ($attempt && $attempt->status === 'blocked') {
                $attemptUpdate = [
                    'status' => 'in_progress',
                ];

                if (Schema::hasColumn('exam_attempts', 'violation_count')) {
                    $attemptUpdate['violation_count'] = 0;
                }
                if (Schema::hasColumn('exam_attempts', 'tab_switches_count')) {
                    $attemptUpdate['tab_switches_count'] = 0;
                }

                $attempt->update($attemptUpdate);
            }

            return ['ok' => true, 'already_processed' => false, 'message' => 'Permintaan disetujui. Kunci ujian siswa telah dibuka.'];
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $result['ok'],
                'already_processed' => $result['already_processed'] ?? false,
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 404);
        }

        if (!$result['ok']) {
            return redirect()->back()->with('error', $result['message']);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Export Rekap Nilai Ujian ke format Excel (.xlsx) dengan PhpSpreadsheet.
     */
    public function exportExcel(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $exam->load(['questions', 'attempts.student', 'attempts.answers']);
        $attempts = $exam->attempts;

        // Rekalkulasi skor sebelum ekspor agar nilai & status review konsisten.
        foreach ($attempts as $attempt) {
            $attempt->recalculateScore(true);
        }

        $totalQuestions = $exam->questions->count();
        $mcqMax = $exam->questions->filter(fn ($q) => !$q->isEssay())->count();
        $essayMax = $totalQuestions - $mcqMax;
        $weight = $totalQuestions > 0 ? round(100 / $totalQuestions, 2) : 0;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai');

        // Pengaturan Halaman A4 Landscape
        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);

        // Judul Laporan Header
        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', 'REKAPITULASI HASIL UJIAN SISWA');
        $sheet->getStyle('A2')->getFont()->setSize(16)->setBold(true)->getColor()->setRGB('174D3A');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A3:I3');
        $sheet->setCellValue('A3', 'MICXAM MIC EXAMINATION SYSTEM');
        $sheet->getStyle('A3')->getFont()->setSize(11)->setBold(true)->getColor()->setRGB('475569');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Metadata Ujian
        $sheet->setCellValue('A5', 'Nama Ujian');
        $sheet->setCellValue('B5', ': ' . $exam->title);
        $sheet->setCellValue('A6', 'Mata Pelajaran');
        $sheet->setCellValue('B6', ': ' . ($exam->subject ?? '-'));
        $sheet->setCellValue('A7', 'Jenjang Unit');
        $sheet->setCellValue('B7', ': ' . ($exam->jenjang ? "Madrasah " . $exam->jenjang : 'Seluruh Unit (MICXAM)'));

        $sheet->setCellValue('F5', 'Tanggal Unduh');
        $sheet->setCellValue('G5', ': ' . now()->translatedFormat('d F Y H:i'));
        $sheet->setCellValue('F6', 'Total Peserta');
        $sheet->setCellValue('G6', ': ' . $attempts->count() . ' Siswa');
        $sheet->setCellValue('F7', 'Token Ujian');
        $sheet->setCellValue('G7', ': ' . ($exam->token ?? '-'));

        $sheet->getStyle('A5:A7')->getFont()->setBold(true);
        $sheet->getStyle('F5:F7')->getFont()->setBold(true);

        // Keterangan bobot penilaian
        $sheet->mergeCells('A8:I8');
        $sheet->setCellValue('A8', "Bobot per soal: {$weight} poin (total {$totalQuestions} soal; PG maks {$mcqMax} soal, Essay maks {$essayMax} soal)");
        $sheet->getStyle('A8')->getFont()->setSize(9)->setItalic(true)->getColor()->setRGB('475569');
        $sheet->getStyle('A8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Kolom Tabel
        $headers = [
            'A9' => 'No',
            'B9' => 'NIS',
            'C9' => 'Nama Lengkap Siswa',
            'D9' => 'Kelas',
            'E9' => 'Nilai PG (%)',
            'F9' => 'Nilai Essay (%)',
            'G9' => 'Total Nilai',
            'H9' => 'Pelanggaran Tab',
            'I9' => 'Status Pengerjaan',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        // Styling Header Kolom
        $headerStyle = [
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 10,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '174D3A'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ];
        $sheet->getStyle('A9:I9')->applyFromArray($headerStyle);
        $sheet->getRowDimension(9)->setRowHeight(26);

        // Baris Data Siswa
        $row = 10;
        $scores = [];
        foreach ($attempts as $index => $attempt) {
            $student = $attempt->student;
            $finalScore = (float) ($attempt->score ?? 0);
            $scores[] = $finalScore;
            $vCount = (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0);

            $sheet->setCellValue("A{$row}", $index + 1);
            $sheet->setCellValueExplicit("B{$row}", (string) ($student->nis ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("C{$row}", $student->name ?? 'Siswa');
            $sheet->setCellValue("D{$row}", $student->kelas ?? '-');
            $sheet->setCellValue("E{$row}", (int) ($attempt->mcq_score ?? 0));
            $sheet->setCellValue("F{$row}", (int) ($attempt->essay_score ?? 0));
            $sheet->setCellValue("G{$row}", $finalScore);
            $sheet->setCellValue("H{$row}", $vCount > 0 ? "{$vCount} Kali" : "0 (Tertib)");
            $sheet->setCellValue("I{$row}", $attempt->final_status_label);

            // Zebra Striping Baris Genap
            if ($index % 2 === 1) {
                $sheet->getStyle("A{$row}:I{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            // Perataan Teks
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}:I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->getStyle("G{$row}")->getFont()->setBold(true);

            // Border Baris
            $sheet->getStyle("A{$row}:I{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');

            $row++;
        }

        // Rekapitulasi Statistik Nilai di Bagian Bawah
        if (!empty($scores)) {
            $lastDataRow = $row - 1;
            
            // Rata-rata
            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", "Rata-rata Nilai");
            $sheet->setCellValue("G{$row}", "=AVERAGE(G10:G{$lastDataRow})");
            $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:I{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('0.00');
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;

            // Nilai Tertinggi
            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", "Nilai Tertinggi");
            $sheet->setCellValue("G{$row}", "=MAX(G10:G{$lastDataRow})");
            $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:I{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;

            // Nilai Terendah
            $sheet->mergeCells("A{$row}:D{$row}");
            $sheet->setCellValue("A{$row}", "Nilai Terendah");
            $sheet->setCellValue("G{$row}", "=MIN(G10:G{$lastDataRow})");
            $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:I{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        // Atur Lebar Kolom Otomatis
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Rekap_Nilai_' . Str::slug($exam->title) . '_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Tampilan Rekap Nilai Format Cetak / Export PDF Resmi.
     */
    public function exportPdf(Exam $exam)
    {
        $this->authorizeExamOwnership($exam);

        $exam->load(['questions', 'attempts.student', 'attempts.answers']);
        $attempts = $exam->attempts;

        // Rekalkulasi skor sebelum ekspor agar nilai & status review konsisten.
        foreach ($attempts as $attempt) {
            $attempt->recalculateScore(true);
        }

        $totalQuestions = $exam->questions->count();
        $mcqMax = $exam->questions->filter(fn ($q) => !$q->isEssay())->count();
        $essayMax = $totalQuestions - $mcqMax;
        $weight = $totalQuestions > 0 ? round(100 / $totalQuestions, 2) : 0;

        return view('exams.teacher.export-pdf', compact(
            'exam',
            'attempts',
            'totalQuestions',
            'mcqMax',
            'essayMax',
            'weight'
        ));
    }

    /**
     * Memastikan guru hanya dapat mengakses ujian miliknya sendiri.
     */
    protected function authorizeExamOwnership(Exam $exam): void
    {
        if (!$exam->teacher_id || (int) $exam->teacher_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk memantau atau mengelola ujian ini.');
        }
    }

    /**
     * Memastikan guru hanya dapat mengakses pengerjaan ujian miliknya sendiri.
     */
    protected function authorizeAttemptOwnership(ExamAttempt $attempt): void
    {
        $attempt->loadMissing('exam');
        if (!$attempt->exam || !$attempt->exam->teacher_id || (int) $attempt->exam->teacher_id !== (int) Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat atau menilai hasil ujian ini.');
        }
    }
}