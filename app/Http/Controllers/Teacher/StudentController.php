<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;

class StudentController extends Controller
{
    public function index()
    {
        $classrooms = auth()->user()->teacherClassrooms()
            ->active()
            ->with(['students' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        return view('teacher.students.index', compact('classrooms'));
    }
}
