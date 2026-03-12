<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptEvent;
use App\Models\Question;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamAttemptController extends Controller
{
    public function start(ExamAssignment $assignment)
    {
        $student = auth()->user();

        $inClass = $student->classrooms()
            ->where('classrooms.id', $assignment->classroom_id)
            ->exists();

        abort_unless($inClass, 403);
        abort_unless($assignment->isAccessibleNow(), 403, "Cet examen n'est pas accessible en ce moment.");

        $existingAttempt = $student->attempts()
            ->where('assignment_id', $assignment->id)
            ->first();

        if ($existingAttempt) {
            if ($existingAttempt->isFinished()) {
                return redirect()->route('student.assignments.show', $assignment)
                    ->with('info', 'Vous avez déjà soumis cet examen.');
            }

            return redirect()->route('student.attempts.take', $existingAttempt);
        }

        // Randomly sample questions (respecting question_count if set)
        $allIds = $assignment->exam->questions()->pluck('questions.id')->shuffle()->values();
        $count = $assignment->exam->question_count ?? $allIds->count();
        $questionIds = $allIds->take($count)->toArray();

        $attempt = ExamAttempt::create([
            'assignment_id'  => $assignment->id,
            'student_id'     => $student->id,
            'question_order' => $questionIds,
            'started_at'     => now(),
        ]);

        return redirect()->route('student.attempts.take', $attempt);
    }

    public function take(ExamAttempt $attempt)
    {
        abort_unless($attempt->student_id === auth()->id(), 403);
        abort_unless(! $attempt->isFinished(), 403, 'Cet examen est déjà terminé.');

        $attempt->load(['assignment.exam', 'assignment.classroom', 'studentAnswers']);

        // Load only questions in question_order
        $questionIds = $attempt->question_order
            ?? $attempt->assignment->exam->questions()->pluck('questions.id')->toArray();

        $questions = Question::with('answers')->whereIn('id', $questionIds)->get();

        // Sort by saved order
        $questions = $questions->sortBy(fn ($q) => array_search($q->id, $questionIds))->values();

        // Shuffle QCM answers
        foreach ($questions as $question) {
            if ($question->type === 'qcm') {
                $question->setRelation('answers', $question->answers->shuffle());
            }
        }

        $savedAnswers = $attempt->studentAnswers->keyBy('question_id');

        return view('student.exams.attempt', compact('attempt', 'questions', 'savedAnswers'));
    }

    public function autosave(Request $request, ExamAttempt $attempt)
    {
        abort_unless($attempt->student_id === auth()->id(), 403);
        abort_unless(! $attempt->isFinished(), 403);

        foreach ($request->input('answers', []) as $questionId => $answerText) {
            StudentAnswer::updateOrCreate(
                ['attempt_id' => $attempt->id, 'question_id' => (int) $questionId],
                ['answer_text' => $answerText]
            );
        }

        return response()->json(['saved_at' => now()->format('H:i:s')]);
    }

    public function logEvent(Request $request, ExamAttempt $attempt)
    {
        abort_unless($attempt->student_id === auth()->id(), 403);

        $eventType = $request->input('event_type');
        $allowed = ['tab_hidden', 'fullscreen_exit', 'window_blur', 'copy_attempt'];

        if (in_array($eventType, $allowed)) {
            ExamAttemptEvent::create([
                'attempt_id' => $attempt->id,
                'event_type' => $eventType,
            ]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function submit(Request $request, ExamAttempt $attempt)
    {
        abort_unless($attempt->student_id === auth()->id(), 403);
        abort_unless(! $attempt->isFinished(), 403);

        // Only score the questions actually assigned to this student
        $questionIds = $attempt->question_order ?? [];
        $questions = Question::with('answers')->whereIn('id', $questionIds)->get()->keyBy('id');

        DB::transaction(function () use ($request, $attempt, $questions) {
            foreach ($questions as $question) {
                $answerText = $request->input('answers.' . $question->id);
                $score = null;

                if ($question->type === 'qcm') {
                    $correctAnswer = $question->answers->firstWhere('is_correct', true);
                    $score = ($correctAnswer && (string) $answerText === (string) $correctAnswer->id)
                        ? $question->points
                        : 0;
                }

                StudentAnswer::updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $question->id],
                    ['answer_text' => $answerText, 'score' => $score]
                );
            }

            $totalScore = StudentAnswer::where('attempt_id', $attempt->id)
                ->whereNotNull('score')
                ->sum('score');

            $attempt->update([
                'finished_at' => now(),
                'score'       => $totalScore,
            ]);
        });

        return redirect()->route('student.assignments.show', $attempt->assignment_id)
            ->with('success', 'Examen soumis ! Vos réponses ont été enregistrées.');
    }
}
