<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function create(Exam $exam)
    {
        $this->authorizeExam($exam);

        return view('teacher.questions.create', compact('exam'));
    }

    public function store(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'title'                    => 'required|string|max:255',
            'question_text'            => 'required|string',
            'type'                     => 'required|in:qcm,text,code',
            'language'                 => 'nullable|in:java,javascript,python,php',
            'starter_code'             => 'nullable|string',
            'points'                   => 'required|integer|min:1',
            'difficulty'               => 'nullable|in:easy,medium,hard',
            'category'                 => 'nullable|string|max:100',
            'answers'                  => 'required_if:type,qcm|array',
            'answers.*.answer_text'    => 'required_if:type,qcm|string',
            'answers.*.is_correct'     => 'nullable|boolean',
        ]);

        // Create in the question bank, then attach to exam
        $question = Question::create([
            'teacher_id'    => auth()->id(),
            'title'         => $validated['title'],
            'question_text' => $validated['question_text'],
            'type'          => $validated['type'],
            'language'      => $validated['language'],
            'starter_code'  => $validated['starter_code'],
            'points'        => $validated['points'],
            'difficulty'    => $validated['difficulty'] ?? 'medium',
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

        $exam->questions()->attach($question->id);

        return redirect()->route('teacher.exams.show', $exam)
            ->with('success', 'Question ajoutée.');
    }

    public function edit(Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);
        abort_unless($question->teacher_id === auth()->id(), 403);

        $question->load('answers');

        return view('teacher.questions.edit', compact('exam', 'question'));
    }

    public function update(Request $request, Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);
        abort_unless($question->teacher_id === auth()->id(), 403);

        $validated = $request->validate([
            'title'                    => 'required|string|max:255',
            'question_text'            => 'required|string',
            'type'                     => 'required|in:qcm,text,code',
            'language'                 => 'nullable|in:java,javascript,python,php',
            'starter_code'             => 'nullable|string',
            'points'                   => 'required|integer|min:1',
            'difficulty'               => 'nullable|in:easy,medium,hard',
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
            'difficulty'    => $validated['difficulty'] ?? 'medium',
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

        return redirect()->route('teacher.exams.show', $exam)
            ->with('success', 'Question mise à jour.');
    }

    public function destroy(Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);
        abort_unless($question->teacher_id === auth()->id(), 403);

        // Detach from this exam (keeps question in bank for other exams)
        $exam->questions()->detach($question->id);

        // If not used in any other exam, delete from bank too
        if (! $question->exams()->exists()) {
            $question->answers()->delete();
            $question->delete();
        }

        return redirect()->route('teacher.exams.show', $exam)
            ->with('success', 'Question supprimée.');
    }

    private function authorizeExam(Exam $exam): void
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);
    }
}
