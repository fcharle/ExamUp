<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    protected $table = 'user_notifications';

    protected $fillable = [
        'user_id', 'type', 'title', 'body', 'link', 'level', 'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function levelIcon(): string
    {
        return match ($this->level) {
            'urgent'    => '🔴',
            'important' => '🟠',
            default     => '🔵',
        };
    }

    public function levelColor(): string
    {
        return match ($this->level) {
            'urgent'    => 'text-red-600',
            'important' => 'text-orange-500',
            default     => 'text-blue-500',
        };
    }
}
