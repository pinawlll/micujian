<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $fillable = [
        'exam_id',
        'student_id',
        'started_at',
        'submitted_at',
        'completed_at',
        'score',
        'mcq_score',
        'essay_score',
        'status',
        'violation_count',
        'tab_switches_count',
        'activity_log',
        'question_order',
        'option_order',
        'feedback',
        'needs_manual_review',
        'teacher_status',
        'teacher_note',
    ];

    protected $casts = [
        'started_at'         => 'datetime',
        'submitted_at'       => 'datetime',
        'completed_at'       => 'datetime',
        'violation_count'    => 'integer',
        'tab_switches_count' => 'integer',
        'activity_log'       => 'array',
        'question_order'     => 'array',
        'option_order'       => 'array',
    ];

    /**
     * Accessor untuk jumlah pelanggaran (sinkron dengan tab_switches_count jika ada data lama)
     */
    public function getViolationCountAttribute($value)
    {
        return $value ?? ($this->attributes['tab_switches_count'] ?? 0);
    }

    /**
     * Relasi ke seluruh jawaban (Answer) siswa pada attempt ini.
     */
    public function answers()
    {
        return $this->hasMany(Answer::class, 'exam_attempt_id');
    }

    /**
     * Relasi ke data siswa.
     */
    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Alias untuk relasi user / siswa.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Relasi ke ujian.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class, 'exam_id');
    }

    /**
     * Relasi ke permintaan lanjutkan ujian (jika ada).
     */
    public function resume_request()
    {
        return $this->hasOne(ExamResumeRequest::class, 'student_id', 'student_id')
            ->where('exam_id', $this->exam_id);
    }

    /**
     * Accessor untuk Nilai Akhir (alias dari kolom score).
     */
    public function getFinalScoreAttribute()
    {
        return $this->score ?? 0;
    }

    /**
     * Label status final evaluasi (keputusan guru atau kalkulasi otomatis sistem).
     */
    public function getFinalStatusLabelAttribute(): string
    {
        if (!empty($this->teacher_status) && trim((string)$this->teacher_status) !== '') {
            return trim((string)$this->teacher_status);
        }

        // Status otomatis sistem:
        // 1. Ada pelanggaran atau sesi diblokir -> Perlu Review
        // 2. Masih ada jawaban esai yang menunggu pemeriksaan guru -> Perlu Review
        // 3. Semua pemeriksaan selesai dan tidak ada pelanggaran -> Sah / Valid
        $violations = (int) ($this->violation_count ?? $this->tab_switches_count ?? 0);
        if ($violations > 0 || $this->status === 'blocked') {
            return 'Perlu Review';
        }

        if ((bool) ($this->needs_manual_review ?? false)) {
            return 'Perlu Review';
        }

        return 'Sah / Valid';
    }

    /**
     * Badge CSS class untuk status final.
     */
    public function getFinalStatusBadgeClassAttribute(): string
    {
        $status = $this->final_status_label;

        return match ($status) {
            'Sah / Valid', 'Valid / Selesai', 'Selesai' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'Perlu Review', 'Perlu Periksa'            => 'bg-amber-100 text-amber-800 border-amber-200',
            'Remedial / Ujian Ulang'                   => 'bg-blue-100 text-blue-800 border-blue-200',
            'Diskualifikasi'                           => 'bg-rose-100 text-rose-800 border-rose-200',
            default                                    => 'bg-slate-100 text-slate-800 border-slate-200',
        };
    }

    /**
     * Icon FontAwesome untuk status final.
     */
    public function getFinalStatusIconAttribute(): string
    {
        $status = $this->final_status_label;

        return match ($status) {
            'Sah / Valid', 'Valid / Selesai', 'Selesai' => 'fa-circle-check text-emerald-600',
            'Perlu Review', 'Perlu Periksa'            => 'fa-triangle-exclamation text-amber-600',
            'Remedial / Ujian Ulang'                   => 'fa-rotate-right text-blue-600',
            'Diskualifikasi'                           => 'fa-ban text-rose-600',
            default                                    => 'fa-circle-info text-slate-600',
        };
    }

    /**
     * Memeriksa apakah tipe soal adalah essay/uraian/esai/makna.
     */
    public static function isEssayType(?string $type): bool
    {
        $normalized = mb_strtolower(trim((string) $type));

        return str_contains($normalized, 'essay')
            || str_contains($normalized, 'uraian')
            || str_contains($normalized, 'esai')
            || str_contains($normalized, 'makna');
    }

    /**
     * Bobot poin untuk setiap butir soal berdasarkan jumlah seluruh soal (PG + esai).
     * Contoh: 20 PG + 5 esai = 25 soal -> setiap soal bernilai 4 poin.
     */
    public function getQuestionWeightAttribute(): float
    {
        $totalQuestions = $this->exam?->questions?->count() ?? 0;

        return $totalQuestions > 0 ? 100 / $totalQuestions : 0.0;
    }

    /**
     * Kontribusi nilai PG terhadap nilai akhir (skala 0-100).
     */
    public function getMcqContributionAttribute(): float
    {
        $questions = $this->exam?->questions;
        if (!$questions || $questions->isEmpty()) {
            return 0.0;
        }

        $total = $questions->count();
        $mcqMax = $questions->filter(fn ($q) => !self::isEssayType($q->type))->count();

        return round(((float) ($this->mcq_score ?? 0)) * $mcqMax / $total, 2);
    }

    /**
     * Kontribusi nilai esai terhadap nilai akhir (skala 0-100).
     */
    public function getEssayContributionAttribute(): float
    {
        $questions = $this->exam?->questions;
        if (!$questions || $questions->isEmpty()) {
            return 0.0;
        }

        $total = $questions->count();
        $essayMax = $questions->filter(fn ($q) => self::isEssayType($q->type))->count();

        return round(((float) ($this->essay_score ?? 0)) * $essayMax / $total, 2);
    }

    /**
     * Dekode feedback attempt menjadi array PHP yang aman.
     */
    protected function decodeFeedbackArray(): array
    {
        $feedbacks = $this->feedback;
        while (is_string($feedbacks)) {
            $decoded = json_decode($feedbacks, true);
            if ($decoded === null && $feedbacks !== 'null') {
                break;
            }
            $feedbacks = $decoded;
        }

        return is_array($feedbacks) ? $feedbacks : [];
    }

    /**
     * Apakah nilai essay sudah ditetapkan/dikoreksi oleh guru?
     */
    protected function isEssayReviewed(array $feedback): bool
    {
        return !empty($feedback['is_manual_override'])
            || !empty($feedback['manual_override'])
            || !empty($feedback['reviewed_at']);
    }

    /**
     * Menentukan persentase nilai essay (0-100) dan status perlu review.
     *
     * @return array{percent: float, needs_review: bool}
     */
    protected function resolveEssayState($question, $ansRec, array $feedback, string $studentAns): array
    {
        // Nilai yang sudah di-override/direview guru bersifat final.
        if ($this->isEssayReviewed($feedback)) {
            if (isset($feedback['score']) && is_numeric($feedback['score'])) {
                $percent = (float) $feedback['score'];
            } elseif (isset($feedback['earned_points']) && is_numeric($feedback['earned_points'])) {
                $percent = ((float) $feedback['earned_points'] / 2) * 100;
            } elseif ($ansRec && $ansRec->points_awarded !== null) {
                $percent = ((float) $ansRec->points_awarded / 2) * 100;
            } else {
                $percent = 0.0;
            }

            return [
                'percent'      => max(0, min(100, $percent)),
                'needs_review' => false,
            ];
        }

        // Esai kosong bernilai 0 dan tidak memerlukan pemeriksaan guru.
        if (trim($studentAns) === '') {
            return [
                'percent'      => 0.0,
                'needs_review' => false,
            ];
        }

        $eval = $question->evaluateAnswer($studentAns);

        return [
            'percent'      => max(0, min(100, (float) ($eval['score'] ?? 0))),
            'needs_review' => (bool) ($eval['needs_review'] ?? false),
        ];
    }

    /**
     * Daftar ID soal esai yang masih menunggu pemeriksaan guru pada attempt ini.
     *
     * @return array<int, int>
     */
    public function pendingEssayReviewIds(): array
    {
        $this->loadMissing(['exam.questions']);
        $questions = $this->exam->questions ?? collect();
        $answersMap = $this->answers()->get()->keyBy(fn ($item) => (int) $item->question_id);
        $feedbacks = $this->decodeFeedbackArray();

        $pending = [];
        foreach ($questions as $question) {
            if (!self::isEssayType($question->type)) {
                continue;
            }

            $qId = (int) $question->id;
            $ansRec = $answersMap->get($qId);
            $feedback = $feedbacks[$qId] ?? ($feedbacks[(string) $qId] ?? []);
            if (!is_array($feedback)) {
                $feedback = [];
            }

            $studentAns = $ansRec->answer ?? ($feedback['student_answer'] ?? '');
            $state = $this->resolveEssayState($question, $ansRec, $feedback, (string) $studentAns);

            if ($state['needs_review']) {
                $pending[] = $qId;
            }
        }

        return $pending;
    }

    /**
     * Hitung dan simpan Nilai Akhir Ujian (Single Source of Truth):
     * - N = jumlah seluruh soal (PG + esai)
     * - w = 100 / N (bobot sama untuk setiap soal)
     * - PG benar = w, PG salah/kosong = 0
     * - Esai = (persentase esai / 100) x w
     * - Nilai akhir = round(total seluruh poin, 2)
     * - mcq_score & essay_score tetap persentase kategori (0-100)
     *
     * @param bool $save Apakah nilai langsung disimpan permanen ke database
     * @return array [score, mcq_score, essay_score, needs_manual_review]
     */
    public function recalculateScore(bool $save = true): array
    {
        $this->loadMissing(['exam.questions']);
        $questions = $this->exam->questions ?? collect();
        $answersCollection = $this->answers()->get();
        $answersMap = $answersCollection->keyBy(function ($item) {
            return (int) $item->question_id;
        });
        $feedbacks = $this->decodeFeedbackArray();

        $totalQuestions = $questions->count();
        $weight = $totalQuestions > 0 ? 100 / $totalQuestions : 0.0;

        $mcqCorrect = 0;
        $mcqMax = 0;
        $essayPercentSum = 0.0;
        $essayMax = 0;
        $mcqContribution = 0.0;
        $essayContribution = 0.0;
        $needsManualReview = false;

        foreach ($questions as $question) {
            $qId = (int) $question->id;
            $ansRec = $answersMap->get($qId);
            $feedback = $feedbacks[$qId] ?? ($feedbacks[(string) $qId] ?? []);
            if (!is_array($feedback)) {
                $feedback = [];
            }

            $studentAns = $ansRec->answer ?? ($feedback['student_answer'] ?? '');

            if (self::isEssayType($question->type)) {
                $essayMax++;
                $state = $this->resolveEssayState($question, $ansRec, $feedback, (string) $studentAns);
                $essayPercentSum += $state['percent'];
                $essayContribution += ($state['percent'] / 100) * $weight;
                if ($state['needs_review']) {
                    $needsManualReview = true;
                }
            } else {
                $mcqMax++;
                if (trim((string) $studentAns) !== '' && $question->isCorrectAnswer((string) $studentAns)) {
                    $mcqCorrect++;
                    $mcqContribution += $weight;
                }
            }
        }

        $mcqScore = $mcqMax > 0 ? (int) round(($mcqCorrect / $mcqMax) * 100) : 0;
        $essayScore = $essayMax > 0 ? (int) round($essayPercentSum / $essayMax) : 0;
        $finalScore = round(max(0, min(100, $mcqContribution + $essayContribution)), 2);

        $result = [
            'score'               => $finalScore,
            'mcq_score'           => $mcqScore,
            'essay_score'         => $essayScore,
            'needs_manual_review' => $needsManualReview,
        ];

        if ($save) {
            $updatePayload = [
                'score'       => $finalScore,
                'mcq_score'   => $mcqScore,
                'essay_score' => $essayScore,
            ];

            if (Schema::hasColumn('exam_attempts', 'needs_manual_review')) {
                $updatePayload['needs_manual_review'] = $needsManualReview;
            }

            $this->update($updatePayload);
            $this->score = $finalScore;
            $this->mcq_score = $mcqScore;
            $this->essay_score = $essayScore;
            if (Schema::hasColumn('exam_attempts', 'needs_manual_review')) {
                $this->needs_manual_review = $needsManualReview;
            }
        }

        return $result;
    }
}