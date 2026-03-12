<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\StudentAnswer;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $teacher = auth()->user();

        // Subjects this teacher teaches, grouped by classroom
        $subjectRows = DB::table('classroom_subjects')
            ->where('classroom_subjects.teacher_id', $teacher->id)
            ->join('subjects', 'subjects.id', '=', 'classroom_subjects.subject_id')
            ->join('classrooms', 'classrooms.id', '=', 'classroom_subjects.classroom_id')
            ->select(
                'subjects.id as subject_id',
                'subjects.name as subject_name',
                'subjects.color as subject_color',
                'classrooms.id as classroom_id',
                'classrooms.name as classroom_name',
                'classrooms.school_year',
            )
            ->orderBy('subjects.name')
            ->orderBy('classrooms.name')
            ->get();

        $subjectMap = [];
        foreach ($subjectRows as $row) {
            $sid = $row->subject_id;
            if (! isset($subjectMap[$sid])) {
                $subjectMap[$sid] = [
                    'id'         => $sid,
                    'name'       => $row->subject_name,
                    'color'      => $row->subject_color,
                    'classrooms' => [],
                ];
            }

            $classroomData = $this->classroomStats($row->classroom_id, $sid);

            $subjectMap[$sid]['classrooms'][] = array_merge([
                'id'          => $row->classroom_id,
                'name'        => $row->classroom_name,
                'school_year' => $row->school_year,
            ], $classroomData);
        }

        $examsCount     = $teacher->exams()->count();
        $draftsCount    = $teacher->exams()->where('status', 'draft')->count();
        $publishedCount = $examsCount - $draftsCount;

        // Corrections en attente : réponses text/code sans score, tentatives terminées
        $pendingItems = $this->pendingCorrections($teacher);

        return view('teacher.dashboard', compact(
            'subjectMap', 'examsCount', 'draftsCount', 'publishedCount', 'pendingItems'
        ));
    }

    private function classroomStats(int $classroomId, int $subjectId): array
    {
        $attempts = ExamAttempt::whereHas('assignment', function ($q) use ($classroomId, $subjectId) {
            $q->where('classroom_id', $classroomId)
              ->whereHas('exam', fn ($eq) => $eq->where('subject_id', $subjectId));
        })
        ->whereNotNull('finished_at')
        ->whereNotNull('score')
        ->with(['student', 'assignment.exam.questions'])
        ->get();

        if ($attempts->isEmpty()) {
            return ['classAverage' => null, 'studentRows' => collect()];
        }

        $studentScores = $attempts->groupBy('student_id')->map(function ($studentAttempts) {
            $grades = $studentAttempts->map(function ($attempt) {
                $total = $attempt->assignment->exam->questions->sum('points');
                return $total > 0 ? ($attempt->score / $total) * 20 : 0;
            });
            return [
                'student' => $studentAttempts->first()->student,
                'average' => round($grades->avg(), 1),
            ];
        })->sortByDesc('average')->values();

        return [
            'classAverage' => round($studentScores->avg('average'), 1),
            'studentRows'  => $studentScores,
        ];
    }

    private function pendingCorrections($teacher): \Illuminate\Support\Collection
    {
        $examIds = $teacher->exams()->pluck('id');

        $pending = StudentAnswer::whereNull('score')
            ->whereHas('question', fn ($q) => $q->whereIn('type', ['text', 'code']))
            ->whereHas('attempt', fn ($q) =>
                $q->whereNotNull('finished_at')
                  ->whereHas('assignment', fn ($q) => $q->whereIn('exam_id', $examIds))
            )
            ->with([
                'attempt.assignment.exam.subject',
                'attempt.assignment.classroom',
            ])
            ->get();

        // Group by exam
        return $pending
            ->groupBy(fn ($sa) => $sa->attempt->assignment->exam_id)
            ->map(function ($answers) {
                $first = $answers->first();
                $exam  = $first->attempt->assignment->exam;
                return [
                    'exam'      => $exam,
                    'classroom' => $first->attempt->assignment->classroom,
                    'count'     => $answers->count(),
                    'gradingUrl' => route('teacher.grading.index', $exam),
                ];
            })
            ->sortByDesc('count')
            ->values();
    }
}
