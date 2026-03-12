<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Models\Subject;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function index()
    {
        $exams = auth()->user()->exams()->with('subject')->withCount('questions')->latest()->get();
        return view('teacher.exams.index', compact('exams'));
    }

    public function create()
    {
        $subjects = Subject::orderBy('name')->get();

        $bankQuestions = Question::with('answers')
            ->orderBy('category')
            ->orderBy('title')
            ->get();

        $categories = $bankQuestions->pluck('category')->unique()->filter()->sort()->values();

        return view('teacher.exams.create', compact('subjects', 'bankQuestions', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'                          => 'required|string|max:255',
            'description'                    => 'nullable|string',
            'duration'                       => 'required|integer|min:1',
            'question_count'                 => 'nullable|integer|min:1',
            'status'                         => 'required|in:draft,published',
            'subject_id'                     => 'nullable|exists:subjects,id',
            'questions'                      => 'nullable|array',
            'questions.*.id'                 => 'nullable|integer',
            'questions.*.title'              => 'nullable|string|max:255',
            'questions.*.question_text'      => 'nullable|string',
            'questions.*.type'               => 'nullable|in:qcm,text,code',
            'questions.*.points'             => 'nullable|integer|min:1',
            'questions.*.difficulty'         => 'nullable|in:easy,medium,hard',
            'questions.*.category'           => 'nullable|string|max:100',
            'questions.*.language'           => 'nullable|string|max:50',
            'questions.*.starter_code'       => 'nullable|string',
            'questions.*.answers'            => 'nullable|array',
            'questions.*.answers.*.answer_text' => 'nullable|string',
            'questions.*.answers.*.is_correct'  => 'nullable|boolean',
        ], [
            'title.required'            => 'Le titre de l\'examen est obligatoire.',
            'title.max'                 => 'Le titre ne peut pas dépasser 255 caractères.',
            'duration.required'         => 'La durée de l\'examen est obligatoire.',
            'duration.integer'          => 'La durée doit être un nombre entier.',
            'duration.min'              => 'La durée doit être d\'au moins 1 minute.',
            'status.required'           => 'Le statut de l\'examen est obligatoire.',
            'status.in'                 => 'Le statut doit être "brouillon" ou "publié".',
            'subject_id.exists'         => 'La matière sélectionnée n\'existe pas.',
            'question_count.integer'    => 'Le nombre de questions doit être un entier.',
            'question_count.min'        => 'Le nombre de questions doit être d\'au moins 1.',
            'questions.*.type.in'       => 'Le type de la question :position est invalide (valeurs acceptées : qcm, text, code).',
            'questions.*.difficulty.in' => 'La difficulté de la question :position est invalide.',
            'questions.*.points.min'    => 'Les points d\'une question doivent être d\'au moins 1.',
        ]);

        $exam = auth()->user()->exams()->create([
            'title'          => $validated['title'],
            'description'    => $validated['description'] ?? null,
            'duration'       => $validated['duration'],
            'question_count' => $validated['question_count'] ?? null,
            'status'         => $validated['status'],
            'subject_id'     => $validated['subject_id'] ?? null,
        ]);

        foreach ($validated['questions'] ?? [] as $qData) {
            if (!empty($qData['id'])) {
                $q = Question::find($qData['id']);
                if ($q) {
                    $exam->questions()->syncWithoutDetaching([$q->id]);
                }
            } else {
                if (empty($qData['title']) || empty($qData['question_text']) || empty($qData['type'])) {
                    continue;
                }
                $question = Question::create([
                    'teacher_id'    => auth()->id(),
                    'title'         => $qData['title'],
                    'question_text' => $qData['question_text'],
                    'type'          => $qData['type'],
                    'points'        => $qData['points'] ?? 1,
                    'difficulty'    => $qData['difficulty'] ?? 'medium',
                    'category'      => $qData['category'] ?? null,
                    'language'      => $qData['language'] ?? null,
                    'starter_code'  => $qData['starter_code'] ?? null,
                ]);

                if ($qData['type'] === 'qcm') {
                    foreach ($qData['answers'] ?? [] as $a) {
                        if (!empty($a['answer_text'])) {
                            Answer::create([
                                'question_id' => $question->id,
                                'answer_text' => $a['answer_text'],
                                'is_correct'  => (bool) ($a['is_correct'] ?? false),
                            ]);
                        }
                    }
                }

                $exam->questions()->syncWithoutDetaching([$question->id]);
            }
        }

        if ($request->wantsJson() || $request->isJson()) {
            return response()->json(['redirect' => route('teacher.exams.show', $exam)]);
        }

        return redirect()->route('teacher.exams.show', $exam)->with('success', 'Examen créé.');
    }

    public function show(Exam $exam)
    {
        $this->authorizeExam($exam);
        $exam->load('questions.answers', 'assignments.classroom', 'subject');

        // Quick stats for the overview tab
        $attempts = ExamAttempt::whereHas('assignment', fn ($q) => $q->where('exam_id', $exam->id))
            ->whereNotNull('finished_at')
            ->with('student')
            ->get();

        $stats = null;
        if ($attempts->isNotEmpty()) {
            $scores      = $attempts->pluck('score')->filter()->values();
            $totalPoints = $exam->totalPoints();
            $attemptIds  = $attempts->pluck('id');

            $allAnswers = StudentAnswer::whereIn('attempt_id', $attemptIds)
                ->get()
                ->groupBy('question_id');

            $questionStats = $exam->questions->map(function ($question) use ($allAnswers) {
                $answers     = $allAnswers->get($question->id, collect());
                $successRate = null;
                if ($question->type === 'qcm' && $answers->count() > 0) {
                    $successRate = round($answers->where('score', $question->points)->count() / $answers->count() * 100, 1);
                }
                return [
                    'question'     => $question,
                    'responses'    => $answers->count(),
                    'success_rate' => $successRate,
                    'avg_score'    => $answers->count() > 0 ? round($answers->avg('score'), 1) : null,
                ];
            })->values()->toArray();

            $stats = [
                'count'          => $attempts->count(),
                'average'        => round($scores->avg(), 1),
                'max'            => $scores->max(),
                'min'            => $scores->min(),
                'pass_rate'      => $totalPoints > 0
                    ? round($scores->filter(fn ($s) => $s >= $totalPoints / 2)->count() / $attempts->count() * 100, 1)
                    : null,
                'attempts'       => $attempts,
                'question_stats' => $questionStats,
            ];
        }

        // Pending corrections (text/code answers not yet scored)
        $pendingCount = StudentAnswer::whereIn('attempt_id',
            ExamAttempt::whereHas('assignment', fn ($q) => $q->where('exam_id', $exam->id))
                ->whereNotNull('finished_at')
                ->pluck('id')
            )
            ->whereIn('question_id', $exam->questions->where('type', '!=', 'qcm')->pluck('id'))
            ->whereNull('score')
            ->count();

        return view('teacher.exams.show', compact('exam', 'stats', 'pendingCount'));
    }

    public function edit(Exam $exam)
    {
        $this->authorizeExam($exam);
        $subjects = Subject::orderBy('name')->get();
        return view('teacher.exams.edit', compact('exam', 'subjects'));
    }

    public function update(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'title'          => 'required|string|max:255',
            'description'    => 'nullable|string',
            'duration'       => 'required|integer|min:1',
            'question_count' => 'nullable|integer|min:1',
            'status'         => 'required|in:draft,published',
            'subject_id'     => 'nullable|exists:subjects,id',
        ]);

        $exam->update($validated);

        return redirect()->route('teacher.exams.show', $exam)->with('success', 'Examen mis à jour.');
    }

    public function destroy(Exam $exam)
    {
        $this->authorizeExam($exam);
        $exam->delete();
        return redirect()->route('teacher.exams.index')->with('success', 'Examen supprimé.');
    }

    private function authorizeExam(Exam $exam): void
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
    }
}
