<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Answer extends Model
{
    use HasFactory;

    protected $table = 'answers';

    protected $fillable = [
        'exam_attempt_id',
        'question_id',
        'answer',
        'points_awarded',
    ];

    /**
     * Accessor agar kode yang memanggil $answer->answer_text atau $answer->student_answer
     * tetap mendapatkan isi kolom 'answer' dengan aman.
     */
    public function getAnswerTextAttribute()
    {
        return $this->attributes['answer'] ?? null;
    }

    public function getStudentAnswerAttribute()
    {
        return $this->attributes['answer'] ?? null;
    }

    /**
     * Mutator agar jika ada kode yang mengisi answer_text / student_answer,
     * otomatis tersimpan ke kolom 'answer'.
     */
    public function setAnswerTextAttribute($value)
    {
        $this->attributes['answer'] = $value;
    }

    public function setStudentAnswerAttribute($value)
    {
        $this->attributes['answer'] = $value;
    }

    public function getScoreAttribute()
    {
        return $this->attributes['points_awarded'] ?? 0;
    }

    public function setScoreAttribute($value)
    {
        $this->attributes['points_awarded'] = $value;
    }

    /**
     * Relasi ke model Question
     */
    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id');
    }

    /**
     * Relasi ke model ExamAttempt
     */
    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}