<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MessagingController extends Controller
{
    /**
     * Redirect to first conversation, or show empty state.
     */
    public function index()
    {
        $user = auth()->user();
        $conversations = $this->loadConversations($user);

        $first = $conversations->first();
        if ($first) {
            return redirect()->route('messages.show', $first);
        }

        $layout = $this->layout($user);
        return view('messaging.index', compact('conversations', 'layout'));
    }

    /**
     * Show a specific conversation.
     */
    public function show(Conversation $conversation)
    {
        $user = auth()->user();

        abort_unless(
            $conversation->participants()->where('user_id', $user->id)->exists(),
            403
        );

        // Mark all messages in this conversation as read for the current user
        $conversation->participants()->updateExistingPivot($user->id, [
            'last_read_at' => now(),
        ]);

        $messages      = $conversation->messages()->with('sender')->oldest()->get();
        $conversations = $this->loadConversations($user);
        $layout        = $this->layout($user);

        return view('messaging.index', compact('conversation', 'conversations', 'messages', 'layout'));
    }

    /**
     * Show the "new conversation" contact picker.
     */
    public function create()
    {
        $user     = auth()->user();
        $contacts = $this->availableContacts($user);
        $layout   = $this->layout($user);

        return view('messaging.new', compact('contacts', 'layout'));
    }

    /**
     * Find or create a private conversation with another user.
     */
    public function storePrivate(Request $request)
    {
        $validated = $request->validate(['user_id' => 'required|exists:users,id']);

        $user      = auth()->user();
        $recipient = User::findOrFail($validated['user_id']);

        abort_unless(Conversation::canChat($user, $recipient), 403);

        $conversation = Conversation::findPrivate($user->id, $recipient->id);

        if (! $conversation) {
            $conversation = Conversation::create(['type' => 'private']);
            $conversation->participants()->attach([$user->id, $recipient->id]);
        }

        return redirect()->route('messages.show', $conversation);
    }

    /**
     * Post a message to a conversation.
     */
    public function sendMessage(Request $request, Conversation $conversation)
    {
        $user = auth()->user();

        abort_unless(
            $conversation->participants()->where('user_id', $user->id)->exists(),
            403
        );

        $validated = $request->validate(['body' => 'required|string|max:5000']);

        Message::create([
            'conversation_id' => $conversation->id,
            'user_id'         => $user->id,
            'body'            => $validated['body'],
        ]);

        // Mark sender as having read the conversation
        $conversation->participants()->updateExistingPivot($user->id, [
            'last_read_at' => now(),
        ]);

        // Notify other participants
        $others = $conversation->participants()->where('user_id', '!=', $user->id)->get();
        foreach ($others as $participant) {
            UserNotification::create([
                'user_id' => $participant->id,
                'type'    => 'new_message',
                'title'   => 'Nouveau message de ' . $user->name,
                'body'    => Str::limit($validated['body'], 100),
                'link'    => route('messages.show', $conversation),
                'level'   => 'info',
            ]);
        }

        return redirect()->route('messages.show', $conversation);
    }

    /**
     * JSON endpoint: total unread message count for the authenticated user.
     */
    public function unreadCount()
    {
        return response()->json(['count' => self::countUnread(auth()->user())]);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────────

    /**
     * Load all conversations for a user, sorted by most recent message.
     */
    private function loadConversations(User $user): \Illuminate\Support\Collection
    {
        return Conversation::whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with([
                'participants',
                'lastMessage.sender',
                'classroom',
                'subject',
            ])
            ->get()
            ->sortByDesc(fn ($c) => $c->lastMessage?->created_at ?? $c->created_at)
            ->values();
    }

    /**
     * Return all users that the given user is allowed to message privately.
     * Grouped by role/classroom for display.
     */
    private function availableContacts(User $user): array
    {
        if ($user->isAdmin()) {
            $teachers = User::where('role', 'teacher')->orderBy('name')->get();
            $students = User::where('role', 'student')->orderBy('name')->get();
            return [
                ['label' => 'Professeurs', 'users' => $teachers],
                ['label' => 'Étudiants',   'users' => $students],
            ];
        }

        if ($user->isTeacher()) {
            $otherTeachers = User::where('role', 'teacher')
                ->where('id', '!=', $user->id)
                ->orderBy('name')
                ->get();

            $students = User::where('role', 'student')
                ->whereIn('id', function ($q) use ($user) {
                    $q->select('cs.student_id')
                      ->from('class_students as cs')
                      ->join('classroom_teachers as ct', 'ct.classroom_id', 'cs.classroom_id')
                      ->where('ct.user_id', $user->id);
                })
                ->orderBy('name')
                ->get();

            return [
                ['label' => 'Collègues',    'users' => $otherTeachers],
                ['label' => 'Mes élèves',   'users' => $students],
            ];
        }

        // Student
        $classroomIds = DB::table('class_students')
            ->where('student_id', $user->id)
            ->pluck('classroom_id');

        $teachers = User::where('role', 'teacher')
            ->whereIn('id', function ($q) use ($classroomIds) {
                $q->select('user_id')
                  ->from('classroom_teachers')
                  ->whereIn('classroom_id', $classroomIds);
            })
            ->orderBy('name')
            ->get();

        $classmates = User::where('role', 'student')
            ->where('id', '!=', $user->id)
            ->whereIn('id', function ($q) use ($classroomIds) {
                $q->select('student_id')
                  ->from('class_students')
                  ->whereIn('classroom_id', $classroomIds);
            })
            ->orderBy('name')
            ->get();

        return [
            ['label' => 'Mes professeurs', 'users' => $teachers],
            ['label' => 'Mes camarades',   'users' => $classmates],
        ];
    }

    /**
     * Total unread message count for a user (used in the sidebar badge).
     */
    public static function countUnread(User $user): int
    {
        return (int) DB::table('messages as m')
            ->join('conversation_participants as cp', 'cp.conversation_id', '=', 'm.conversation_id')
            ->where('cp.user_id', $user->id)
            ->where('m.user_id', '!=', $user->id)
            ->where(function ($q) {
                $q->whereNull('cp.last_read_at')
                  ->orWhereColumn('m.created_at', '>', 'cp.last_read_at');
            })
            ->count();
    }

    private function layout(User $user): string
    {
        return match ($user->role) {
            'admin'   => 'layouts.admin',
            'teacher' => 'layouts.teacher',
            default   => 'layouts.student',
        };
    }
}
