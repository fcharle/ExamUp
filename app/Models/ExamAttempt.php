<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'student_id',
        'question_order',
        'started_at',
        'finished_at',
        'score',
        'graded_at',
    ];

    protected $casts = [
        'question_order' => 'array',
        'started_at'     => 'datetime',
        'finished_at'    => 'datetime',
        'graded_at'      => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(ExamAssignment::class, 'assignment_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function studentAnswers()
    {
        return $this->hasMany(StudentAnswer::class, 'attempt_id');
    }

    public function events()
    {
        return $this->hasMany(ExamAttemptEvent::class, 'attempt_id');
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    public function isScoreVisible(): bool
    {
        return $this->graded_at !== null;
    }
}
