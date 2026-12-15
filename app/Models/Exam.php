<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    public const CLASSES_MTS = [
        'Kelas 7',
        'Kelas 8',
        'Kelas 9',
    ];

    public const CLASSES_MA = [
        'Kelas 10',
        'Kelas 11',
        'Kelas 12',
    ];

    public static function getClassesByJenjang(?string $jenjang): array
    {
        $normalized = strtoupper(trim((string) $jenjang));
        if ($normalized === 'MTS') {
            return self::CLASSES_MTS;
        }
        if ($normalized === 'MA') {
            return self::CLASSES_MA;
        }
        return array_merge(self::CLASSES_MTS, self::CLASSES_MA);
    }

    public static function getAllClasses(): array
    {
        return array_merge(self::CLASSES_MTS, self::CLASSES_MA);
    }

    /**
     * Menyeragamkan nama kelas lama (mis. "Kelas 7B", "10 IPA", "X-A", "Kelas 12 IPS")
     * menjadi salah satu dari 6 kelas standar ("Kelas 7" s.d. "Kelas 12").
     */
    public static function normalizeClassName(?string $className): ?string
    {
        $raw = trim((string) $className);
        if ($raw === '') {
            return null;
        }

        if (in_array($raw, self::getAllClasses(), true)) {
            return $raw;
        }

        if (preg_match('/(?:^|\b|\s)12(?:\b|[a-z\s\-]|$)|(?:^|\b|\s)XII(?:\b|[a-z\s\-]|$)/i', $raw)) {
            return 'Kelas 12';
        }
        if (preg_match('/(?:^|\b|\s)11(?:\b|[a-z\s\-]|$)|(?:^|\b|\s)XI(?:\b|[a-z\s\-]|$)/i', $raw)) {
            return 'Kelas 11';
        }
        if (preg_match('/(?:^|\b|\s)10(?:\b|[a-z\s\-]|$)|(?:^|\b|\s)X(?:\b|[a-z\s\-]|$)/i', $raw)) {
            return 'Kelas 10';
        }
        if (preg_match('/(?:^|\b|\s)9(?:\b|[a-z\s\-]|$)|(?:^|\b|\s)IX(?:\b|[a-z\s\-]|$)/i', $raw)) {
            return 'Kelas 9';
        }
        if (preg_match('/(?:^|\b|\s)8(?:\b|[a-z\s\-]|$)|(?:^|\b|\s)VIII(?:\b|[a-z\s\-]|$)/i', $raw)) {
            return 'Kelas 8';
        }
        if (preg_match('/(?:^|\b|\s)7(?:\b|[a-z\s\-]|$)|(?:^|\b|\s)VII(?:\b|[a-z\s\-]|$)/i', $raw)) {
            return 'Kelas 7';
        }

        return $raw;
    }

    /**
     * Menyeragamkan dan menduplikasi array daftar kelas ke format 6 kelas standar.
     */
    public static function normalizeClassList(?array $classes): array
    {
        if (empty($classes)) {
            return [];
        }

        $normalized = [];
        foreach ($classes as $cls) {
            $mapped = self::normalizeClassName(is_string($cls) ? $cls : (string) $cls);
            if ($mapped !== null && $mapped !== '') {
                $normalized[] = $mapped;
            }
        }

        return array_values(array_unique($normalized));
    }

    protected $fillable = [
        'teacher_id',
        'title',
        'subject',
        'jenjang',
        'target_classes',
        'description',
        'starts_at',
        'ends_at',
        'waktu_mulai',
        'waktu_selesai',
        'duration_minutes',
        'is_active',
        'show_result',
        'token',
        'randomize_questions',
        'randomize_options',
    ];

    protected $casts = [
        'starts_at'           => 'datetime',
        'ends_at'             => 'datetime',
        'waktu_mulai'         => 'datetime',
        'waktu_selesai'       => 'datetime',
        'duration_minutes'    => 'integer',
        'is_active'           => 'boolean',
        'show_result'         => 'boolean',
        'target_classes'      => 'array',
        'randomize_questions' => 'boolean',
        'randomize_options'   => 'boolean',
    ];

    /**
     * Generate Token Ujian acak (5 karakter alfanumerik huruf besar tanpa karakter membingungkan).
     */
    public static function generateToken(): string
    {
        $pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';
        for ($i = 0; $i < 5; $i++) {
            $token .= $pool[random_int(0, strlen($pool) - 1)];
        }
        return $token;
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * Alias accessor & mutator waktu dalam Bahasa Indonesia (menghasilkan Carbon datetime)
     */
    public function getWaktuMulaiAttribute($value)
    {
        if ($value) {
            return $this->asDateTime($value);
        }
        return $this->starts_at;
    }

    public function setWaktuMulaiAttribute($value)
    {
        $this->attributes['starts_at'] = $value;
        if (array_key_exists('waktu_mulai', $this->attributes)) {
            $this->attributes['waktu_mulai'] = $value;
        }
    }

    public function getWaktuSelesaiAttribute($value)
    {
        if ($value) {
            return $this->asDateTime($value);
        }
        return $this->ends_at;
    }

    public function setWaktuSelesaiAttribute($value)
    {
        $this->attributes['ends_at'] = $value;
        if (array_key_exists('waktu_selesai', $this->attributes)) {
            $this->attributes['waktu_selesai'] = $value;
        }
    }

    /**
     * Cek apakah ujian belum dimulai (waktu saat ini < waktu_mulai)
     */
    public function isUpcoming(): bool
    {
        $start = $this->waktu_mulai ?? $this->starts_at;
        return $start !== null && now()->lt($start);
    }

    /**
     * Cek apakah waktu ujian sudah lewat/berakhir (waktu saat ini > waktu_selesai)
     */
    public function isEnded(): bool
    {
        $end = $this->waktu_selesai ?? $this->ends_at;
        return $end !== null && now()->gt($end);
    }

    /**
     * Cek apakah ujian sedang aktif dan terbuka untuk diakses oleh siswa
     */
    public function isOpen(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        $start = $this->waktu_mulai ?? $this->starts_at;
        $end = $this->waktu_selesai ?? $this->ends_at;

        if ($start !== null && $now->lt($start)) {
            return false;
        }

        if ($end !== null && $now->gt($end)) {
            return false;
        }

        return true;
    }

    /**
     * Label status ujian untuk tampilan UI
     */
    public function getStatusLabelAttribute(): string
    {
        if (!$this->is_active) {
            return 'Nonaktif';
        }

        if ($this->isUpcoming()) {
            return 'Mendatang / Belum Dimulai';
        }

        if ($this->isEnded()) {
            return 'Waktu Habis / Ditutup';
        }

        return 'Sedang Berlangsung';
    }

    /**
     * Scope untuk ujian aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope untuk ujian yang sedang terbuka sesuai waktu server saat ini
     */
    public function scopeOpenNow($query)
    {
        $now = now();
        return $query->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    /**
     * Scope untuk daftar ujian siswa yang aktif
     */
    public function scopeAvailableForStudent($query)
    {
        return $this->scopeOpenNow($query);
    }
}