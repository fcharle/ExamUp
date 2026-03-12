<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\LearningTip;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class SubjectController extends Controller
{
    public function index()
    {
        $student    = auth()->user();
        $classrooms = $student->classrooms()->with([
            'subjects' => fn ($q) => $q->orderBy('name'),
        ])->get();

        return view('student.subjects.index', compact('classrooms'));
    }

    public function show(Subject $subject)
    {
        $student      = auth()->user();
        $classroomIds = $student->classrooms()->pluck('classrooms.id');

        $hasAccess = DB::table('classroom_subjects')
            ->whereIn('classroom_id', $classroomIds)
            ->where('subject_id', $subject->id)
            ->exists();

        // Also grant access if the student has a tip for this subject
        if (!$hasAccess) {
            $hasAccess = LearningTip::where('student_id', $student->id)
                ->where('subject_id', $subject->id)
                ->exists();
        }

        abort_unless($hasAccess, 403);

        $pivot = DB::table('classroom_subjects')
            ->whereIn('classroom_id', $classroomIds)
            ->where('subject_id', $subject->id)
            ->first();

        $teacher = $pivot?->teacher_id ? \App\Models\User::find($pivot->teacher_id) : null;

        // Finished attempts for this subject
        $attempts = ExamAttempt::where('student_id', $student->id)
            ->whereNotNull('finished_at')
            ->whereHas('assignment', fn ($q) =>
                $q->whereHas('exam', fn ($eq) => $eq->where('subject_id', $subject->id))
            )
            ->with(['assignment.exam.questions', 'assignment.classroom', 'studentAnswers.question'])
            ->latest('finished_at')
            ->get()
            ->map(function ($attempt) {
                $total = $attempt->assignment->exam->questions->sum('points');
                $attempt->grade       = $total > 0 ? round(($attempt->score / $total) * 20, 1) : 0;
                $attempt->totalPoints = $total;
                $attempt->hasPending  = $attempt->studentAnswers
                    ->whereNull('score')
                    ->filter(fn ($a) => in_array($a->question?->type, ['text', 'code']))
                    ->isNotEmpty();
                return $attempt;
            });

        $average = $attempts->isNotEmpty()
            ? round($attempts->avg('grade'), 1)
            : null;

        // Learning tips for this student in this subject
        $tips = LearningTip::where('student_id', $student->id)
            ->where(fn ($q) => $q->where('subject_id', $subject->id)->orWhereNull('subject_id'))
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")
            ->orderBy('created_at', 'desc')
            ->get();

        return view('student.subjects.show', compact('subject', 'teacher', 'attempts', 'average', 'tips'));
    }
}
