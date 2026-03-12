<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;

class ExamQuestionsController extends Controller
{
    public function index(Exam $exam)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $exam->load(['questions.answers', 'subject']);

        // Bank questions NOT yet in this exam — flat list for client-side filtering
        $bankQuestions = Question::where('teacher_id', auth()->id())
            ->whereDoesntHave('exams', fn ($q) => $q->where('exam_id', $exam->id))
            ->with('answers')
            ->orderBy('category')
            ->orderBy('title')
            ->get();

        $categories = $bankQuestions->pluck('category')->unique()->filter()->sort()->values();

        return view('teacher.exams.questions', compact('exam', 'bankQuestions', 'categories'));
    }

    public function attach(Exam $exam, Question $question)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
        abort_unless($question->teacher_id === auth()->id(), 403);

        $exam->questions()->syncWithoutDetaching([$question->id]);

        return back()->with('success', 'Question ajoutée à l\'examen.');
    }

    public function detach(Exam $exam, Question $question)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $exam->questions()->detach($question->id);

        return back()->with('success', 'Question retirée de l\'examen.');
    }
}
