<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionBankController extends Controller
{
    public function index(Request $request)
    {
        $query = Question::with(['answers', 'teacher']);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->difficulty);
        }

        $questions = $query->latest()->paginate(25)->withQueryString();

        $categories = Question::whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('teacher.question-bank.index', compact('questions', 'categories'));
    }

    public function create()
    {
        return view('teacher.question-bank.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'                    => 'required|string|max:255',
            'question_text'            => 'required|string',
            'type'                     => 'required|in:qcm,text,code',
            'language'                 => 'nullable|in:java,javascript,python,php',
            'starter_code'             => 'nullable|string',
            'points'                   => 'required|integer|min:1',
            'difficulty'               => 'required|in:easy,medium,hard',
            'category'                 => 'nullable|string|max:100',
            'answers'                  => 'required_if:type,qcm|array',
            'answers.*.answer_text'    => 'required_if:type,qcm|string',
            'answers.*.is_correct'     => 'nullable|boolean',
        ]);

        $question = Question::create([
            'teacher_id'    => auth()->id(),
            'title'         => $validated['title'],
            'question_text' => $validated['question_text'],
            'type'          => $validated['type'],
            'language'      => $validated['language'],
            'starter_code'  => $validated['starter_code'],
            'points'        => $validated['points'],
            'difficulty'    => $validated['difficulty'],
            'category'      => $validated['category'],
        ]);

        if ($validated['type'] === 'qcm' && isset($validated['answers'])) {
            foreach ($validated['answers'] as $answerData) {
                $question->answers()->create([
                    'answer_text' => $answerData['answer_text'],
                    'is_correct'  => isset($answerData['is_correct']) ? (bool) $answerData['is_correct'] : false,
                ]);
            }
        }

        return redirect()->route('teacher.question-bank.index')
            ->with('success', 'Question ajoutée à la banque.');
    }

    public function edit(Question $question)
    {
        abort_unless($question->teacher_id === auth()->id(), 403);

        $question->load('answers');

        return view('teacher.question-bank.edit', compact('question'));
    }

    public function update(Request $request, Question $question)
    {
        abort_unless($question->teacher_id === auth()->id(), 403);

        $validated = $request->validate([
            'title'                    => 'required|string|max:255',
            'question_text'            => 'required|string',
            'type'                     => 'required|in:qcm,text,code',
            'language'                 => 'nullable|in:java,javascript,python,php',
            'starter_code'             => 'nullable|string',
            'points'                   => 'required|integer|min:1',
            'difficulty'               => 'required|in:easy,medium,hard',
            'category'                 => 'nullable|string|max:100',
            'answers'                  => 'required_if:type,qcm|array',
            'answers.*.answer_text'    => 'required_if:type,qcm|string',
            'answers.*.is_correct'     => 'nullable|boolean',
        ]);

        $question->update([
            'title'         => $validated['title'],
            'question_text' => $validated['question_text'],
            'type'          => $validated['type'],
            'language'      => $validated['language'],
            'starter_code'  => $validated['starter_code'],
            'points'        => $validated['points'],
            'difficulty'    => $validated['difficulty'],
            'category'      => $validated['category'],
        ]);

        if ($validated['type'] === 'qcm') {
            $question->answers()->delete();
            foreach ($validated['answers'] ?? [] as $answerData) {
                $question->answers()->create([
                    'answer_text' => $answerData['answer_text'],
                    'is_correct'  => isset($answerData['is_correct']) ? (bool) $answerData['is_correct'] : false,
                ]);
            }
        }

        return redirect()->route('teacher.question-bank.index')
            ->with('success', 'Question mise à jour.');
    }

    public function destroy(Question $question)
    {
        abort_unless($question->teacher_id === auth()->id(), 403);

        $question->answers()->delete();
        $question->delete();

        return back()->with('success', 'Question supprimée de la banque.');
    }
}
