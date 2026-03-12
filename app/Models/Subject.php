<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'color'];

    // Classrooms that teach this subject
    public function classrooms()
    {
        return $this->belongsToMany(Classroom::class, 'classroom_subjects')
                    ->withPivot('teacher_id')
                    ->withTimestamps();
    }

    // Exams linked to this subject
    public function exams()
    {
        return $this->hasMany(Exam::class);
    }
}
