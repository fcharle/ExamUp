<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index()
    {
        $subjects = Subject::withCount('classrooms', 'exams')->orderBy('name')->get();
        return view('admin.subjects.index', compact('subjects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:100|unique:subjects,name',
            'color' => 'nullable|string|size:7',
        ]);

        Subject::create([
            'name'  => $validated['name'],
            'color' => $validated['color'] ?? '#6b7280',
        ]);

        return redirect()->route('admin.subjects.index')->with('success', 'Matière ajoutée.');
    }

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:100|unique:subjects,name,' . $subject->id,
            'color' => 'nullable|string|size:7',
        ]);

        $subject->update([
            'name'  => $validated['name'],
            'color' => $validated['color'] ?? $subject->color,
        ]);

        return redirect()->route('admin.subjects.index')->with('success', 'Matière mise à jour.');
    }

    public function destroy(Subject $subject)
    {
        $subject->delete();
        return redirect()->route('admin.subjects.index')->with('success', 'Matière supprimée.');
    }
}
