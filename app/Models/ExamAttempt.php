<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

        // Logika otomatis bawaan sistem: "Perlu Review" jika ada pelanggaran tab, atau "Sah / Valid" jika 0 pelanggaran
        $violations = (int) ($this->violation_count ?? $this->tab_switches_count ?? 0);
        if ($violations > 0) {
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
     * Hitung dan simpan Nilai Akhir Ujian (Single Source of Truth):
     * - Nilai PG (0 - 100)
     * - Nilai Essay (0 - 100)
     * - Jika ada PG & Essay: (mcq_score + essay_score) / 2 (bobot seimbang 50:50)
     * - Jika hanya PG: mcq_score
     * - Jika hanya Essay: essay_score
     *
     * @param bool $save Apakah nilai langsung disimpan permanen ke database
     * @return array [score, mcq_score, essay_score]
     */
    public function recalculateScore(bool $save = true): array
    {
        $this->loadMissing(['exam.questions']);
        $questions = $this->exam->questions ?? collect();
        $answersCollection = $this->answers()->get();
        $answersMap = $answersCollection->keyBy(function ($item) {
            return (int) $item->question_id;
        });

        // Dekode feedback lama jika ada
        $feedbacks = $this->feedback;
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

        $mcqEarned = 0;
        $mcqMax = 0;
        $essayEarned = 0;
        $essayMax = 0;

        foreach ($questions as $question) {
            $qId = (int) $question->id;
            $qType = strtolower(trim((string)$question->type));
            $isEssay = (str_contains($qType, 'essay') || str_contains($qType, 'uraian') || str_contains($qType, 'esai') || str_contains($qType, 'makna'));

            $ansRec = $answersMap->get($qId);
            $studentAns = $ansRec->answer ?? ($feedbacks[$qId]['student_answer'] ?? ($feedbacks[(string)$qId]['student_answer'] ?? ''));

            if ($isEssay) {
                $essayMax += 2;
                if ($ansRec && $ansRec->points_awarded !== null) {
                    $pts = (float) $ansRec->points_awarded;
                } elseif (isset($feedbacks[$qId]['earned_points'])) {
                    $pts = (float) $feedbacks[$qId]['earned_points'];
                } elseif (isset($feedbacks[(string)$qId]['earned_points'])) {
                    $pts = (float) $feedbacks[(string)$qId]['earned_points'];
                } elseif (isset($feedbacks[$qId]['score'])) {
                    $pts = round(((float)$feedbacks[$qId]['score'] / 100) * 2, 2);
                } elseif (isset($feedbacks[(string)$qId]['score'])) {
                    $pts = round(((float)$feedbacks[(string)$qId]['score'] / 100) * 2, 2);
                } else {
                    $eval = $question->evaluateAnswer((string)$studentAns);
                    $pts = (float) ($eval['earned_points'] ?? 0);
                }
                $essayEarned += $pts;
            } else {
                $mcqMax += 1;
                $normStudent = mb_strtoupper(trim((string)$studentAns));
                $normCorrect = mb_strtoupper(trim((string)$question->correct_answer));
                if ($normStudent !== '' && $normStudent === $normCorrect) {
                    $mcqEarned += 1;
                }
            }
        }

        $mcqScore = $mcqMax > 0 ? (int) round(($mcqEarned / $mcqMax) * 100) : 0;
        $essayScore = $essayMax > 0 ? (int) round(($essayEarned / $essayMax) * 100) : 0;

        if ($mcqMax > 0 && $essayMax > 0) {
            $finalScore = (int) round(($mcqScore + $essayScore) / 2);
        } elseif ($mcqMax > 0) {
            $finalScore = $mcqScore;
        } else {
            $finalScore = $essayScore;
        }

        $result = [
            'score'       => $finalScore,
            'mcq_score'   => $mcqScore,
            'essay_score' => $essayScore,
        ];

        if ($save) {
            $updatePayload = [
                'score'       => $finalScore,
                'mcq_score'   => $mcqScore,
                'essay_score' => $essayScore,
            ];
            $this->update($updatePayload);
            $this->score = $finalScore;
            $this->mcq_score = $mcqScore;
            $this->essay_score = $essayScore;
        }

        return $result;
    }
}