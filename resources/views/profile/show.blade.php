@php
    $layout = match(auth()->user()->role) {
        'admin'   => 'layouts.admin',
        'teacher' => 'layouts.teacher',
        default   => 'layouts.student',
    };
@endphp

@extends($layout)

@section('title', 'Mon profil')

@section('content')
<div class="max-w-3xl mx-auto space-y-5">

    {{-- Header card --}}
    <div class="bg-white rounded shadow-sm p-6 flex items-center gap-5">
        {{-- Avatar --}}
        <div class="flex-shrink-0">
            @if($user->avatarUrl())
                <img src="{{ $user->avatarUrl() }}"
                     alt="{{ $user->name }}"
                     class="w-20 h-20 rounded-full object-cover border-2 border-gray-200">
            @else
                <div class="w-20 h-20 rounded-full bg-gray-900 flex items-center justify-center text-white text-2xl font-bold select-none">
                    {{ $user->initials() }}
                </div>
            @endif
        </div>

        <div class="flex-1 min-w-0">
            <h2 class="text-xl font-bold text-gray-900 truncate">{{ $user->name }}</h2>
            <p class="text-sm text-gray-500 mt-0.5">{{ $user->email }}</p>
            <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full text-xs font-medium
                {{ $user->isAdmin() ? 'bg-purple-100 text-purple-700' : ($user->isTeacher() ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700') }}">
                {{ $user->isAdmin() ? 'Administrateur' : ($user->isTeacher() ? 'Enseignant' : 'Étudiant') }}
            </span>
        </div>

        <a href="{{ route('profile.edit') }}"
           class="flex-shrink-0 bg-gray-900 text-white px-4 py-2 rounded text-sm hover:bg-gray-700">
            Modifier le profil
        </a>
    </div>

    {{-- Admin --}}
    @if($user->isAdmin())
        <div class="bg-white rounded shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Plateforme</h3>
            <div class="grid grid-cols-3 gap-4">
                <div class="text-center p-4 bg-gray-50 rounded">
                    <p class="text-3xl font-bold text-gray-900">{{ $usersCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Utilisateurs</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded">
                    <p class="text-3xl font-bold text-gray-900">{{ $teachersCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Professeurs</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded">
                    <p class="text-3xl font-bold text-gray-900">{{ $studentsCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Étudiants</p>
                </div>
            </div>
            <p class="mt-4 text-xs text-gray-400">Accès complet à l'administration de la plateforme.</p>
        </div>

    {{-- Teacher --}}
    @elseif($user->isTeacher())
        <div class="bg-white rounded shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Activité</h3>
            <div class="grid grid-cols-2 gap-4 mb-5">
                <div class="text-center p-4 bg-gray-50 rounded">
                    <p class="text-3xl font-bold text-gray-900">{{ $examsCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Examens créés</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded">
                    <p class="text-3xl font-bold text-gray-900">{{ $classroomsCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Classes</p>
                </div>
            </div>

            @if($subjects->isNotEmpty())
                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Matières enseignées</h4>
                <div class="flex flex-wrap gap-2">
                    @foreach($subjects as $subject)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                            <span class="w-2 h-2 rounded-full flex-shrink-0" style="background-color: {{ $subject->color }}"></span>
                            {{ $subject->name }}
                        </span>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-400">Aucune matière assignée pour l'instant.</p>
            @endif
        </div>

    {{-- Student --}}
    @elseif($user->isStudent())
        <div class="bg-white rounded shadow-sm p-6">
            <h3 class="text-sm font-semibold text-gray-700 mb-4 uppercase tracking-wide">Parcours</h3>
            <div class="grid grid-cols-2 gap-4 mb-5">
                <div class="text-center p-4 bg-gray-50 rounded">
                    <p class="text-3xl font-bold text-gray-900">{{ $attemptsCount }}</p>
                    <p class="text-xs text-gray-500 mt-1">Examens passés</p>
                </div>
                <div class="text-center p-4 bg-gray-50 rounded">
                    @if($average !== null)
                        <p class="text-3xl font-bold {{ $average >= 10 ? 'text-green-600' : 'text-red-500' }}">{{ $average }}/20</p>
                    @else
                        <p class="text-3xl font-bold text-gray-300">—</p>
                    @endif
                    <p class="text-xs text-gray-500 mt-1">Moyenne générale</p>
                </div>
            </div>

            @if($classrooms->isNotEmpty())
                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Mes classes</h4>
                <div class="space-y-2">
                    @foreach($classrooms as $classroom)
                        <div class="flex items-center justify-between py-2 border-b last:border-0">
                            <span class="text-sm font-medium text-gray-800">{{ $classroom->name }}</span>
                            @if($classroom->subjects->isNotEmpty())
                                <div class="flex flex-wrap gap-1 justify-end">
                                    @foreach($classroom->subjects as $subject)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">
                                            <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $subject->color }}"></span>
                                            {{ $subject->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-400">Aucune classe pour l'instant.</p>
            @endif
        </div>
    @endif

</div>
@endsection
