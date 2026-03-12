<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Services\AiService;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function __construct(private AiService $ai)
    {
    }

    /**
     * Generate a personalized AI feedback for a student's finished attempt.
     */
    public function feedback(ExamAttempt $attempt): JsonResponse
    {
        // Only the student who took the attempt can request feedback
        abort_unless($attempt->student_id === auth()->id(), 403);
        abort_unless($attempt->finished_at !== null, 404);
        abort_unless($attempt->score !== null, 404);

        $exam        = $attempt->assignment->exam;
        $totalPoints = $exam->totalPoints();
        $grade       = $totalPoints > 0 ? round($attempt->score / $totalPoints * 20, 1) : 0;

        $questionsResults = $attempt->studentAnswers->map(fn ($sa) => [
            'title' => $sa->question->title,
            'type'  => $sa->question->type,
            'score' => $sa->score ?? 0,
            'max'   => $sa->question->points,
        ])->toArray();

        try {
            $feedback = $this->ai->generateStudentFeedback(
                auth()->user()->name,
                $exam->subject?->name ?? $exam->title,
                $grade,
                $questionsResults
            );
            return response()->json(['feedback' => $feedback]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }
}
