<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAssignment;
use Illuminate\Http\Request;

class ExamAssignmentController extends Controller
{
    public function create(Exam $exam)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $classrooms = Classroom::where('teacher_id', auth()->id())
            ->orderBy('name')
            ->get();

        $assignedClassroomIds = $exam->assignments()->pluck('classroom_id')->toArray();

        return view('teacher.exams.assign', compact('exam', 'classrooms', 'assignedClassroomIds'));
    }

    public function store(Request $request, Exam $exam)
    {
        abort_unless($exam->teacher_id === auth()->id(), 403);

        $validated = $request->validate([
            'classroom_id'    => 'required|exists:classrooms,id',
            'mode'            => 'required|in:deadline,supervised',
            'available_from'  => 'nullable|date',
            'deadline_at'     => 'nullable|date|required_if:mode,deadline',
            'starts_at'       => 'nullable|date|required_if:mode,supervised',
            'ends_at'         => 'nullable|date|required_if:mode,supervised|after:starts_at',
            'duration_override' => 'nullable|integer|min:1',
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        abort_unless($classroom->teacher_id === auth()->id(), 403);

        ExamAssignment::updateOrCreate(
            ['exam_id' => $exam->id, 'classroom_id' => $validated['classroom_id']],
            [
                'mode'              => $validated['mode'],
                'available_from'    => $validated['available_from'] ?? null,
                'deadline_at'       => $validated['mode'] === 'deadline' ? $validated['deadline_at'] : null,
                'starts_at'         => $validated['mode'] === 'supervised' ? $validated['starts_at'] : null,
                'ends_at'           => $validated['mode'] === 'supervised' ? $validated['ends_at'] : null,
                'duration_override' => $validated['mode'] === 'supervised' ? ($validated['duration_override'] ?? null) : null,
            ]
        );

        return redirect()->route('teacher.exams.show', $exam)
            ->with('success', "Examen assigné à {$classroom->name}.");
    }

    public function edit(ExamAssignment $assignment)
    {
        abort_unless($assignment->exam->teacher_id === auth()->id(), 403);

        $assignment->load(['exam', 'classroom']);

        return view('teacher.exams.assign-edit', compact('assignment'));
    }

    public function update(Request $request, ExamAssignment $assignment)
    {
        abort_unless($assignment->exam->teacher_id === auth()->id(), 403);

        $validated = $request->validate([
            'mode'              => 'required|in:deadline,supervised',
            'available_from'    => 'nullable|date',
            'deadline_at'       => 'nullable|date|required_if:mode,deadline',
            'starts_at'         => 'nullable|date|required_if:mode,supervised',
            'ends_at'           => 'nullable|date|required_if:mode,supervised|after:starts_at',
            'duration_override' => 'nullable|integer|min:1',
        ]);

        $assignment->update([
            'mode'              => $validated['mode'],
            'available_from'    => $validated['available_from'] ?? null,
            'deadline_at'       => $validated['mode'] === 'deadline' ? $validated['deadline_at'] : null,
            'starts_at'         => $validated['mode'] === 'supervised' ? $validated['starts_at'] : null,
            'ends_at'           => $validated['mode'] === 'supervised' ? $validated['ends_at'] : null,
            'duration_override' => $validated['mode'] === 'supervised' ? ($validated['duration_override'] ?? null) : null,
        ]);

        return redirect()->route('teacher.exams.show', $assignment->exam_id)
            ->with('success', 'Assignation mise à jour.');
    }

    public function destroy(ExamAssignment $assignment)
    {
        abort_unless($assignment->exam->teacher_id === auth()->id(), 403);

        $examId = $assignment->exam_id;
        $assignment->delete();

        return redirect()->route('teacher.exams.show', $examId)
            ->with('success', 'Assignation supprimée.');
    }
}
