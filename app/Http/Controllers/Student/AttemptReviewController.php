<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\Question;

class AttemptReviewController extends Controller
{
    public function show(ExamAttempt $attempt)
    {
        abort_unless($attempt->student_id === auth()->id(), 403);
        abort_unless($attempt->isFinished(), 403, 'Cet examen n\'est pas encore terminé.');
        abort_unless($attempt->isScoreVisible(), 403, 'Le résultat de cet examen n\'est pas encore disponible.');

        $attempt->load(['assignment.exam.subject', 'assignment.classroom', 'studentAnswers']);

        $questionIds = $attempt->question_order
            ?? $attempt->assignment->exam->questions()->pluck('questions.id')->toArray();

        $questions = Question::with('answers')
            ->whereIn('id', $questionIds)
            ->get()
            ->sortBy(fn ($q) => array_search($q->id, $questionIds))
            ->values();

        $studentAnswers = $attempt->studentAnswers->keyBy('question_id');

        $totalPoints = $questions->sum('points');
        $grade = $totalPoints > 0
            ? round(($attempt->score / $totalPoints) * 20, 1)
            : 0;

        return view('student.attempts.review', compact('attempt', 'questions', 'studentAnswers', 'totalPoints', 'grade'));
    }
}
