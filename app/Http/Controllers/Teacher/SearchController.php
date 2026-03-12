<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q       = trim($request->query('q', ''));
        $teacher = auth()->user();

        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        // Examens du professeur
        $exams = Exam::where('teacher_id', $teacher->id)
            ->where('title', 'like', "%{$q}%")
            ->limit(5)
            ->get();

        foreach ($exams as $exam) {
            $results[] = [
                'type'  => 'Examen',
                'label' => $exam->title,
                'sub'   => $exam->status === 'published' ? 'Publié' : 'Brouillon',
                'url'   => route('teacher.exams.show', $exam),
            ];
        }

        // Classes du professeur
        $classrooms = Classroom::whereHas('teachers', fn ($q2) => $q2->where('user_id', $teacher->id))
            ->where('name', 'like', "%{$q}%")
            ->limit(4)
            ->get();

        foreach ($classrooms as $classroom) {
            $results[] = [
                'type'  => 'Classe',
                'label' => $classroom->name,
                'sub'   => null,
                'url'   => route('teacher.classrooms.show', $classroom),
            ];
        }

        // Étudiants dans les classes du professeur
        $classroomIds = Classroom::whereHas('teachers', fn ($q2) => $q2->where('user_id', $teacher->id))
            ->pluck('id');

        $students = User::where('role', 'student')
            ->whereHas('classrooms', fn ($q2) => $q2->whereIn('classrooms.id', $classroomIds))
            ->where(fn ($q2) => $q2
                ->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
            )
            ->limit(4)
            ->get();

        foreach ($students as $student) {
            $results[] = [
                'type'  => 'Étudiant',
                'label' => $student->name,
                'sub'   => $student->email,
                'url'   => null,
            ];
        }

        return response()->json(['results' => $results]);
    }
}
