<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $data = ['user' => $user];

        if ($user->isAdmin()) {
            $data['usersCount']    = User::count();
            $data['teachersCount'] = User::where('role', 'teacher')->count();
            $data['studentsCount'] = User::where('role', 'student')->count();
        } elseif ($user->isTeacher()) {
            $data['examsCount']      = $user->exams()->count();
            $data['classroomsCount'] = $user->teacherClassrooms()->count();
            $data['subjects']        = $user->taughtSubjects()->get()->unique('id');
        } elseif ($user->isStudent()) {
            $data['classrooms']    = $user->classrooms()->with('subjects')->get();
            $data['attemptsCount'] = $user->attempts()->whereNotNull('finished_at')->count();

            $attempts = $user->attempts()
                ->whereNotNull('finished_at')
                ->whereNotNull('score')
                ->with('assignment.exam.questions')
                ->get();

            if ($attempts->isNotEmpty()) {
                $grades = $attempts->map(function ($attempt) {
                    $total = $attempt->assignment->exam->questions->sum('points');
                    return $total > 0 ? ($attempt->score / $total) * 20 : 0;
                });
                $data['average'] = round($grades->avg(), 1);
            } else {
                $data['average'] = null;
            }
        }

        return view('profile.show', $data);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        return Redirect::route('profile.show')->with('success', 'Profil mis à jour.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return Redirect::route('profile.edit')->with('success', 'Mot de passe mis à jour.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->update(['avatar' => null]);

        return Redirect::route('profile.edit')->with('success', 'Photo de profil supprimée.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
