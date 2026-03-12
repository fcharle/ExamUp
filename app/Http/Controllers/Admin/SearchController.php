<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim($request->query('q', ''));

        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        // Teachers
        foreach (User::where('role', 'teacher')->where('name', 'like', "%{$q}%")->limit(5)->get() as $u) {
            $results[] = [
                'type'  => 'Professeur',
                'label' => $u->name,
                'sub'   => $u->email,
                'url'   => route('admin.users.index', ['role' => 'teacher']),
            ];
        }

        // Students
        foreach (User::where('role', 'student')->where('name', 'like', "%{$q}%")->limit(5)->get() as $u) {
            $results[] = [
                'type'  => 'Étudiant',
                'label' => $u->name,
                'sub'   => $u->email,
                'url'   => route('admin.users.index', ['role' => 'student']),
            ];
        }

        // Classrooms
        foreach (Classroom::where('name', 'like', "%{$q}%")->limit(5)->get() as $c) {
            $results[] = [
                'type'  => 'Classe',
                'label' => $c->name,
                'sub'   => null,
                'url'   => route('admin.classrooms.show', $c),
            ];
        }

        // Subjects
        foreach (Subject::where('name', 'like', "%{$q}%")->limit(5)->get() as $s) {
            $results[] = [
                'type'  => 'Matière',
                'label' => $s->name,
                'sub'   => null,
                'url'   => route('admin.subjects.index'),
            ];
        }

        // Exams
        foreach (Exam::where('title', 'like', "%{$q}%")->limit(5)->get() as $e) {
            $results[] = [
                'type'  => 'Examen',
                'label' => $e->title,
                'sub'   => $e->teacher->name ?? null,
                'url'   => null,
            ];
        }

        return response()->json(['results' => $results]);
    }
}
