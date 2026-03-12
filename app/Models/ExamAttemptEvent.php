<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttemptEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'attempt_id',
        'event_type',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class, 'attempt_id');
    }
}
