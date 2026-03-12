<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\LearningTip;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\Request;

class LearningTipController extends Controller
{
    public function index(Request $request)
    {
        $teacher = auth()->user();

        // Students the teacher has access to (via classrooms they teach in)
        $classroomIds = $teacher->teacherClassrooms()->pluck('classrooms.id');

        $query = LearningTip::where('teacher_id', $teacher->id)
            ->with(['student', 'subject'])
            ->latest();

        if ($request->filled('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        $tips = $query->paginate(20)->withQueryString();

        // For filter dropdowns
        $students = User::whereIn('id',
            \Illuminate\Support\Facades\DB::table('class_students')
                ->whereIn('classroom_id', $classroomIds)
                ->pluck('student_id')
        )->orderBy('name')->get();

        $subjects = Subject::orderBy('name')->get();

        return view('teacher.tips.index', compact('tips', 'students', 'subjects'));
    }

    public function create(Request $request)
    {
        $teacher      = auth()->user();
        $classroomIds = $teacher->teacherClassrooms()->pluck('classrooms.id');

        $students = User::whereIn('id',
            \Illuminate\Support\Facades\DB::table('class_students')
                ->whereIn('classroom_id', $classroomIds)
                ->pluck('student_id')
        )->orderBy('name')->get();

        $subjects = Subject::orderBy('name')->get();

        // Pre-select if coming from grading context
        $selectedStudent = $request->student_id;
        $selectedSubject = $request->subject_id;

        return view('teacher.tips.create', compact('students', 'subjects', 'selectedStudent', 'selectedSubject'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id'  => 'required|exists:users,id',
            'subject_id'  => 'nullable|exists:subjects,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'required|in:low,medium,high',
        ]);

        LearningTip::create(array_merge($validated, ['teacher_id' => auth()->id()]));

        if ($request->filled('redirect_back')) {
            return redirect($request->redirect_back)->with('success', 'Conseil ajouté.');
        }

        return redirect()->route('teacher.tips.index')->with('success', 'Conseil ajouté.');
    }

    public function edit(LearningTip $tip)
    {
        abort_unless($tip->teacher_id === auth()->id(), 403);

        $teacher      = auth()->user();
        $classroomIds = $teacher->teacherClassrooms()->pluck('classrooms.id');

        $students = User::whereIn('id',
            \Illuminate\Support\Facades\DB::table('class_students')
                ->whereIn('classroom_id', $classroomIds)
                ->pluck('student_id')
        )->orderBy('name')->get();

        $subjects = Subject::orderBy('name')->get();

        $tip->load(['student', 'subject']);

        return view('teacher.tips.edit', compact('tip', 'students', 'subjects'));
    }

    public function update(Request $request, LearningTip $tip)
    {
        abort_unless($tip->teacher_id === auth()->id(), 403);

        $validated = $request->validate([
            'student_id'  => 'required|exists:users,id',
            'subject_id'  => 'nullable|exists:subjects,id',
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority'    => 'required|in:low,medium,high',
        ]);

        $tip->update($validated);

        return redirect()->route('teacher.tips.index')->with('success', 'Conseil mis à jour.');
    }

    public function destroy(LearningTip $tip)
    {
        abort_unless($tip->teacher_id === auth()->id(), 403);
        $tip->delete();
        return back()->with('success', 'Conseil supprimé.');
    }
}
