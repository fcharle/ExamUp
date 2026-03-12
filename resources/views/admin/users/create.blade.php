@extends('layouts.admin')

@section('title', $role === 'teacher' ? 'Créer un professeur' : 'Créer un étudiant')

@section('content')
    <div class="max-w-lg">
        <form method="POST" action="{{ route('admin.users.store') }}" class="bg-white rounded shadow-sm p-6 space-y-4">
            @csrf

            <input type="hidden" name="role" value="{{ $role }}">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nom</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Adresse email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <p class="text-xs text-gray-500">
                Un lien d'activation sera généré. L'utilisateur définira lui-même son mot de passe.
            </p>

            <div class="pt-2">
                <button type="submit"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                    Créer le compte
                </button>
                <a href="{{ route('admin.users.index', ['role' => $role]) }}"
                   class="ml-3 text-sm text-gray-500 hover:underline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
