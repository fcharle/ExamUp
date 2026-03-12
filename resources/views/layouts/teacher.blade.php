<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'ExamUp') }} — Enseignant</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-50 font-sans antialiased">

{{-- Sidebar fixe --}}
<aside class="fixed inset-y-0 left-0 w-64 bg-white border-r border-gray-100 flex flex-col z-20 overflow-y-auto shadow-sm">

    {{-- Logo / Brand --}}
    <div class="px-5 py-5 border-b border-gray-100 flex-shrink-0">
        <a href="{{ route('teacher.dashboard') }}" class="flex flex-col items-start gap-0.5">
            <img src="{{ asset('images/logo/logo_examUp_trimmed.png') }}"
                 alt="ExamUp"
                 class="w-full h-auto object-contain" style="max-height:52px">
            <span class="text-xs text-gray-400">Espace enseignant</span>
        </a>
    </div>

    <nav class="px-3 py-4 space-y-0.5 flex-1">
        <a href="{{ route('teacher.dashboard') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.dashboard') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Dashboard
        </a>

        <a href="{{ route('teacher.exams.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.exams.*') && !request()->routeIs('teacher.exams.create') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Mes examens
        </a>

        <a href="{{ route('teacher.exams.create') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.exams.create') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4v16m8-8H4"/>
            </svg>
            Créer un examen
        </a>

        <a href="{{ route('teacher.question-bank.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.question-bank.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
            </svg>
            Banque de questions
        </a>

        <a href="{{ route('teacher.classrooms.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.classrooms.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Mes classes
        </a>

        <a href="{{ route('teacher.students.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.students.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            Mes élèves
        </a>

        <a href="{{ route('teacher.tips.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.tips.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
            Conseils d'apprentissage
        </a>

        @php
            $unreadMessagesCount = auth()->user()->unreadMessagesCount();
        @endphp

        <a href="{{ route('messages.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('messages.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            <span class="flex-1">Messages</span>
            @if($unreadMessagesCount > 0)
                <span class="ml-auto inline-flex items-center justify-center w-5 h-5 rounded-full text-[10px] font-bold text-white"
                      style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                    {{ $unreadMessagesCount > 99 ? '99+' : $unreadMessagesCount }}
                </span>
            @endif
        </a>

        @php
            $pendingCorrectionsCount = \App\Models\ExamAttempt::whereHas('assignment.exam', fn($q) => $q->where('teacher_id', auth()->id()))
                ->whereNotNull('finished_at')
                ->whereNull('graded_at')
                ->count();
        @endphp

        <a href="{{ route('teacher.corrections.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('teacher.corrections.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            <span class="flex-1">Corrections</span>
            @if($pendingCorrectionsCount > 0)
                <span class="ml-auto inline-flex items-center justify-center w-5 h-5 rounded-full text-[10px] font-bold text-white"
                      style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                    {{ $pendingCorrectionsCount > 99 ? '99+' : $pendingCorrectionsCount }}
                </span>
            @endif
        </a>
    </nav>

    {{-- User section --}}
    <div class="px-3 py-3 border-t border-gray-100 flex-shrink-0">
        <a href="{{ route('profile.show') }}"
           class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-gray-50 transition-colors {{ request()->routeIs('profile.*') ? 'bg-gray-50' : '' }}">
            @if(auth()->user()->avatarUrl())
                <img src="{{ auth()->user()->avatarUrl() }}"
                     alt="{{ auth()->user()->name }}"
                     class="w-8 h-8 rounded-full object-cover flex-shrink-0 ring-2 ring-brand-100">
            @else
                <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                     style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                    {{ auth()->user()->initials() }}
                </div>
            @endif
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800 truncate">{{ auth()->user()->name }}</p>
                <p class="text-xs text-gray-400">Mon profil</p>
            </div>
        </a>

        <form method="POST" action="{{ route('logout') }}" class="mt-0.5">
            @csrf
            <button type="submit"
                    class="w-full text-left flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm text-gray-500 hover:bg-gray-50 hover:text-gray-700 transition-colors">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Déconnexion
            </button>
        </form>
    </div>
</aside>

{{-- Topbar fixe --}}
<header class="fixed top-0 left-64 right-0 z-10 h-14 bg-white border-b border-gray-100 px-6 flex items-center gap-4">
    <h1 class="text-sm font-semibold text-gray-800 flex-shrink-0">
        @yield('title', 'Dashboard')
    </h1>

    <div class="flex-1 flex justify-center">
        <x-search-bar :endpoint="route('teacher.search')" />
    </div>

    <div class="flex items-center gap-3 flex-shrink-0">
        @if(session('success'))
            <div class="text-xs px-3 py-1.5 rounded-lg bg-green-50 text-green-700 border border-green-100">
                {{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div class="text-xs px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-100">
                {{ session('info') }}
            </div>
        @endif

        <x-notification-bell />
    </div>
</header>

{{-- Contenu principal --}}
<div class="ml-64 pt-14 flex flex-col min-h-screen">
    <main class="p-6 flex-1">
        @yield('content')
    </main>
</div>

@stack('scripts')
</body>
</html>
