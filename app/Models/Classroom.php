<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'teacher_id', 'school_year', 'starts_at', 'ends_at'];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at'   => 'date',
    ];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function teachers()
    {
        return $this->belongsToMany(User::class, 'classroom_teachers', 'classroom_id', 'user_id')
                    ->withTimestamps();
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'class_students', 'classroom_id', 'student_id')
                    ->withTimestamps();
    }

    public function assignments()
    {
        return $this->hasMany(ExamAssignment::class);
    }

    // Subjects taught in this classroom (with the assigned teacher in pivot)
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'classroom_subjects')
                    ->withPivot('teacher_id')
                    ->withTimestamps();
    }

    /**
     * Active = not archived (ends_at null or in the future, starts_at null or in the past).
     */
    public function scopeActive($query)
    {
        $today = now()->toDateString();
        return $query
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $today))
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $today));
    }

    /**
     * Archived = ends_at is in the past.
     */
    public function scopeArchived($query)
    {
        return $query->whereNotNull('ends_at')->where('ends_at', '<', now()->toDateString());
    }

    public function isActive(): bool
    {
        $today = now()->startOfDay();
        if ($this->ends_at && $this->ends_at->lt($today)) return false;
        if ($this->starts_at && $this->starts_at->gt($today)) return false;
        return true;
    }

    public function isArchived(): bool
    {
        return $this->ends_at !== null && $this->ends_at->lt(now()->startOfDay());
    }

    public function statusLabel(): string
    {
        if ($this->isArchived()) return 'Archivée';
        if ($this->starts_at && $this->starts_at->gt(now()->startOfDay())) return 'À venir';
        return 'Active';
    }
}
