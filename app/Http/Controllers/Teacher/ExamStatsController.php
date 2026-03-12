<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;

class ExamStatsController extends Controller
{
    public function show(Exam $exam)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $exam->load('questions');

        $attempts = ExamAttempt::whereHas('assignment', fn ($q) => $q->where('exam_id', $exam->id))
            ->whereNotNull('finished_at')
            ->with('student')
            ->get();

        if ($attempts->isEmpty()) {
            return view('teacher.exams.stats', compact('exam', 'attempts'));
        }

        $scores = $attempts->pluck('score')->filter()->values();
        $totalPoints = $exam->totalPoints();

        $global = [
            'count'     => $attempts->count(),
            'average'   => round($scores->avg(), 1),
            'max'       => $scores->max(),
            'min'       => $scores->min(),
            'pass_rate' => $totalPoints > 0
                ? round($scores->filter(fn ($s) => $s >= $totalPoints / 2)->count() / $attempts->count() * 100, 1)
                : null,
        ];

        // Per-question statistics — batch load all answers in one query
        $questionStats = [];
        $attemptIds = $attempts->pluck('id');

        $allAnswers = StudentAnswer::whereIn('attempt_id', $attemptIds)
            ->get()
            ->groupBy('question_id');

        foreach ($exam->questions as $question) {
            $answers = $allAnswers->get($question->id, collect());

            $correct = null;
            $successRate = null;

            if ($question->type === 'qcm' && $answers->count() > 0) {
                $correct = $answers->where('score', $question->points)->count();
                $successRate = round($correct / $answers->count() * 100, 1);
            }

            $questionStats[] = [
                'question'     => $question,
                'responses'    => $answers->count(),
                'correct'      => $correct,
                'success_rate' => $successRate,
                'avg_score'    => $answers->count() > 0 ? round($answers->avg('score'), 1) : null,
            ];
        }

        // Sort by success rate ascending (hardest first)
        usort($questionStats, fn ($a, $b) => ($a['success_rate'] ?? 101) <=> ($b['success_rate'] ?? 101));

        return view('teacher.exams.stats', compact('exam', 'attempts', 'global', 'questionStats'));
    }
}
