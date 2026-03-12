<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningTip extends Model
{
    protected $fillable = [
        'teacher_id', 'student_id', 'subject_id',
        'title', 'description', 'priority', 'student_status',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            'high'   => 'Haute',
            'medium' => 'Moyenne',
            'low'    => 'Faible',
            default  => $this->priority,
        };
    }

    public function studentStatusLabel(): string
    {
        return match ($this->student_status) {
            'unread'      => 'Non lu',
            'read'        => 'Lu',
            'in_progress' => 'En cours',
            'done'        => 'Terminé',
            default       => $this->student_status,
        };
    }
}
