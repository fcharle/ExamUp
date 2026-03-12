<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
        'activation_token',
        'activated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'activated_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function avatarUrl(): ?string
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }
        return null;
    }

    public function initials(): string
    {
        $parts = explode(' ', trim($this->name));
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return strtoupper(substr($this->name, 0, 2));
    }

    public function exams()
    {
        return $this->hasMany(Exam::class, 'teacher_id');
    }

    public function questionBank()
    {
        return $this->hasMany(Question::class, 'teacher_id');
    }

    // Student: classrooms they belong to
    public function classrooms()
    {
        return $this->belongsToMany(Classroom::class, 'class_students', 'student_id', 'classroom_id')
                    ->withTimestamps();
    }

    // Teacher: classrooms they teach (via classroom_teachers)
    public function teacherClassrooms()
    {
        return $this->belongsToMany(Classroom::class, 'classroom_teachers', 'user_id', 'classroom_id')
                    ->withTimestamps();
    }

    // Teacher: subjects they teach (across all classrooms, via classroom_subjects)
    public function taughtSubjects()
    {
        return $this->belongsToMany(Subject::class, 'classroom_subjects', 'teacher_id', 'subject_id')
                    ->withPivot('classroom_id')
                    ->withTimestamps();
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class, 'student_id');
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isActivated(): bool
    {
        return $this->activated_at !== null || $this->role === 'admin';
    }

    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
                    ->withPivot('last_read_at')
                    ->withTimestamps();
    }

    /**
     * Total unread message count across all conversations (used for sidebar badge).
     */
    public function unreadMessagesCount(): int
    {
        return (int) DB::table('messages as m')
            ->join('conversation_participants as cp', 'cp.conversation_id', '=', 'm.conversation_id')
            ->where('cp.user_id', $this->id)
            ->where('m.user_id', '!=', $this->id)
            ->where(function ($q) {
                $q->whereNull('cp.last_read_at')
                  ->orWhereColumn('m.created_at', '>', 'cp.last_read_at');
            })
            ->count();
    }
}
