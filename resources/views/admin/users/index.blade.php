@extends('layouts.admin')

@section('title', $role === 'teacher' ? 'Professeurs' : 'Étudiants')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">

        {{-- Tabs rôles --}}
        <div class="flex gap-2">
            <a href="{{ route('admin.users.index', ['role' => 'teacher']) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ $role === 'teacher' ? 'bg-brand-700 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                Professeurs
            </a>
            <a href="{{ route('admin.users.index', ['role' => 'student']) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-medium transition-colors
                      {{ $role === 'student' ? 'bg-brand-700 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50' }}">
                Étudiants
            </a>
        </div>

        <div class="flex items-center gap-3">
            {{-- Recherche --}}
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="role" value="{{ $role }}">
                <div class="relative">
                    <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Nom ou email…"
                           class="pl-8 pr-3 py-1.5 text-sm rounded-lg border border-gray-200 bg-gray-50 focus:outline-none focus:border-gray-400 focus:bg-white w-52 transition-colors">
                </div>
                @if($search)
                    <a href="{{ route('admin.users.index', ['role' => $role]) }}"
                       class="text-xs text-gray-500 hover:text-gray-700">Effacer</a>
                @endif
            </form>

            <a href="{{ route('admin.users.create', ['role' => $role]) }}"
               class="btn-primary text-xs px-4 py-2">
                + Créer un {{ $role === 'teacher' ? 'professeur' : 'étudiant' }}
            </a>
        </div>
    </div>

    {{-- Lien d'activation après création --}}
    @if(session('activation_link'))
        <div class="mb-6 bg-blue-50 border border-blue-200 rounded-xl p-4">
            <p class="text-sm font-medium text-blue-800 mb-2">
                Compte créé pour <strong>{{ session('new_user_name') }}</strong>. Partagez ce lien d'activation :
            </p>
            <div class="flex items-center gap-2">
                <input type="text" readonly
                       value="{{ session('activation_link') }}"
                       class="flex-1 text-xs bg-white border rounded-lg px-3 py-2 font-mono"
                       onclick="this.select()">
                <button onclick="navigator.clipboard.writeText('{{ session('activation_link') }}')"
                        class="bg-blue-600 text-white px-3 py-2 rounded-lg text-xs hover:bg-blue-700">
                    Copier
                </button>
            </div>
        </div>
    @endif

    @if($users->isEmpty())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-10 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            <p class="text-sm text-gray-500">
                @if($search)
                    Aucun résultat pour « {{ $search }} »
                @else
                    Aucun {{ $role === 'teacher' ? 'professeur' : 'étudiant' }} pour l'instant.
                @endif
            </p>
        </div>
    @else
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide">Utilisateur</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide hidden sm:table-cell">Email</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide">Statut</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500 text-xs uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($users as $user)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($user->avatarUrl())
                                        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
                                             class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                                    @else
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                                             style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                                            {{ $user->initials() }}
                                        </div>
                                    @endif
                                    <span class="font-medium text-gray-800">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-gray-500 hidden sm:table-cell">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                @if($user->activated_at)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>
                                        Activé
                                    </span>
                                @elseif($user->activation_token)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-yellow-50 text-yellow-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-yellow-400 inline-block"></span>
                                        En attente
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-50 text-gray-500">–</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($user->activation_token && !$user->activated_at)
                                    <a href="{{ route('activate.show', $user->activation_token) }}"
                                       target="_blank"
                                       class="text-brand-700 hover:underline text-xs mr-3">
                                        Lien d'activation
                                    </a>
                                @endif
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                      class="inline"
                                      onsubmit="return confirm('Supprimer ce compte ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs">
                                        Supprimer
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($users->hasPages())
            <div class="mt-4">
                {{ $users->links() }}
            </div>
        @endif
    @endif
@endsection
