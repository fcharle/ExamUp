<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAssignment;

class ExamController extends Controller
{
    public function index()
    {
        $student      = auth()->user();
        $classroomIds = $student->classrooms()->pluck('classrooms.id');

        $assignments = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->with(['exam.subject', 'exam.questions', 'classroom'])
            ->get();

        $myAttempts = $student->attempts()
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->with('assignment.exam.questions')
            ->get()
            ->keyBy('assignment_id');

        $now = now();

        $inProgress = collect();
        $available  = collect();
        $upcoming   = collect();
        $done       = collect();
        $expired    = collect();

        foreach ($assignments as $assignment) {
            $attempt = $myAttempts->get($assignment->id);

            if ($attempt && $attempt->finished_at) {
                $done->push(compact('assignment', 'attempt'));
            } elseif ($attempt) {
                $inProgress->push(compact('assignment', 'attempt'));
            } elseif ($assignment->isAccessibleNow()) {
                $available->push(compact('assignment', 'attempt'));
            } else {
                $isUpcoming = match ($assignment->mode) {
                    'deadline'   => $assignment->available_from && $now < $assignment->available_from
                                    || (!$assignment->available_from && $assignment->deadline_at && $now < $assignment->deadline_at),
                    'supervised' => $assignment->starts_at && $now < $assignment->starts_at,
                    default      => false,
                };

                if ($isUpcoming) {
                    $upcoming->push(compact('assignment', 'attempt'));
                } else {
                    $expired->push(compact('assignment', 'attempt'));
                }
            }
        }

        // Sort upcoming by date asc
        $upcoming = $upcoming->sortBy(fn ($item) =>
            $item['assignment']->mode === 'supervised'
                ? $item['assignment']->starts_at
                : ($item['assignment']->available_from ?? $item['assignment']->deadline_at)
        )->values();

        // Sort done by finished_at desc
        $done = $done->sortByDesc(fn ($item) => $item['attempt']->finished_at)->values();

        return view('student.exams.index', compact('inProgress', 'available', 'upcoming', 'done', 'expired'));
    }

    public function show(ExamAssignment $assignment)
    {
        $student = auth()->user();

        $inClass = $student->classrooms()
            ->where('classrooms.id', $assignment->classroom_id)
            ->exists();

        abort_unless($inClass, 403);

        $assignment->load(['exam.questions', 'classroom']);

        $attempt = $student->attempts()
            ->where('assignment_id', $assignment->id)
            ->first();

        return view('student.exams.show', compact('assignment', 'attempt'));
    }
}
