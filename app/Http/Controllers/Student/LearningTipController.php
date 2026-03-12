<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningTip;
use Illuminate\Http\Request;

class LearningTipController extends Controller
{
    public function updateStatus(Request $request, LearningTip $tip)
    {
        abort_unless($tip->student_id === auth()->id(), 403);

        $validated = $request->validate([
            'student_status' => 'required|in:read,in_progress,done',
        ]);

        $tip->update($validated);

        return back()->with('success', 'Statut mis à jour.');
    }
}
