<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id',
        'classroom_id',
        'mode',
        'available_from',
        'deadline_at',
        'starts_at',
        'ends_at',
        'duration_override',
    ];

    protected $casts = [
        'available_from' => 'datetime',
        'deadline_at'    => 'datetime',
        'starts_at'      => 'datetime',
        'ends_at'        => 'datetime',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function classroom()
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class, 'assignment_id');
    }

    public function effectiveDuration(): int
    {
        if ($this->mode === 'supervised' && $this->duration_override) {
            return $this->duration_override;
        }

        return $this->exam->duration;
    }

    public function isAccessibleNow(): bool
    {
        $now = now();

        return match ($this->mode) {
            'deadline' => (! $this->available_from || $now >= $this->available_from)
                         && (! $this->deadline_at || $now <= $this->deadline_at),

            'supervised' => $this->starts_at !== null
                            && $this->ends_at !== null
                            && $now >= $this->starts_at
                            && $now <= $this->ends_at,
        };
    }

    public function statusLabel(): string
    {
        $now = now();

        return match ($this->mode) {
            'deadline' => match (true) {
                $this->available_from && $now < $this->available_from => 'Pas encore disponible',
                $this->deadline_at && $now > $this->deadline_at       => 'Délai dépassé',
                default                                                 => 'Disponible',
            },
            'supervised' => match (true) {
                $this->starts_at && $now < $this->starts_at => 'Pas encore ouvert',
                $this->ends_at && $now > $this->ends_at     => 'Créneau terminé',
                default                                       => 'Créneau ouvert',
            },
        };
    }
}
