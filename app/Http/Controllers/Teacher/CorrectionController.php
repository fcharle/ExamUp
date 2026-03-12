<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ExamAssignment;
use App\Models\Subject;
use Illuminate\Http\Request;

class CorrectionController extends Controller
{
    /**
     * Corrections en attente — groupées par classe puis par examen.
     */
    public function index()
    {
        $teacherId = auth()->id();

        $assignments = ExamAssignment::whereHas('exam', fn ($q) => $q->where('teacher_id', $teacherId))
            ->with([
                'exam.subject',
                'classroom',
                'attempts' => fn ($q) => $q->whereNotNull('finished_at'),
            ])
            ->get()
            ->filter(fn ($a) => $a->attempts->whereNull('graded_at')->count() > 0)
            ->values();

        // Attach computed stats
        foreach ($assignments as $assignment) {
            $assignment->total_finished = $assignment->attempts->count();
            $assignment->total_graded   = $assignment->attempts->whereNotNull('graded_at')->count();
            $assignment->total_pending  = $assignment->total_finished - $assignment->total_graded;
        }

        // Group by classroom
        $grouped = $assignments->groupBy('classroom_id');

        return view('teacher.corrections.index', compact('grouped'));
    }

    /**
     * Historique — examens entièrement corrigés.
     */
    public function history(Request $request)
    {
        $teacherId = auth()->id();

        $query = ExamAssignment::whereHas('exam', fn ($q) => $q->where('teacher_id', $teacherId))
            ->whereHas('attempts', fn ($q) => $q->whereNotNull('finished_at'))
            ->whereDoesntHave('attempts', fn ($q) => $q->whereNotNull('finished_at')->whereNull('graded_at'))
            ->with([
                'exam.subject',
                'classroom',
                'attempts' => fn ($q) => $q->whereNotNull('finished_at'),
            ]);

        if ($classroomId = $request->query('classroom')) {
            $query->where('classroom_id', $classroomId);
        }

        if ($subjectId = $request->query('subject')) {
            $query->whereHas('exam', fn ($q) => $q->where('subject_id', $subjectId));
        }

        $history = $query->orderByDesc('updated_at')->paginate(20)->withQueryString();

        $classrooms = Classroom::whereHas('assignments.exam', fn ($q) => $q->where('teacher_id', $teacherId))->orderBy('name')->get();
        $subjects   = Subject::whereHas('exams', fn ($q) => $q->where('teacher_id', $teacherId))->orderBy('name')->get();

        return view('teacher.corrections.history', compact('history', 'classrooms', 'subjects'));
    }

    /**
     * Vue d'un lot — toutes les copies d'un examen pour une classe.
     */
    public function batch(ExamAssignment $assignment)
    {
        abort_unless($assignment->exam->teacher_id === auth()->id(), 403);

        $assignment->load([
            'exam.subject',
            'classroom.students',
            'attempts.student',
            'attempts.studentAnswers',
        ]);

        $students    = $assignment->classroom->students;
        $submitted   = $assignment->attempts->filter(fn ($a) => $a->isFinished())->keyBy('student_id');
        $graded      = $submitted->filter(fn ($a) => $a->isScoreVisible());
        $pending     = $submitted->filter(fn ($a) => !$a->isScoreVisible());

        return view('teacher.corrections.batch', compact(
            'assignment', 'students', 'submitted', 'graded', 'pending'
        ));
    }

    /**
     * Redirige vers la prochaine copie non corrigée du lot.
     */
    public function next(ExamAssignment $assignment)
    {
        abort_unless($assignment->exam->teacher_id === auth()->id(), 403);

        $nextAttempt = $assignment->attempts()
            ->whereNotNull('finished_at')
            ->whereNull('graded_at')
            ->first();

        if (! $nextAttempt) {
            $examTitle     = $assignment->exam->title;
            $classroomName = $assignment->classroom->name;

            return redirect()->route('teacher.corrections.index')
                ->with('batch_done', "Toutes les copies de «\u{00A0}{$examTitle}\u{00A0}» ({$classroomName}) ont été corrigées !");
        }

        return redirect(
            route('teacher.grading.show', [$assignment->exam_id, $nextAttempt]) . '?from=' . $assignment->id
        );
    }
}
