<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'ExamUp') }} — Administration</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-50 font-sans antialiased">

{{-- Sidebar fixe --}}
<aside class="fixed inset-y-0 left-0 w-64 bg-white border-r border-gray-100 flex flex-col z-20 overflow-y-auto shadow-sm">

    {{-- Logo / Brand --}}
    <div class="px-5 py-5 border-b border-gray-100 flex-shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-start gap-0.5">
            <img src="{{ asset('images/logo/logo_examUp_trimmed.png') }}"
                 alt="ExamUp"
                 class="w-full h-auto object-contain" style="max-height:52px">
            <span class="text-xs text-gray-400">Administration</span>
        </a>
    </div>

    <nav class="px-3 py-4 space-y-0.5 flex-1">
        <a href="{{ route('admin.dashboard') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('admin.dashboard') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Tableau de bord
        </a>

        <a href="{{ route('admin.users.index', ['role' => 'teacher']) }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('admin.users.*') && request()->query('role') === 'teacher' ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Professeurs
        </a>

        <a href="{{ route('admin.users.index', ['role' => 'student']) }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('admin.users.*') && request()->query('role') === 'student' ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            Étudiants
        </a>

        <a href="{{ route('admin.subjects.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('admin.subjects.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            Matières
        </a>

        <a href="{{ route('admin.classrooms.index') }}"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors
           {{ request()->routeIs('admin.classrooms.*') ? 'bg-brand-50 text-brand-700' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            Classes
        </a>

        @php $unreadMessagesCount = auth()->user()->unreadMessagesCount(); @endphp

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
<header class="fixed top-0 left-64 right-0 z-10 h-14 bg-white border-b border-gray-100 px-6 flex items-center justify-between">
    <h1 class="text-sm font-semibold text-gray-800">
        @yield('title', 'Administration')
    </h1>

    <div class="flex-1 flex justify-center px-6">
        <x-search-bar :endpoint="route('admin.search')" />
    </div>

    <div class="flex items-center gap-3">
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
