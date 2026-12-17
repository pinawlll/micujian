<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Field yang boleh diisi secara mass assignment.
     */
    protected $fillable = [
        'name',
        'username',
        'nip',
        'nis',
        'participant_number',
        'jenjang',
        'kelas',
        'graduation_year',
        'taught_classes',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'email',
        'role',
        'password',
        'plain_password',
        'profile_photo',
        'avatar',
    ];

    /**
     * Format gabungan Tempat, Tanggal Lahir (Contoh: "Samarinda, 7 Agustus 2013").
     */
    public function getTempatTanggalLahirAttribute(): string
    {
        if (!empty($this->tempat_lahir) && !empty($this->tanggal_lahir)) {
            $tgl = \Carbon\Carbon::parse($this->tanggal_lahir)->locale('id')->translatedFormat('d F Y');
            return "{$this->tempat_lahir}, {$tgl}";
        }
        if (!empty($this->tanggal_lahir)) {
            return \Carbon\Carbon::parse($this->tanggal_lahir)->locale('id')->translatedFormat('d F Y');
        }
        if (!empty($this->tempat_lahir)) {
            return (string) $this->tempat_lahir;
        }
        return '-';
    }

    /**
     * Accessor avatar (membersihkan prefix public/ atau storage/ jika ada).
     */
    public function getAvatarAttribute($value): ?string
    {
        $raw = (!empty($value) && trim((string)$value) !== '') 
            ? $value 
            : ($this->attributes['profile_photo'] ?? null);

        if ($raw && trim((string)$raw) !== '') {
            return ltrim(preg_replace('/^(public\/|storage\/)+/', '', trim((string)$raw)), '/');
        }
        return null;
    }

    /**
     * Accessor profile_photo (alias sinkron dengan getAvatarAttribute).
     */
    public function getProfilePhotoAttribute($value): ?string
    {
        return $this->getAvatarAttribute($value);
    }

    /**
     * Mutator avatar (membersihkan prefix sebelum disimpan).
     */
    public function setAvatarAttribute($value): void
    {
        $this->attributes['avatar'] = $value ? ltrim(preg_replace('/^(public\/|storage\/)+/', '', $value), '/') : null;
    }

    /**
     * Mutator profile_photo (membersihkan prefix sebelum disimpan).
     */
    public function setProfilePhotoAttribute($value): void
    {
        $this->attributes['profile_photo'] = $value ? ltrim(preg_replace('/^(public\/|storage\/)+/', '', $value), '/') : null;
    }

    /**
     * URL Foto / Avatar Pengguna (dengan asset storage URL).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        $path = $this->avatar;
        if ($path) {
            $cleanPath = ltrim(preg_replace('/^(public\/|storage\/)+/', '', $path), '/');
            return asset('storage/' . $cleanPath);
        }
        return null;
    }

    /**
     * URL Foto Profil Pengguna (alias getAvatarUrlAttribute).
     */
    public function getProfilePhotoUrlAttribute(): ?string
    {
        return $this->getAvatarUrlAttribute();
    }

    /**
     * Field yang disembunyikan ketika data user diubah menjadi array/JSON.
     */
    protected $hidden = [
        'password',
        'plain_password',
        'remember_token',
    ];

    /**
     * Casting data.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'taught_classes' => 'array',
            'tanggal_lahir' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if ($user->role === 'siswa' && empty($user->participant_number)) {
                $user->participant_number = self::generateNextParticipantNumber();
            }
        });

        static::updating(function (User $user) {
            if ($user->role === 'siswa' && empty($user->participant_number)) {
                $user->participant_number = self::generateNextParticipantNumber();
            }
        });
    }

    public static function generateNextParticipantNumber(): string
    {
        return DB::transaction(function () {
            $maxExisting = 0;
            if (Schema::hasColumn('users', 'participant_number')) {
                $numbers = DB::table('users')
                    ->whereNotNull('participant_number')
                    ->pluck('participant_number');

                foreach ($numbers as $num) {
                    if (preg_match('/^MIC-(\d+)$/', (string) $num, $m)) {
                        $maxExisting = max($maxExisting, (int) $m[1]);
                    }
                }
            }

            $storedSeq = 0;
            $hasSettings = Schema::hasTable('institution_settings');
            if ($hasSettings) {
                $row = DB::table('institution_settings')
                    ->where('key', 'participant_number_last_seq')
                    ->lockForUpdate()
                    ->first();

                $storedSeq = $row ? (int) $row->value : 0;
            }

            $nextSeq = max($storedSeq, $maxExisting) + 1;

            if ($hasSettings) {
                DB::table('institution_settings')->updateOrInsert(
                    ['key' => 'participant_number_last_seq'],
                    ['value' => (string) $nextSeq, 'updated_at' => now()]
                );
            }

            return 'MIC-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        });
    }
}