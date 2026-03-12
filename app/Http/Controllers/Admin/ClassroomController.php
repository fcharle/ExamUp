<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ClassroomController extends Controller
{
    public function index()
    {
        $active   = Classroom::active()->with('teacher', 'students')->withCount('subjects')->orderBy('name')->get();
        $archived = Classroom::archived()->with('teacher', 'students')->withCount('subjects')->orderBy('name')->get();
        return view('admin.classrooms.index', compact('active', 'archived'));
    }

    public function create()
    {
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        return view('admin.classrooms.create', compact('teachers', 'subjects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                    => 'required|string|max:255',
            'school_year'             => 'nullable|string|max:20',
            'starts_at'               => 'nullable|date',
            'ends_at'                 => 'nullable|date|after_or_equal:starts_at',
            'teacher_id'              => 'required|exists:users,id',
            'subjects'                => 'nullable|array',
            'subjects.*'              => 'exists:subjects,id',
            'subject_teachers'        => 'nullable|array',
            'subject_teachers.*'      => 'nullable|exists:users,id',
        ]);

        $classroom = Classroom::create([
            'name'        => $validated['name'],
            'school_year' => $validated['school_year'] ?? null,
            'starts_at'   => $validated['starts_at'] ?? null,
            'ends_at'     => $validated['ends_at'] ?? null,
            'teacher_id'  => $validated['teacher_id'],
        ]);

        // Attach classroom to the responsible teacher
        $classroom->teachers()->syncWithoutDetaching([$validated['teacher_id']]);

        // Attach subjects with their assigned teacher
        foreach ($validated['subjects'] ?? [] as $subjectId) {
            $teacherId = $validated['subject_teachers'][$subjectId] ?? null;
            $classroom->subjects()->attach($subjectId, ['teacher_id' => $teacherId]);

            // Also register the teacher in classroom_teachers if one is assigned
            if ($teacherId) {
                $classroom->teachers()->syncWithoutDetaching([$teacherId]);
            }
        }

        return redirect()->route('admin.classrooms.show', $classroom)
            ->with('success', 'Classe créée.');
    }

    public function show(Classroom $classroom)
    {
        $classroom->load('teacher', 'students', 'subjects');
        $students = User::where('role', 'student')
            ->whereNotIn('id', $classroom->students->pluck('id'))
            ->orderBy('name')
            ->get();
        $teachers = User::where('role', 'teacher')->orderBy('name')->get();
        $allSubjects = Subject::orderBy('name')->get();
        $classroomSubjectIds = $classroom->subjects->pluck('id');

        return view('admin.classrooms.show', compact('classroom', 'students', 'teachers', 'allSubjects', 'classroomSubjectIds'));
    }

    public function update(Request $request, Classroom $classroom)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'school_year' => 'nullable|string|max:20',
            'starts_at'   => 'nullable|date',
            'ends_at'     => 'nullable|date|after_or_equal:starts_at',
            'teacher_id'  => 'required|exists:users,id',
        ]);

        $classroom->update($validated);

        return redirect()->route('admin.classrooms.show', $classroom)
            ->with('success', 'Classe mise à jour.');
    }

    public function destroy(Classroom $classroom)
    {
        $classroom->delete();
        return redirect()->route('admin.classrooms.index')->with('success', 'Classe supprimée.');
    }

    public function addStudent(Request $request, Classroom $classroom)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
        ]);

        // Prevent adding to a second active classroom
        if ($classroom->isActive()) {
            $conflictingClassroom = Classroom::active()
                ->where('id', '!=', $classroom->id)
                ->whereHas('students', fn ($q) => $q->where('student_id', $validated['student_id']))
                ->first();

            if ($conflictingClassroom) {
                $student = User::find($validated['student_id']);
                return redirect()->route('admin.classrooms.show', $classroom)
                    ->with('error', "{$student->name} est déjà dans la classe active « {$conflictingClassroom->name} ». Un élève ne peut appartenir qu'à une seule classe active à la fois.");
            }
        }

        $classroom->students()->syncWithoutDetaching([$validated['student_id']]);

        return redirect()->route('admin.classrooms.show', $classroom)->with('success', 'Étudiant ajouté.');
    }

    public function removeStudent(Classroom $classroom, User $student)
    {
        $classroom->students()->detach($student->id);
        return redirect()->route('admin.classrooms.show', $classroom)->with('success', 'Étudiant retiré.');
    }

    public function attachSubject(Request $request, Classroom $classroom)
    {
        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:users,id',
        ]);

        $classroom->subjects()->syncWithoutDetaching([
            $validated['subject_id'] => ['teacher_id' => $validated['teacher_id'] ?? null],
        ]);

        if ($validated['teacher_id'] ?? null) {
            $classroom->teachers()->syncWithoutDetaching([$validated['teacher_id']]);
        }

        return redirect()->route('admin.classrooms.show', $classroom)->with('success', 'Matière ajoutée.');
    }

    public function detachSubject(Classroom $classroom, Subject $subject)
    {
        $classroom->subjects()->detach($subject->id);
        return redirect()->route('admin.classrooms.show', $classroom)->with('success', 'Matière retirée.');
    }

    public function updateSubjectTeacher(Request $request, Classroom $classroom, Subject $subject)
    {
        $validated = $request->validate([
            'teacher_id' => 'nullable|exists:users,id',
        ]);

        $classroom->subjects()->updateExistingPivot($subject->id, [
            'teacher_id' => $validated['teacher_id'] ?? null,
        ]);

        if ($validated['teacher_id'] ?? null) {
            $classroom->teachers()->syncWithoutDetaching([$validated['teacher_id']]);
        }

        return redirect()->route('admin.classrooms.show', $classroom)->with('success', 'Professeur mis à jour.');
    }

    /**
     * Create a teacher inline (AJAX) and return JSON.
     */
    public function createTeacher(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name'  => 'required|string|max:100',
            'email'      => 'required|email|unique:users,email',
        ]);

        $token = Str::random(32);
        $teacher = User::create([
            'name'             => $validated['first_name'] . ' ' . $validated['last_name'],
            'email'            => $validated['email'],
            'password'         => Hash::make(Str::random(16)),
            'role'             => 'teacher',
            'activation_token' => $token,
        ]);

        return response()->json([
            'id'    => $teacher->id,
            'name'  => $teacher->name,
            'email' => $teacher->email,
        ]);
    }
}
