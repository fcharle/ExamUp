<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $role   = $request->query('role', 'teacher');
        $search = trim($request->query('search', ''));
        $query  = User::where('role', '!=', 'admin')->orderBy('name');

        if (in_array($role, ['teacher', 'student'])) {
            $query->where('role', $role);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'role', 'search'));
    }

    public function create(Request $request)
    {
        $role = $request->query('role', 'student');
        return view('admin.users.create', compact('role'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role'  => 'required|in:teacher,student',
        ]);

        $token = Str::random(40);

        $user = User::create([
            'name'             => $validated['name'],
            'email'            => $validated['email'],
            'password'         => bcrypt(Str::random(32)),
            'role'             => $validated['role'],
            'activation_token' => $token,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Compte créé.')
            ->with('activation_link', route('activate.show', $token))
            ->with('new_user_name', $user->name);
    }

    public function destroy(User $user)
    {
        if ($user->isAdmin()) {
            abort(403);
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Compte supprimé.');
    }
}
