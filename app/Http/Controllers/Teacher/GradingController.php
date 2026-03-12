<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;

class GradingController extends Controller
{
    public function index(Exam $exam)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $assignments = $exam->assignments()
            ->with([
                'classroom',
                'attempts' => fn ($q) => $q->with('student')->whereNotNull('finished_at'),
            ])
            ->get();

        return view('teacher.grading.index', compact('exam', 'assignments'));
    }

    public function show(Exam $exam, ExamAttempt $attempt)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
        abort_unless($attempt->assignment->exam_id === $exam->id, 404);

        $attempt->load([
            'student',
            'assignment.classroom',
            'studentAnswers.question.answers',
            'events',
        ]);

        // Batch context: progress for the "Enregistrer & Suivant" workflow
        $fromAssignment = null;
        if ($fromId = request()->query('from')) {
            $fromAssignment = ExamAssignment::with('exam')->find($fromId);
            if ($fromAssignment && $fromAssignment->exam->teacher_id !== auth()->id()) {
                $fromAssignment = null;
            }
        }

        // Compute position in batch if context is set
        $batchPosition = null;
        if ($fromAssignment) {
            $finishedIds = $fromAssignment->attempts()
                ->whereNotNull('finished_at')
                ->orderBy('finished_at')
                ->pluck('id')
                ->toArray();
            $batchPosition = [
                'current' => array_search($attempt->id, $finishedIds) + 1,
                'total'   => count($finishedIds),
                'graded'  => $fromAssignment->attempts()->whereNotNull('graded_at')->count(),
            ];
        }

        return view('teacher.grading.show', compact('exam', 'attempt', 'fromAssignment', 'batchPosition'));
    }

    public function update(Request $request, Exam $exam, ExamAttempt $attempt)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
        abort_unless($attempt->assignment->exam_id === $exam->id, 404);

        $this->saveCorrection($request, $attempt);

        $backUrl = route('teacher.grading.show', [$exam, $attempt]);
        if ($from = $request->input('from_assignment_id')) {
            $backUrl .= '?from=' . $from;
        }

        return redirect($backUrl)->with('success', 'Correction enregistrée.');
    }

    /**
     * Enregistre la correction, publie la note, puis redirige vers la copie suivante.
     */
    public function saveAndNext(Request $request, Exam $exam, ExamAttempt $attempt)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
        abort_unless($attempt->assignment->exam_id === $exam->id, 404);

        $this->saveCorrection($request, $attempt);
        $attempt->update(['graded_at' => now()]);

        $assignmentId = $request->input('from_assignment_id');
        $assignment   = $assignmentId ? ExamAssignment::find($assignmentId) : null;

        if ($assignment && $assignment->exam->teacher_id === auth()->id()) {
            return redirect()->route('teacher.corrections.next', $assignment);
        }

        return redirect()->route('teacher.grading.show', [$exam, $attempt])
            ->with('success', 'Correction publiée.');
    }

    public function publish(Exam $exam, ExamAttempt $attempt)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
        abort_unless($attempt->assignment->exam_id === $exam->id, 404);

        $attempt->update(['graded_at' => now()]);

        $backUrl = route('teacher.grading.show', [$exam, $attempt]);
        if ($from = request()->query('from')) {
            $backUrl .= '?from=' . $from;
        }

        return redirect($backUrl)
            ->with('success', 'Note publiée — l\'étudiant peut maintenant voir son résultat.');
    }

    // -------------------------------------------------------------------------

    private function saveCorrection(Request $request, ExamAttempt $attempt): void
    {
        $request->validate([
            'answers'                    => 'required|array',
            'answers.*.score'            => 'nullable|numeric|min:0',
            'answers.*.teacher_feedback' => 'nullable|string',
        ]);

        foreach ($request->input('answers', []) as $answerId => $data) {
            $studentAnswer = StudentAnswer::findOrFail($answerId);
            abort_unless($studentAnswer->attempt_id === $attempt->id, 403);

            $studentAnswer->update([
                'score'            => $data['score'] ?? null,
                'teacher_feedback' => $data['teacher_feedback'] ?? null,
            ]);
        }

        $attempt->update(['score' => $attempt->studentAnswers()->sum('score')]);
    }
}
