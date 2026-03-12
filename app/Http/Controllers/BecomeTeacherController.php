<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BecomeTeacherController extends Controller
{
    public function show()
    {
        // Si déjà teacher, on l’envoie direct
        if (auth()->user()->role === 'teacher') {
            return redirect()->route('teacher.dashboard');
        }

        return view('auth.become-teacher');
    }

    public function update(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $secret = env('TEACHER_SECRET', 'CHANGE_ME');

        if ($request->code !== $secret) {
            return back()->withErrors([
                'code' => 'Code invalide.',
            ])->withInput();
        }

        $user = auth()->user();
        $user->role = 'teacher';
        $user->save();

        return redirect()->route('teacher.dashboard')
            ->with('success', 'Tu es maintenant enseignant 👨‍🏫');
    }
}