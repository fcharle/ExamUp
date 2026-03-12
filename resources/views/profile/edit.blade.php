@php
    $layout = match(auth()->user()->role) {
        'admin'   => 'layouts.admin',
        'teacher' => 'layouts.teacher',
        default   => 'layouts.student',
    };
@endphp

@extends($layout)

@section('title', 'Modifier le profil')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">

    <div>
        <a href="{{ route('profile.show') }}" class="text-sm text-gray-500 hover:underline">← Mon profil</a>
    </div>

    {{-- Informations personnelles + Avatar --}}
    <div class="bg-white rounded shadow-sm p-6">
        <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-5">Informations personnelles</h2>

        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="space-y-4">
                <div>
                    <label for="name" class="block text-xs font-medium text-gray-500 mb-1">Nom complet</label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name', $user->name) }}"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400 @error('name') border-red-400 @enderror"
                           required autocomplete="name">
                    @error('name')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-medium text-gray-500 mb-1">Adresse e-mail</label>
                    <input type="email" id="email" name="email"
                           value="{{ old('email', $user->email) }}"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400 @error('email') border-red-400 @enderror"
                           required autocomplete="username">
                    @error('email')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Photo de profil --}}
            <div class="mt-5 pt-5 border-t">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-4">Photo de profil</h3>

                <div class="flex items-center gap-5" x-data="{ preview: null }">
                    <div class="flex-shrink-0">
                        <div x-show="!preview">
                            @if($user->avatarUrl())
                                <img src="{{ $user->avatarUrl() }}"
                                     alt="{{ $user->name }}"
                                     class="w-16 h-16 rounded-full object-cover border-2 border-gray-200">
                            @else
                                <div class="w-16 h-16 rounded-full bg-gray-900 flex items-center justify-center text-white text-lg font-bold select-none">
                                    {{ $user->initials() }}
                                </div>
                            @endif
                        </div>
                        <img x-show="preview" :src="preview" alt="Aperçu"
                             class="w-16 h-16 rounded-full object-cover border-2 border-gray-300" x-cloak>
                    </div>

                    <div class="flex-1">
                        <label for="avatar"
                               class="inline-block cursor-pointer border border-gray-300 rounded px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-50">
                            Choisir une photo
                        </label>
                        <input type="file" id="avatar" name="avatar" accept="image/*" class="hidden"
                               @change="const f = $event.target.files[0]; if(f) { const r = new FileReader(); r.onload = e => preview = e.target.result; r.readAsDataURL(f); }">
                        <p class="mt-1 text-xs text-gray-400">JPEG, PNG, WebP — max 2 Mo</p>
                        @error('avatar')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if($user->avatar)
                    <form method="POST" action="{{ route('profile.avatar.destroy') }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-red-500 hover:underline">
                            Supprimer la photo de profil
                        </button>
                    </form>
                @endif
            </div>

            <div class="mt-5 flex items-center gap-3">
                <button type="submit"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                    Enregistrer les modifications
                </button>
                @if(session('success'))
                    <span class="text-sm text-green-600">{{ session('success') }}</span>
                @endif
            </div>
        </form>
    </div>

    {{-- Mot de passe --}}
    <div class="bg-white rounded shadow-sm p-6">
        <h2 class="text-sm font-semibold text-gray-700 uppercase tracking-wide mb-5">Changer le mot de passe</h2>

        <form method="POST" action="{{ route('profile.password') }}">
            @csrf
            @method('PUT')

            <div class="space-y-4">
                <div>
                    <label for="current_password" class="block text-xs font-medium text-gray-500 mb-1">Mot de passe actuel</label>
                    <input type="password" id="current_password" name="current_password"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400 @error('current_password', 'updatePassword') border-red-400 @enderror"
                           autocomplete="current-password">
                    @error('current_password', 'updatePassword')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-gray-500 mb-1">Nouveau mot de passe</label>
                    <input type="password" id="password" name="password"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400 @error('password', 'updatePassword') border-red-400 @enderror"
                           autocomplete="new-password">
                    @error('password', 'updatePassword')
                        <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-gray-500 mb-1">Confirmer le nouveau mot de passe</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                           autocomplete="new-password">
                </div>
            </div>

            <div class="mt-5">
                <button type="submit"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                    Mettre à jour le mot de passe
                </button>
            </div>
        </form>
    </div>

    {{-- Zone dangereuse --}}
    <div class="bg-white rounded shadow-sm p-6 border border-red-100" x-data="{ open: false }">
        <h2 class="text-sm font-semibold text-red-700 uppercase tracking-wide mb-1">Zone dangereuse</h2>
        <p class="text-xs text-gray-500 mb-4">La suppression du compte est permanente et irréversible. Toutes vos données seront effacées.</p>

        <button type="button" @click="open = true"
                class="border border-red-300 text-red-600 px-4 py-2 rounded text-sm hover:bg-red-50">
            Supprimer mon compte
        </button>

        {{-- Modal de confirmation --}}
        <div x-show="open" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40"
             @keydown.escape.window="open = false">
            <div class="bg-white rounded shadow-lg p-6 w-full max-w-sm mx-4" @click.stop>
                <h3 class="text-base font-semibold text-gray-900 mb-2">Supprimer le compte ?</h3>
                <p class="text-sm text-gray-500 mb-4">Cette action est irréversible. Confirmez avec votre mot de passe actuel.</p>

                <form method="POST" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('DELETE')

                    <div class="mb-4">
                        <label for="delete_password" class="block text-xs font-medium text-gray-500 mb-1">Mot de passe</label>
                        <input type="password" id="delete_password" name="password"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-300 @error('password', 'userDeletion') border-red-400 @enderror"
                               placeholder="••••••••">
                        @error('password', 'userDeletion')
                            <p class="mt-1 text-xs text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex gap-3">
                        <button type="submit"
                                class="flex-1 bg-red-600 text-white px-4 py-2 rounded text-sm hover:bg-red-700">
                            Supprimer définitivement
                        </button>
                        <button type="button" @click="open = false"
                                class="flex-1 border border-gray-300 text-gray-600 px-4 py-2 rounded text-sm hover:bg-gray-50">
                            Annuler
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
