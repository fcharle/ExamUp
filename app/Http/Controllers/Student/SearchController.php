<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ExamAssignment;
use App\Models\Subject;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q       = trim($request->query('q', ''));
        $student = auth()->user();

        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        $classroomIds = $student->classrooms()->pluck('classrooms.id');

        // Assignations (par titre d'examen)
        $assignments = ExamAssignment::whereIn('classroom_id', $classroomIds)
            ->whereHas('exam', fn ($q2) => $q2->where('title', 'like', "%{$q}%"))
            ->with('exam.subject', 'classroom')
            ->limit(5)
            ->get();

        foreach ($assignments as $assignment) {
            $results[] = [
                'type'  => 'Examen',
                'label' => $assignment->exam->title,
                'sub'   => $assignment->classroom->name,
                'url'   => route('student.assignments.show', $assignment),
            ];
        }

        // Matières
        $subjects = Subject::whereHas('classrooms', fn ($q2) => $q2->whereIn('classrooms.id', $classroomIds))
            ->where('name', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($subjects as $subject) {
            $results[] = [
                'type'  => 'Matière',
                'label' => $subject->name,
                'sub'   => null,
                'url'   => route('student.subjects.show', $subject),
            ];
        }

        return response()->json(['results' => $results]);
    }
}
