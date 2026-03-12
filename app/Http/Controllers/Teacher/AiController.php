<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Answer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\StudentAnswer;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiController extends Controller
{
    public function __construct(private AiService $ai)
    {
    }

    /**
     * Generate questions with AI.
     */
    public function generateQuestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:100',
            'level'   => 'required|in:easy,medium,hard',
            'type'    => 'required|in:qcm,text,code',
            'topic'   => 'required|string|max:200',
            'count'   => 'required|integer|min:1|max:10',
        ]);

        try {
            $questions = $this->ai->generateQuestions(
                $validated['subject'],
                $validated['level'],
                $validated['type'],
                $validated['topic'],
                $validated['count']
            );
            return response()->json(['questions' => $questions]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Generate a full exam draft with AI.
     */
    public function generateExamDraft(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject'         => 'required|string|max:100',
            'duration'        => 'required|integer|min:15|max:360',
            'total_questions' => 'required|integer|min:1|max:50',
            'qcm_count'       => 'nullable|integer|min:0',
            'text_count'      => 'nullable|integer|min:0',
            'code_count'      => 'nullable|integer|min:0',
            'difficulty'      => 'required|in:easy,medium,hard,mixed',
        ]);

        $distribution = array_filter([
            'qcm'  => (int) ($validated['qcm_count'] ?? 0),
            'text' => (int) ($validated['text_count'] ?? 0),
            'code' => (int) ($validated['code_count'] ?? 0),
        ]);

        try {
            $draft = $this->ai->generateExamDraft(
                $validated['subject'],
                $validated['duration'],
                $validated['total_questions'],
                $distribution,
                $validated['difficulty']
            );
            return response()->json(['draft' => $draft]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Suggest a grade for a text/code answer.
     */
    public function suggestGrading(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_text'     => 'required|string',
            'question_type'     => 'required|in:text,code',
            'max_points'        => 'required|integer|min:1',
            'student_answer'    => 'nullable|string',
            'expected_elements' => 'nullable|string',
        ]);

        try {
            $suggestion = $this->ai->suggestGrading(
                $validated['question_text'],
                $validated['question_type'],
                $validated['max_points'],
                $validated['student_answer'] ?? '',
                $validated['expected_elements'] ?? ''
            );
            return response()->json($suggestion);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Analyze exam results for a specific exam.
     */
    public function analyzeExam(Request $request, Exam $exam): JsonResponse
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $questionsStats = $exam->questions->map(function ($question) use ($exam) {
            $answers = StudentAnswer::where('question_id', $question->id)
                ->whereHas('attempt', fn ($q) => $q
                    ->whereHas('assignment', fn ($q) => $q->where('exam_id', $exam->id))
                    ->whereNotNull('finished_at'))
                ->whereNotNull('score')
                ->get();

            return [
                'title'          => $question->title,
                'type'           => $question->type,
                'max_points'     => $question->points,
                'avg_score'      => $answers->isNotEmpty() ? round($answers->avg('score'), 2) : null,
                'response_count' => $answers->count(),
                'difficulty'     => $question->difficulty,
                'category'       => $question->category,
            ];
        })->values()->toArray();

        $attempts = ExamAttempt::whereHas('assignment', fn ($q) => $q->where('exam_id', $exam->id))
            ->whereNotNull('finished_at')
            ->whereNotNull('score')
            ->get();

        $totalPoints  = $exam->totalPoints();
        $classAverage = $attempts->isNotEmpty() && $totalPoints > 0
            ? round($attempts->avg('score') / $totalPoints * 20, 1)
            : null;

        $examData = [
            'title'           => $exam->title,
            'subject'         => $exam->subject?->name ?? 'Non défini',
            'student_count'   => $attempts->count(),
            'class_average'   => $classAverage,
            'total_points'    => $totalPoints,
            'questions_stats' => $questionsStats,
        ];

        try {
            $analysis = $this->ai->analyzeExamResults($examData);
            return response()->json($analysis);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Save AI-generated questions to the bank (and optionally attach to an exam).
     */
    public function saveQuestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'questions'                  => 'required|array|min:1',
            'questions.*.title'          => 'required|string|max:255',
            'questions.*.question_text'  => 'required|string',
            'questions.*.type'           => 'required|in:qcm,text,code',
            'questions.*.difficulty'     => 'required|in:easy,medium,hard',
            'questions.*.points'         => 'required|integer|min:1|max:20',
            'questions.*.category'       => 'nullable|string|max:100',
            'questions.*.answers'        => 'nullable|array',
            'questions.*.starter_code'   => 'nullable|string',
            'questions.*.language'       => 'nullable|string|max:50',
            'exam_id'                    => 'nullable|exists:exams,id',
        ]);

        $teacher   = auth()->user();
        $exam      = null;

        if (!empty($validated['exam_id'])) {
            $exam = Exam::find($validated['exam_id']);
            if ($exam && $exam->teacher_id !== $teacher->id) {
                $exam = null; // Don't attach to exams the teacher doesn't own
            }
        }

        $savedCount = 0;
        foreach ($validated['questions'] as $qData) {
            $question = Question::create([
                'teacher_id'    => $teacher->id,
                'title'         => $qData['title'],
                'question_text' => $qData['question_text'],
                'type'          => $qData['type'],
                'difficulty'    => $qData['difficulty'],
                'points'        => $qData['points'],
                'category'      => $qData['category'] ?? null,
                'starter_code'  => $qData['starter_code'] ?? null,
                'language'      => $qData['language'] ?? null,
            ]);

            if ($qData['type'] === 'qcm' && !empty($qData['answers'])) {
                foreach ($qData['answers'] as $answerData) {
                    Answer::create([
                        'question_id' => $question->id,
                        'answer_text' => $answerData['answer_text'],
                        'is_correct'  => (bool) ($answerData['is_correct'] ?? false),
                    ]);
                }
            }

            if ($exam) {
                $exam->questions()->syncWithoutDetaching([$question->id]);
            }

            $savedCount++;
        }

        return response()->json([
            'message' => "{$savedCount} question(s) sauvegardée(s) avec succès.",
            'count'   => $savedCount,
        ]);
    }
}
