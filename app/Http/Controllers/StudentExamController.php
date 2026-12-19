<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamResumeRequest;
use App\Models\Answer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentExamController extends Controller
{
    /**
     * Tampilkan daftar ujian siswa dengan filter waktu server
     */
    public function index(Request $request)
    {
        $now = now();
        $query = Exam::where('is_active', true);

        // Filter query hanya ujian yang belum melewati 1 jam setelah waktu selesai
        if ($request->get('filter') === 'active_only') {
            $kolomMulai = Schema::hasColumn('exams', 'waktu_mulai') ? 'waktu_mulai' : 'starts_at';
            $kolomSelesai = Schema::hasColumn('exams', 'waktu_selesai') ? 'waktu_selesai' : 'ends_at';

            $query->where(function ($q) use ($now, $kolomMulai) {
                $q->whereNull($kolomMulai)->orWhere($kolomMulai, '<=', $now);
            })->where(function ($q) use ($kolomSelesai) {
                $q->whereNull($kolomSelesai)->orWhere($kolomSelesai, '>=', now()->subHour());
            });
        }

        $exams = $query->withCount('questions')->latest()->paginate(10);

        return view('exams.index', compact('exams'));
    }

    public function take(Request $request, Exam $exam)
    {
        $user = Auth::user();

        // Tentukan target redirect dashboard sesuai jenjang akun siswa
        $targetDashboard = 'dashboard.siswa';
        if ($user && $user->jenjang === 'MTs') {
            $targetDashboard = 'dashboard.mts';
        } elseif ($user && $user->jenjang === 'MA') {
            $targetDashboard = 'dashboard.ma';
        }

        // 1. Cek apakah siswa sudah menyelesaikan / mengumpulkan ujian ini sebelumnya
        $existingAttempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->first();

        if ($existingAttempt) {
            // Jika status blocked, cek apakah guru telah memberikan status Remedial/Ujian Ulang
            $isBlocked = $existingAttempt->status === 'blocked';
            $teacherStatus = strtolower((string) ($existingAttempt->teacher_status ?? ''));
            $isRemedial = str_contains($teacherStatus, 'remedial') || str_contains($teacherStatus, 'ulang');

            if ($isBlocked && !$isRemedial) {
                $latestResumeRequest = ExamResumeRequest::where('exam_id', $exam->id)
                    ->where('student_id', $user->id)
                    ->latest('id')
                    ->first();

                $pendingRequest = ($latestResumeRequest && $latestResumeRequest->status === ExamResumeRequest::STATUS_PENDING)
                    ? $latestResumeRequest
                    : null;

                return view('exams.student.locked', [
                    'exam' => $exam,
                    'attempt' => $existingAttempt,
                    'pendingRequest' => $pendingRequest,
                    'targetDashboard' => $targetDashboard,
                ]);
            }

            if (!$isBlocked && (
                in_array($existingAttempt->status, ['submitted', 'completed']) ||
                !empty($existingAttempt->submitted_at) ||
                !empty($existingAttempt->completed_at)
            )) {
                return redirect()
                    ->route('student.exams.result', $existingAttempt->id)
                    ->with('info', 'Anda sudah menyelesaikan ujian ini.');
            }
        }

        // 2. Validasi status keaktifan ujian
        if (!$exam->is_active) {
            return redirect()->route($targetDashboard)
                ->with('error', 'Ujian ini tidak sedang aktif.');
        }

        // 3. Ujian hanya boleh diakses JIKA waktu saat ini sudah mencapai atau melewati WAKTU MULAI
        $waktuMulai = $exam->waktu_mulai ?? $exam->starts_at;
        if ($exam->isUpcoming() || ($waktuMulai && now()->lt($waktuMulai))) {
            $infoMulai = $waktuMulai ? $waktuMulai->format('d/m/Y H:i') : '';
            return redirect()->route('dashboard')
                ->with('error', "Ujian belum dimulai. Ujian baru dapat diakses pada {$infoMulai}.");
        }

        // 4. Jika waktu saat ini sudah melewati WAKTU SELESAI, ujian otomatis ditutup
        $waktuSelesai = $exam->waktu_selesai ?? $exam->ends_at;
        if ($exam->isEnded() || ($waktuSelesai && now()->gt($waktuSelesai))) {
            return redirect()->route('dashboard')
                ->with('error', 'Waktu pelaksanaan ujian telah berakhir. Ujian sudah ditutup.');
        }

        // 5. Validasi hak akses jenjang (MA vs MTs)
        if ($exam->jenjang && $user->jenjang && strtolower($exam->jenjang) !== strtolower($user->jenjang)) {
            return redirect()->route($targetDashboard)
                ->with('error', "Ujian ini khusus untuk jenjang {$exam->jenjang}. Anda terdaftar pada jenjang {$user->jenjang}.");
        }

        // 6. Validasi hak akses target kelas
        if (!empty($exam->target_classes) && is_array($exam->target_classes)) {
            if (!$user->kelas || !in_array($user->kelas, $exam->target_classes)) {
                $targetList = implode(', ', $exam->target_classes);
                return redirect()->route($targetDashboard)
                    ->with('error', "Ujian ini hanya ditujukan untuk kelas: {$targetList}. Kelas Anda saat ini: " . ($user->kelas ?: 'Belum diisi') . ".");
            }
        }

        // 7. Validasi Kunci Token Ujian (Wajib sebelum memulai pengerjaan jika belum in_progress)
        if (!empty($exam->token)) {
            if (!$existingAttempt || $existingAttempt->status !== 'in_progress') {
                $inputToken = strtoupper(trim((string) $request->input('token', $request->query('token', session("exam_token_{$exam->id}", '')))));
                $expectedToken = strtoupper(trim((string) $exam->token));

                if ($inputToken === '' || $inputToken !== $expectedToken) {
                    return redirect()->route($targetDashboard)
                        ->with('error', "Token ujian untuk '{$exam->title}' belum dimasukkan atau salah. Silakan minta token resmi kepada pengawas/guru ujian.");
                }

                session(["exam_token_{$exam->id}" => true]);
            }
        }

        $attempt = $existingAttempt ?? ExamAttempt::firstOrCreate(
            [
                'exam_id' => $exam->id,
                'student_id' => $user->id,
            ],
            [
                'status' => 'in_progress',
                'started_at' => now(),
            ]
        );

        if (in_array($attempt->status, ['submitted', 'completed']) || !empty($attempt->submitted_at)) {
            return redirect()
                ->route('student.exams.result', $attempt->id)
                ->with('info', 'Anda sudah menyelesaikan ujian ini.');
        }

        // Hitung target waktu selesai dan sisa detik pengerjaan
        $durationMinutes = (int) ($exam->duration_minutes ?? $exam->duration ?? 60);
        $startedAt = $attempt->started_at ? \Carbon\Carbon::parse($attempt->started_at) : now();

        // 1. Batas waktu default: started_at + durasi
        $targetEndTime = $startedAt->copy()->addMinutes($durationMinutes);

        // 2. Jika ada jadwal waktu_selesai ujian yang lebih awal, gunakan waktu_selesai tersebut
        if ($waktuSelesai) {
            $waktuSelesaiCarbon = \Carbon\Carbon::parse($waktuSelesai);
            if ($waktuSelesaiCarbon->lt($targetEndTime)) {
                $targetEndTime = $waktuSelesaiCarbon;
            }
        }

        // 3. Sisa detik riil dihitung dari waktu server saat ini
        $now = now();
        $remainingSeconds = (int) max(0, $now->diffInSeconds($targetEndTime, false));

        // Jika sisa waktu telah habis saat mengakses halaman
        if ($remainingSeconds <= 0) {
            return redirect()->route($targetDashboard)
                ->with('error', 'Waktu pelaksanaan ujian telah berakhir.');
        }

        $allQuestions = $exam->questions()->get();

        // 7. Fitur Acak Urutan Soal (per pengerjaan ExamAttempt)
        // Soal PILIHAN GANDA dan ESSAY tetap terpisah, tidak boleh tercampur
        if ($exam->randomize_questions) {
            $order = $attempt->question_order;
            if (is_string($order)) {
                $order = json_decode($order, true);
            }
            
            // Helper untuk memeriksa tipe soal
            $isQuestionEssay = function ($q) {
                $qType = strtolower(trim((string)$q->type));
                return str_contains($qType, 'essay') 
                    || str_contains($qType, 'uraian')
                    || str_contains($qType, 'esai')
                    || str_contains($qType, 'makna');
            };

            // Dapatkan map question_id => isEssay untuk validasi cepat
            $questionTypeMap = $allQuestions->mapWithKeys(function ($q) use ($isQuestionEssay) {
                return [$q->id => $isQuestionEssay($q)];
            })->toArray();
            
            // Validasi apakah order masih konsisten dengan pemisahan kategori
            // Aturan: semua MCQ harus berada SEBELUM essay, tidak boleh ada MCQ setelah essay
            $isValidOrder = function ($orderArray, $typeMap) {
                if (empty($orderArray)) return false;
                $seenEssay = false;
                foreach ($orderArray as $qid) {
                    if (!isset($typeMap[$qid])) return false;
                    $isEssay = $typeMap[$qid];
                    if ($isEssay) {
                        $seenEssay = true;
                    } elseif ($seenEssay) {
                        // MCQ ditemukan SETELAH essay - tidak valid
                        return false;
                    }
                }
                return true;
            };

            // Jika order belum ada, tidak valid, atau tidak konsisten dengan aturan kategori, buat ulang
            $needsRegeneration = empty($order) || !is_array($order) 
                || !$isValidOrder($order, $questionTypeMap);
            
            if ($needsRegeneration) {
                //pisahkan soal berdasarkan tipe
                $mcqQuestions = $allQuestions->filter(function ($q) use ($isQuestionEssay) {
                    return !$isQuestionEssay($q);
                });
                $essayQuestions = $allQuestions->filter(function ($q) use ($isQuestionEssay) {
                    return $isQuestionEssay($q);
                });

                // Fisher-Yates Shuffle untuk distribusi acak yang lebih baik
                $fisherYatesShuffle = function (&$array) {
                    $count = count($array);
                    for ($i = $count - 1; $i > 0; $i--) {
                        $j = random_int(0, $i);
                        [$array[$i], $array[$j]] = [$array[$j], $array[$i]];
                    }
                };
                
                //acak masing-masing kategori terpisah
                $mcqOrder = $mcqQuestions->pluck('id')->values()->toArray();
                $essayOrder = $essayQuestions->pluck('id')->values()->toArray();

                // Gunakan Fisher-Yates shuffle untuk distribusi yang merata
                $fisherYatesShuffle($mcqOrder);
                $fisherYatesShuffle($essayOrder);

                //gabungkan: semua pilihan ganda dulu, baru essay
                $order = array_merge($mcqOrder, $essayOrder);
                $attempt->update(['question_order' => $order]);
            }

            $orderFlip = array_flip($order);
            $questions = $allQuestions->sortBy(function ($q) use ($orderFlip) {
                return $orderFlip[$q->id] ?? 9999;
            })->values();
        } else {
            $questions = $allQuestions->sortBy('order')->values();
        }

        // 8. Fitur Acak Opsi Jawaban (per pengerjaan ExamAttempt)
        $optionOrderMap = $attempt->option_order;
        if (is_string($optionOrderMap)) {
            $optionOrderMap = json_decode($optionOrderMap, true);
        }
        if (!is_array($optionOrderMap)) {
            $optionOrderMap = [];
        }

        if ($exam->randomize_options) {
            $hasNewOptionOrder = false;

            foreach ($questions as $q) {
                $qType = strtolower(trim((string)$q->type));
                $isEssay = method_exists($q, 'isEssay') ? $q->isEssay() : (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

                if (!$isEssay && !isset($optionOrderMap[$q->id])) {
                    $rawOptions = $q->options;
                    if (is_string($rawOptions)) $rawOptions = json_decode($rawOptions, true) ?? [];
                    if (!is_array($rawOptions)) $rawOptions = [];

                    $availableLetters = [];
                    foreach (['A', 'B', 'C', 'D', 'E'] as $kIdx => $letter) {
                        $val = $rawOptions[$letter] ?? $rawOptions[strtolower($letter)] ?? $rawOptions[$kIdx] ?? $q->{'option_' . strtolower($letter)} ?? null;
                        if ($val !== null && trim((string)$val) !== '') {
                            $availableLetters[] = $letter;
                        }
                    }

                    if (count($availableLetters) > 1) {
                        shuffle($availableLetters);
                        $optionOrderMap[$q->id] = $availableLetters;
                        $hasNewOptionOrder = true;
                    }
                }
            }

            if ($hasNewOptionOrder) {
                $attempt->update(['option_order' => $optionOrderMap]);
            }
        }

        $exam->setRelation('questions', $questions);

        // Ambil jawaban yang sebelumnya sudah tersimpan (jika siswa sempat reload/refresh halaman)
        $existingAnswers = Answer::where('exam_attempt_id', $attempt->id)
            ->get()
            ->keyBy(function ($item) {
                return (int) $item->question_id;
            });

        $viewPath = view()->exists('exams.student.take')
            ? 'exams.student.take'
            : (view()->exists('student.exams.take') ? 'student.exams.take' : 'exams.take');

        return view(
            $viewPath,
            compact('exam', 'questions', 'attempt', 'targetEndTime', 'remainingSeconds', 'optionOrderMap', 'existingAnswers')
        );
    }

    public function submit(Request $request, Exam $exam)
    {
        $user = Auth::user();
        $userAnswers = $request->input('answers', []);
        $questions = $exam->questions;

        $mcqEarned = 0;
        $mcqMax = 0;
        $essayEarned = 0;
        $essayMax = 0;
        $needsManualReview = false;
        $essayFeedback = [];

        $attempt = ExamAttempt::firstOrCreate(
            [
                'exam_id' => $exam->id,
                'student_id' => $user->id,
            ],
            [
                'status' => 'in_progress',
                'started_at' => now(),
            ]
        );

        // Guard: tolak submit jika attempt sudah ter-blocked karena pelanggaran
        if ($attempt->status === 'blocked') {
            return redirect()
                ->route('dashboard.mts')
                ->with('error', 'Sesi ujian Anda telah DIKUNCI karena terdeteksi pelanggaran. Jawaban tidak dapat dikumpulkan.');
        }

        foreach ($questions as $question) {
            $hasInput = isset($userAnswers[$question->id]) || isset($userAnswers[(string)$question->id]);
            $answerInput = $hasInput ? ($userAnswers[$question->id] ?? $userAnswers[(string)$question->id]) : null;

            // Jika input kosong atau tidak disertakan pada request submit, cek apakah sudah tersimpan di tabel Answer sebelumnya (via auto-save)
            if ($answerInput === null || trim((string)$answerInput) === '') {
                $existingAnsObj = Answer::where('exam_attempt_id', $attempt->id)
                    ->where('question_id', $question->id)
                    ->first();
                if ($existingAnsObj && $existingAnsObj->answer !== null && trim((string)$existingAnsObj->answer) !== '') {
                    $answerInput = trim((string)$existingAnsObj->answer);
                } else {
                    $answerInput = '';
                }
            } else {
                $answerInput = trim((string)$answerInput);
            }

            $qPoints = 0;
            $isCorrect = false;

            $qType = strtolower(trim((string)$question->type));
            $isEssay = method_exists($question, 'isEssay') 
                ? $question->isEssay() 
                : (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

            if ($isEssay) {
                $essayMax += 2;

                // Teks jawaban essay siswa disimpan utuh ke kolom answer di database tanpa validasi MCQ!
                $evalResult = $this->evaluateEssayRuleBased(
                    $answerInput,
                    (string) ($question->correct_answer ?? ''),
                    $question->essay_rubric,
                    $question->keywords,
                    $question->accepted_variations
                );

                $qPoints = $evalResult['earned_points'];
                $essayEarned += $qPoints;

                if ($evalResult['needs_review']) {
                    $needsManualReview = true;
                }

                $isCorrect = $qPoints >= 1.5;

                $essayFeedback[$question->id] = [
                    'question' => $question->question ?? ($question->question_text ?? ''),
                    'student_answer' => $answerInput,
                    'score' => $evalResult['score'],
                    'earned_points' => $qPoints,
                    'needs_review' => $evalResult['needs_review'],
                    'reason' => $evalResult['reason'],
                ];
            } else {
                $mcqMax++;

                $isCorrect = $this->checkMcqAnswer($question, $answerInput);

                if ($isCorrect) {
                    $qPoints = 1;
                    $mcqEarned++;
                }
            }

            // Simpan ke Tabel Answer dengan kolom 'answer' dan 'points_awarded' yang sesuai skema DB
            Answer::updateOrCreate(
                [
                    'exam_attempt_id' => $attempt->id,
                    'question_id'     => $question->id,
                ],
                [
                    'answer'         => $answerInput,
                    'points_awarded' => $qPoints,
                ]
            );
        }

        $updateData = [
            'status' => 'submitted',
        ];

        if (Schema::hasColumn('exam_attempts', 'submitted_at')) {
            $updateData['submitted_at'] = now();
        }

        if (Schema::hasColumn('exam_attempts', 'completed_at')) {
            $updateData['completed_at'] = now();
        }

        if (Schema::hasColumn('exam_attempts', 'needs_manual_review')) {
            $updateData['needs_manual_review'] = $needsManualReview;
        }

        if (Schema::hasColumn('exam_attempts', 'feedback')) {
            $updateData['feedback'] = json_encode($essayFeedback, JSON_UNESCAPED_UNICODE);
        }

        // Catat jumlah pelanggaran dan log aktivitas saat submit
        $switchesCount = (int) $request->input('violation_count', $request->input('tab_switches_count', 0));
        if ($switchesCount > 0) {
            if (Schema::hasColumn('exam_attempts', 'violation_count')) {
                $updateData['violation_count'] = max((int) ($attempt->violation_count ?? 0), $switchesCount);
            }
            if (Schema::hasColumn('exam_attempts', 'tab_switches_count')) {
                $updateData['tab_switches_count'] = max((int) ($attempt->tab_switches_count ?? 0), $switchesCount);
            }
        }

        $activityLog = $request->input('activity_log');
        if (Schema::hasColumn('exam_attempts', 'activity_log')) {
            $existingLogs = $attempt->activity_log;
            if (is_string($existingLogs)) {
                $existingLogs = json_decode($existingLogs, true) ?? [];
            }
            if (!is_array($existingLogs)) {
                $existingLogs = [];
            }
            $submittedLogs = is_string($activityLog) ? json_decode($activityLog, true) : $activityLog;
            if (!is_array($submittedLogs)) {
                $submittedLogs = [];
            }

            // Gabungkan dan deduplikasi berdasarkan switch_number agar tidak menduplikasi log yang sudah tersimpan via AJAX
            $combined = array_merge($existingLogs, $submittedLogs);
            $deduped = [];
            $seen = [];
            foreach ($combined as $item) {
                if (!is_array($item)) continue;
                $num = $item['switch_number'] ?? null;
                if ($num !== null) {
                    if (!isset($seen[$num])) {
                        $seen[$num] = true;
                        $deduped[] = $item;
                    }
                } else {
                    $deduped[] = $item;
                }
            }

            $maxViolations = max((int) ($attempt->violation_count ?? 0), $switchesCount);
            if ($maxViolations > 0 && count($deduped) > $maxViolations) {
                $deduped = array_slice($deduped, 0, $maxViolations);
            }

            $updateData['activity_log'] = $deduped;
        }

        $attempt->update($updateData);

        // Hitung dan simpan nilai akhir (score, mcq_score, essay_score) via Single Source of Truth
        $attempt->recalculateScore(true);

        return redirect()
            ->route('student.exams.result', $attempt->id)
            ->with('success', 'Ujian berhasil dikumpulkan!');
    }

    /**
     * Endpoint AJAX untuk menyimpan jawaban per butir soal secara real-time (Auto-Save).
     */
    public function saveAnswer(Request $request, Exam $exam)
    {
        $user = Auth::user();
        $questionId = (int) $request->input('question_id');
        $answerInput = $request->input('answer');
        $answerInput = $answerInput !== null ? trim((string)$answerInput) : '';

        // Cari attempt pengerjaan siswa yang sedang berjalan untuk ujian ini
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->where('status', 'in_progress')
            ->latest()
            ->first();

        if (!$attempt) {
            // Cek apakah ada attempt sudah ter-blokir (pelanggaran terdeteksi)
            $blockedAttempt = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $user->id)
                ->where('status', 'blocked')
                ->latest()
                ->first();

            if ($blockedAttempt) {
                return response()->json([
                    'status'  => 'error',
                    'success' => false,
                    'message' => 'Sesi ujian Anda telah dikunci karena terdeteksi pelanggaran (berpindah tab/keluar jendela).',
                ], 403);
            }

            $attempt = ExamAttempt::firstOrCreate(
                [
                    'exam_id' => $exam->id,
                    'student_id' => $user->id,
                ],
                [
                    'status' => 'in_progress',
                    'started_at' => now(),
                ]
            );
        }

        // Guard: jika attempt sudah ter-blocked, tolak pemuatan jawaban
        if ($attempt->status === 'blocked') {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Sesi ujian Anda telah dikunci karena terdeteksi pelanggaran (berpindah tab/keluar jendela).',
            ], 403);
        }

        // Hanya izinkan soal yang benar-benar termasuk dalam ujian ini.
        $question = $exam->questions()->find($questionId);
        if (!$question) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Soal tidak ditemukan.',
            ], 404);
        }

        $qType = strtolower(trim((string)$question->type));
        $isEssay = method_exists($question, 'isEssay') 
            ? $question->isEssay() 
            : (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

        $qPoints = 0;
        if ($isEssay) {
            // Teks jawaban essay siswa disimpan utuh ke database
            $evalResult = $this->evaluateEssayRuleBased(
                $answerInput,
                (string) ($question->correct_answer ?? ''),
                $question->essay_rubric,
                $question->keywords,
                $question->accepted_variations
            );
            $qPoints = $evalResult['earned_points'];
        } else {
            $isCorrect = $this->checkMcqAnswer($question, $answerInput);
            $qPoints = $isCorrect ? 1 : 0;
        }

        // Simpan / update jawaban ke tabel Answer
        $answerRecord = Answer::updateOrCreate(
            [
                'exam_attempt_id' => $attempt->id,
                'question_id'     => $questionId,
            ],
            [
                'answer'         => $answerInput,
                'points_awarded' => $qPoints,
            ]
        );

        // Rekalkulasi skor attempt secara otomatis
        $attempt->recalculateScore(true);

        return response()->json([
            'status'          => 'success',
            'success'         => true,
            'message'         => 'Jawaban berhasil disimpan.',
            'question_id'     => $questionId,
            'answer'          => $answerInput,
            'points_awarded'  => $qPoints,
            'current_score'   => $attempt->score,
        ]);
    }

    /**
     * Endpoint AJAX untuk mencatat pelanggaran integritas ujian (berpindah tab / blur) secara real-time.
     * Menggunakan sistem peringatan bertingkat: 1 & 2 warning, >= 3 langsung block permanen.
     */
    public function logViolation(Request $request, Exam $exam)
    {
        $user = Auth::user();

        // Cari attempt pengerjaan siswa
        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->latest()
            ->first();

        if (!$attempt) {
            return response()->json([
                'status'  => 'error',
                'success' => false,
                'message' => 'Sesi ujian aktif tidak ditemukan.',
            ], 404);
        }

        // Jika sudah blocked atau status submitted/completed, tolak total
        if ($attempt->status === 'blocked' || in_array($attempt->status, ['submitted', 'completed'])) {
            return response()->json([
                'status'          => 'blocked',
                'success'         => false,
                'violation_count' => (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0),
                'message'         => 'Sesi ujian Anda telah dikunci karena pelanggaran.',
            ], 403);
        }

        $eventType = $request->input('event_type', 'Tab Inactive');
        $timestamp = now()->toISOString();

        // Decode log aktivitas
        $logs = $attempt->activity_log;
        if (is_string($logs)) {
            $logs = json_decode($logs, true) ?? [];
        }
        if (!is_array($logs)) {
            $logs = [];
        }

        $maxViolations = 3;
        $currentViolations = (int) ($attempt->violation_count ?? $attempt->tab_switches_count ?? 0);

        // Cooldown / deduplikasi 5 detik
        if (!empty($logs)) {
            $lastLog = end($logs);
            if (isset($lastLog['timestamp'])) {
                try {
                    $lastTime = \Carbon\Carbon::parse($lastLog['timestamp']);
                    if ($lastTime->diffInSeconds(now()) < 5) {
                        return response()->json([
                            'status'          => 'success',
                            'success'         => true,
                            'violation_count' => $currentViolations,
                            'message'         => 'Event diabaikan (cooldown).',
                        ]);
                    }
                } catch (\Exception $e) {}
            }
        }

        $newCount = $currentViolations + 1;

        $logs[] = [
            'timestamp'     => $timestamp,
            'event_type'    => $eventType,
            'switch_number' => $newCount,
        ];

        $updatePayload = [
            'activity_log' => $logs,
        ];

        if (Schema::hasColumn('exam_attempts', 'violation_count')) {
            $updatePayload['violation_count'] = $newCount;
        }

        if (Schema::hasColumn('exam_attempts', 'tab_switches_count')) {
            $updatePayload['tab_switches_count'] = $newCount;
        }

        // KONDISI KERAS: Jika sudah mencapai atau melebihi 3 kali, langsung BLOCK
        if ($newCount >= $maxViolations) {
            $updatePayload['status'] = 'blocked';
            $attempt->update($updatePayload);

            return response()->json([
                'status'          => 'blocked',
                'success'         => true,
                'violation_count' => $newCount,
                'message'         => 'Batas maksimal pelanggaran (3 kali) telah terlampaui. Sesi ujian Anda dikunci permanen.',
            ], 403);
        }

        // Peringatan ke-1 atau ke-2
        $attempt->update($updatePayload);
        $remaining = $maxViolations - $newCount;

        return response()->json([
            'status'          => 'warning',
            'success'         => true,
            'violation_count' => $newCount,
            'remaining'       => $remaining,
            'message'         => "Peringatan {$newCount}/{$maxViolations}: Anda terdeteksi keluar dari halaman ujian. Sisa kesempatan: {$remaining} kali sebelum ujian dikunci otomatis.",
        ]);
    }

    /**
     * Siswa mengajukan permintaan izin melanjutkan ujian yang sedang terkunci.
     */
    public function requestResume(Request $request, Exam $exam)
    {
        $user = Auth::user();

        $result = DB::transaction(function () use ($exam, $user) {
            $attempt = ExamAttempt::where('exam_id', $exam->id)
                ->where('student_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$attempt || $attempt->status !== 'blocked') {
                return [
                    'ok' => false,
                    'message' => 'Permintaan hanya dapat diajukan jika sesi ujian Anda sedang terkunci.',
                ];
            }

            $pending = ExamResumeRequest::where('exam_id', $exam->id)
                ->where('student_id', $user->id)
                ->where('status', ExamResumeRequest::STATUS_PENDING)
                ->lockForUpdate()
                ->first();

            if ($pending) {
                return [
                    'ok' => true,
                    'already_pending' => true,
                    'request' => $pending,
                    'message' => 'Permintaan Anda masih menunggu persetujuan guru.',
                ];
            }

            $resumeRequest = ExamResumeRequest::create([
                'exam_id' => $exam->id,
                'student_id' => $user->id,
                'status' => ExamResumeRequest::STATUS_PENDING,
                'requested_at' => now(),
            ]);

            return [
                'ok' => true,
                'already_pending' => false,
                'request' => $resumeRequest,
                'message' => 'Permintaan izin telah diajukan. Menunggu persetujuan guru.',
            ];
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $result['ok'],
                'already_pending' => $result['already_pending'] ?? false,
                'status' => isset($result['request']) ? $result['request']->status : null,
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        if (!$result['ok']) {
            return redirect()->route('dashboard')->with('error', $result['message']);
        }

        return redirect()
            ->route('student.exams.take', $exam->id)
            ->with($result['already_pending'] ? 'info' : 'success', $result['message']);
    }

    /**
     * Endpoint polling status permintaan melanjutkan ujian untuk siswa yang terkunci.
     */
    public function resumeStatus(Exam $exam)
    {
        $user = Auth::user();

        $attempt = ExamAttempt::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->latest('id')
            ->first();

        if (!$attempt) {
            abort(404);
        }

        $latestRequest = ExamResumeRequest::where('exam_id', $exam->id)
            ->where('student_id', $user->id)
            ->latest('id')
            ->first();

        $isBlocked = $attempt->status === 'blocked';
        $canResume = !$isBlocked
            && !in_array($attempt->status, ['submitted', 'completed'], true)
            && empty($attempt->submitted_at);

        return response()->json([
            'locked' => $isBlocked,
            'can_resume' => $canResume,
            'request_status' => $latestRequest->status ?? null,
            'approved_at' => $latestRequest?->approved_at?->toIso8601String(),
        ]);
    }

    public function result(ExamAttempt $attempt)
    {
        $user = Auth::user();

        $isOwner = ((string)$attempt->student_id === (string)$user->id || (string)($attempt->user_id ?? '') === (string)$user->id);

        $userRole = strtolower(trim((string)($user->role ?? $user->role_name ?? '')));
        $isTeacherOrAdmin = in_array($userRole, ['guru', 'admin', 'pengajar', 'teacher']) 
            || (method_exists($user, 'hasRole') && ($user->hasRole('guru') || $user->hasRole('admin')));

        if (!$isOwner && !$isTeacherOrAdmin) {
            abort(403, 'Anda tidak memiliki akses ke halaman hasil ujian ini.');
        }

        $attempt->load(['exam.questions', 'student']);

        // Pastikan nilai dan status review selalu sinkron dengan Single Source of Truth.
        $attempt->recalculateScore(true);

        $viewPath = view()->exists('exams.student.result') 
            ? 'exams.student.result' 
            : (view()->exists('student.exams.result') ? 'student.exams.result' : 'exams.result');

        return view($viewPath, compact('attempt'));
    }

    private function checkMcqAnswer($question, string $studentAnswer): bool
    {
        if ($question instanceof \App\Models\Question) {
            return $question->isCorrectAnswer($studentAnswer);
        }

        return false;
    }

    private function evaluateEssayRuleBased(
        string $studentAnswer,
        string $keyAnswer,
        ?string ...$keywordSources
    ): array {
        return \App\Models\Question::evaluateEssay(
            $studentAnswer,
            $keyAnswer,
            ...$keywordSources
        );
    }
}