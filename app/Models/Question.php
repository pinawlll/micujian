<?php

namespace App\Models;

use App\Services\RuleBasedEssayEvaluator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Question extends Model
{
    protected $fillable = [
        'exam_id',
        'type',
        'question',
        'question_text',
        'image',
        'options',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'option_e',
        'correct_answer',
        'keywords',
        'points',
        'essay_rubric',
        'accepted_variations',
        'order',
    ];

    /**
     * Otomatis mengonversi kolom JSON options menjadi Array PHP
     */
    protected $casts = [
        'options' => 'array',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class, 'question_id');
    }

    /**
     * Membersihkan prefix public/ atau storage/ pada path gambar soal.
     */
    public static function cleanImagePath(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        return ltrim((string) preg_replace('/^(public\/|storage\/)+/', '', trim($path)), '/');
    }

    /**
     * URL publik gambar pendukung soal jika ada.
     */
    public function getImageUrlAttribute(): ?string
    {
        $cleanPath = self::cleanImagePath($this->image);

        return $cleanPath ? asset('storage/' . $cleanPath) : null;
    }

    /**
     * Menghapus file gambar pendukung soal dari storage publik.
     */
    public function deleteImageFile(): void
    {
        $cleanPath = self::cleanImagePath($this->image);
        if ($cleanPath && Storage::disk('public')->exists($cleanPath)) {
            Storage::disk('public')->delete($cleanPath);
        }
    }

    /**
     * Memeriksa apakah jawaban siswa untuk soal pilihan ganda ini benar.
     * Mendukung jawaban berupa huruf opsi (A-E) maupun teks opsi.
     */
    public function isCorrectAnswer(?string $studentAnswer): bool
    {
        $normalize = static function ($value): string {
            return mb_strtoupper(trim((string) $value));
        };

        $student = $normalize($studentAnswer);
        $correct = $normalize($this->correct_answer ?? '');

        if ($student === '' || $correct === '') {
            return false;
        }

        if ($student === $correct) {
            return true;
        }

        $rawOptions = $this->options;
        if (is_string($rawOptions)) {
            $decoded = json_decode($rawOptions, true);
            $rawOptions = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($rawOptions)) {
            $rawOptions = [];
        }

        $options = [
            'A' => $rawOptions['A'] ?? $rawOptions['a'] ?? $rawOptions[0] ?? $this->option_a ?? '',
            'B' => $rawOptions['B'] ?? $rawOptions['b'] ?? $rawOptions[1] ?? $this->option_b ?? '',
            'C' => $rawOptions['C'] ?? $rawOptions['c'] ?? $rawOptions[2] ?? $this->option_c ?? '',
            'D' => $rawOptions['D'] ?? $rawOptions['d'] ?? $rawOptions[3] ?? $this->option_d ?? '',
            'E' => $rawOptions['E'] ?? $rawOptions['e'] ?? $rawOptions[4] ?? $this->option_e ?? '',
        ];

        if (isset($options[$correct])) {
            $correctText = $normalize($options[$correct]);
            if ($correctText !== '' && $student === $correctText) {
                return true;
            }
        }

        foreach ($options as $letter => $optionText) {
            $option = $normalize($optionText);
            if ($option !== '' && $student === $letter && $correct === $option) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah tipe soal adalah Essay / Essay Makna / Uraian.
     */
    public function isEssay(): bool
    {
        $type = mb_strtolower(trim((string)$this->type));
        return str_contains($type, 'essay') 
            || str_contains($type, 'esai') 
            || str_contains($type, 'uraian') 
            || str_contains($type, 'makna');
    }

    /**
     * Mem-parsing string kriteria kata kunci menjadi array kata kunci unik (lowercase).
     */
    public static function parseKeywords(?string ...$sources): array
    {
        return RuleBasedEssayEvaluator::parseKeywords(...$sources);
    }

    /**
     * Logika penilaian otomatis awal (auto-grading) untuk soal tipe ESSAY MAKNA berbasis kata kunci.
     */
    public static function evaluateEssay(
        ?string $studentAnswer,
        ?string $idealAnswer = '',
        ?string ...$keywordSources
    ): array {
        return (new RuleBasedEssayEvaluator())->evaluate(
            $studentAnswer,
            $idealAnswer,
            ...$keywordSources
        );
    }

    /**
     * Evaluasi otomatis jawaban essay untuk instance soal ini.
     */
    public function evaluateAnswer(string $studentAnswer): array
    {
        return self::evaluateEssay(
            $studentAnswer,
            $this->correct_answer ?? '',
            $this->essay_rubric ?? '',
            $this->keywords ?? ($this->attributes['keywords'] ?? ''),
            $this->accepted_variations ?? ($this->attributes['accepted_variations'] ?? '')
        );
    }
}