<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    protected $fillable = ['type', 'name', 'group_type', 'classroom_id', 'subject_id'];

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
                    ->withPivot('last_read_at')
                    ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Number of unread messages for a given user.
     */
    public function unreadCountFor(User $user): int
    {
        $participant = $this->participants->firstWhere('id', $user->id);
        if (! $participant) {
            return 0;
        }

        $lastRead = $participant->pivot->last_read_at;

        return $this->hasMany(Message::class)
            ->where('user_id', '!=', $user->id)
            ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
            ->count();
    }

    /**
     * Display name from the perspective of the given user.
     */
    public function displayName(User $currentUser): string
    {
        if ($this->type === 'group') {
            return $this->name;
        }

        $other = $this->participants->firstWhere('id', '!=', $currentUser->id);

        return $other ? $other->name : 'Conversation';
    }

    /**
     * For private conversations: return the other participant.
     */
    public function otherUser(User $currentUser): ?User
    {
        if ($this->type !== 'private') {
            return null;
        }

        return $this->participants->firstWhere('id', '!=', $currentUser->id);
    }

    /**
     * Find an existing private conversation between two users.
     */
    public static function findPrivate(int $userId1, int $userId2): ?self
    {
        return static::where('type', 'private')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userId1))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userId2))
            ->first();
    }

    /**
     * Check whether user $from is allowed to start a private chat with user $to.
     */
    public static function canChat(User $from, User $to): bool
    {
        if ($from->id === $to->id) {
            return false;
        }

        // Admins can chat with anyone
        if ($from->isAdmin() || $to->isAdmin()) {
            return true;
        }

        // Teacher ↔ Teacher
        if ($from->isTeacher() && $to->isTeacher()) {
            return true;
        }

        // Teacher → Student: must share a classroom
        if ($from->isTeacher() && $to->isStudent()) {
            return Classroom::whereHas('teachers', fn ($q) => $q->where('users.id', $from->id))
                ->whereHas('students', fn ($q) => $q->where('users.id', $to->id))
                ->exists();
        }

        // Student → Teacher: must share a classroom
        if ($from->isStudent() && $to->isTeacher()) {
            return Classroom::whereHas('teachers', fn ($q) => $q->where('users.id', $to->id))
                ->whereHas('students', fn ($q) => $q->where('users.id', $from->id))
                ->exists();
        }

        // Student ↔ Student: must share at least one classroom
        if ($from->isStudent() && $to->isStudent()) {
            $fromClassroomIds = DB::table('class_students')
                ->where('student_id', $from->id)
                ->pluck('classroom_id');

            return DB::table('class_students')
                ->where('student_id', $to->id)
                ->whereIn('classroom_id', $fromClassroomIds)
                ->exists();
        }

        return false;
    }
}
