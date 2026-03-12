<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'duration',
        'question_count',
        'status',
        'teacher_id',
        'subject_id',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'exam_questions')->withTimestamps();
    }

    public function assignments()
    {
        return $this->hasMany(ExamAssignment::class);
    }

    public function classrooms()
    {
        return $this->belongsToMany(Classroom::class, 'exam_assignments');
    }

    public function totalPoints(): int
    {
        return $this->questions->sum('points');
    }
}
