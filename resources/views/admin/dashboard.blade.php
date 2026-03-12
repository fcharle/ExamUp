@extends('layouts.admin')

@section('title', 'Tableau de bord')

@section('content')

{{-- Stat cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

    {{-- Professeurs --}}
    <a href="{{ route('admin.users.index', ['role' => 'teacher']) }}"
       class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 hover:shadow-md transition-shadow group">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0"
             style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800">{{ $teacherCount }}</div>
            <div class="text-xs text-gray-500">Professeurs</div>
        </div>
    </a>

    {{-- Étudiants --}}
    <a href="{{ route('admin.users.index', ['role' => 'student']) }}"
       class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 hover:shadow-md transition-shadow group">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 bg-purple-100">
            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800">{{ $studentCount }}</div>
            <div class="text-xs text-gray-500">Étudiants</div>
        </div>
    </a>

    {{-- Classes --}}
    <a href="{{ route('admin.classrooms.index') }}"
       class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4 hover:shadow-md transition-shadow group">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 bg-amber-100">
            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800">{{ $classroomCount }}</div>
            <div class="text-xs text-gray-500">Classes</div>
        </div>
    </a>

    {{-- Examens --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center gap-4">
        <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 bg-green-100">
            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <div>
            <div class="text-2xl font-bold text-gray-800">{{ $examCount }}</div>
            <div class="text-xs text-gray-500">Examens créés</div>
        </div>
    </div>
</div>

{{-- Secondary stats + actions --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">

    {{-- Examens publiés --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center justify-between">
        <div>
            <div class="text-xl font-bold text-gray-800">{{ $publishedExams }}</div>
            <div class="text-xs text-gray-500">Examens publiés</div>
        </div>
        <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-50 text-green-700">En ligne</span>
    </div>

    {{-- Assignations actives --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center justify-between">
        <div>
            <div class="text-xl font-bold text-gray-800">{{ $activeAssignments }}</div>
            <div class="text-xs text-gray-500">Assignations actives</div>
        </div>
        <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700">En cours</span>
    </div>

    {{-- Comptes en attente --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 flex items-center justify-between">
        <div>
            <div class="text-xl font-bold text-gray-800">{{ $pendingUsers }}</div>
            <div class="text-xs text-gray-500">Comptes non activés</div>
        </div>
        @if($pendingUsers > 0)
            <span class="px-2 py-1 rounded-full text-xs font-medium bg-yellow-50 text-yellow-700">En attente</span>
        @else
            <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-50 text-gray-500">Aucun</span>
        @endif
    </div>
</div>

{{-- Two columns: recent users + recent attempts --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">

    {{-- Derniers utilisateurs --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-50 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-700">Derniers inscrits</h2>
            <a href="{{ route('admin.users.index') }}" class="text-xs text-brand-700 hover:underline">Voir tous</a>
        </div>
        @if($recentUsers->isEmpty())
            <div class="px-5 py-6 text-center text-sm text-gray-400">Aucun utilisateur.</div>
        @else
            <ul class="divide-y divide-gray-50">
                @foreach($recentUsers as $u)
                    <li class="px-5 py-3 flex items-center gap-3">
                        @if($u->avatarUrl())
                            <img src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}"
                                 class="w-8 h-8 rounded-full object-cover flex-shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                                 style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                                {{ $u->initials() }}
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $u->name }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $u->email }}</p>
                        </div>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-medium
                            {{ $u->role === 'teacher' ? 'bg-indigo-100 text-indigo-700' : 'bg-purple-100 text-purple-700' }}">
                            {{ $u->role === 'teacher' ? 'Prof' : 'Étudiant' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Dernières soumissions --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="px-5 py-4 border-b border-gray-50">
            <h2 class="text-sm font-semibold text-gray-700">Dernières soumissions</h2>
        </div>
        @if($recentAttempts->isEmpty())
            <div class="px-5 py-6 text-center text-sm text-gray-400">Aucune soumission récente.</div>
        @else
            <ul class="divide-y divide-gray-50">
                @foreach($recentAttempts as $attempt)
                    <li class="px-5 py-3 flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                             style="background: linear-gradient(135deg, #7c3aed, #a855f7)">
                            {{ $attempt->student?->initials() ?? '?' }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">
                                {{ $attempt->student?->name ?? '–' }}
                            </p>
                            <p class="text-xs text-gray-400 truncate">
                                {{ $attempt->assignment?->exam?->title ?? '–' }}
                            </p>
                        </div>
                        @if($attempt->score !== null)
                            <span class="text-xs font-semibold text-gray-700">{{ $attempt->score }} pts</span>
                        @else
                            <span class="text-xs text-gray-400">–</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

{{-- Quick actions --}}
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
    <h2 class="text-sm font-semibold text-gray-700 mb-4">Actions rapides</h2>
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('admin.users.create', ['role' => 'teacher']) }}"
           class="btn-primary text-xs px-4 py-2">
            + Ajouter un professeur
        </a>
        <a href="{{ route('admin.users.create', ['role' => 'student']) }}"
           class="btn-primary text-xs px-4 py-2">
            + Ajouter un étudiant
        </a>
        <a href="{{ route('admin.classrooms.create') }}"
           class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-medium border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors">
            + Créer une classe
        </a>
        <a href="{{ route('admin.subjects.index') }}"
           class="inline-flex items-center px-4 py-2 rounded-lg text-xs font-medium border border-gray-200 text-gray-700 hover:bg-gray-50 transition-colors">
            Gérer les matières
        </a>
    </div>
</div>

@endsection
