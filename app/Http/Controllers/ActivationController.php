<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ActivationController extends Controller
{
    public function show(string $token)
    {
        $user = User::where('activation_token', $token)->firstOrFail();

        if ($user->activated_at) {
            return redirect('/')->with('info', 'Ce compte est déjà activé. Connectez-vous.');
        }

        return view('activation.show', compact('user', 'token'));
    }

    public function activate(Request $request, string $token)
    {
        $user = User::where('activation_token', $token)->firstOrFail();

        if ($user->activated_at) {
            return redirect('/')->with('info', 'Ce compte est déjà activé.');
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password'         => Hash::make($request->password),
            'activation_token' => null,
            'activated_at'     => now(),
        ]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Compte activé ! Bienvenue, ' . $user->name . '.');
    }
}
