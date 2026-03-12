<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Classroom;

class ClassroomController extends Controller
{
    public function index()
    {
        $classrooms = auth()->user()->teacherClassrooms()
            ->active()
            ->withCount('students')
            ->orderBy('name')
            ->get();

        return view('teacher.classrooms.index', compact('classrooms'));
    }

    public function show(Classroom $classroom)
    {
        abort_unless(
            $classroom->teachers()->where('user_id', auth()->id())->exists(),
            403
        );

        $classroom->load(['students', 'assignments.exam']);

        return view('teacher.classrooms.show', compact('classroom'));
    }
}
