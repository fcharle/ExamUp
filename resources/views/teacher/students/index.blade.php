@extends('layouts.teacher')

@section('title', 'Mes élèves')

@section('content')
<div class="space-y-8">

    @if($classrooms->isEmpty())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-10 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            <p class="text-sm text-gray-500">Vous n'avez aucune classe active pour le moment.</p>
            <p class="text-xs text-gray-400 mt-1">Les élèves de vos classes actives apparaîtront ici.</p>
        </div>
    @else
        @foreach($classrooms as $classroom)
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">

                {{-- En-tête classe --}}
                <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-gray-800">{{ $classroom->name }}</h2>
                        <div class="flex items-center gap-3 mt-0.5">
                            @if($classroom->school_year)
                                <span class="text-xs text-gray-400">{{ $classroom->school_year }}</span>
                            @endif
                            @if($classroom->starts_at || $classroom->ends_at)
                                <span class="text-xs text-gray-400">
                                    {{ $classroom->starts_at?->format('d/m/Y') ?? '—' }} → {{ $classroom->ends_at?->format('d/m/Y') ?? '—' }}
                                </span>
                            @endif
                            <span class="text-xs bg-green-50 text-green-600 px-2 py-0.5 rounded-full">Active</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-gray-500">{{ $classroom->students->count() }} élève(s)</span>
                        <a href="{{ route('teacher.classrooms.show', $classroom) }}"
                           class="text-xs text-brand-700 hover:underline">Voir la classe</a>
                    </div>
                </div>

                @if($classroom->students->isEmpty())
                    <div class="px-5 py-6 text-center text-sm text-gray-400">
                        Aucun élève dans cette classe.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 p-5">
                        @foreach($classroom->students as $student)
                            <div class="flex items-center gap-3 p-3 rounded-lg border border-gray-100 hover:bg-gray-50 transition-colors">
                                {{-- Avatar --}}
                                @if($student->avatarUrl())
                                    <img src="{{ $student->avatarUrl() }}"
                                         alt="{{ $student->name }}"
                                         class="w-10 h-10 rounded-full object-cover flex-shrink-0 ring-2 ring-gray-100">
                                @else
                                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                                         style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                                        {{ $student->initials() }}
                                    </div>
                                @endif

                                {{-- Infos --}}
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-800 truncate">{{ $student->name }}</p>
                                    <p class="text-xs text-gray-400 truncate">{{ $student->email }}</p>
                                </div>

                                {{-- Message button --}}
                                <form action="{{ route('messages.store') }}" method="POST" class="flex-shrink-0">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $student->id }}">
                                    <button type="submit" title="Envoyer un message"
                                            class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-brand-700 hover:bg-brand-50 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                                  d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach
    @endif

</div>
@endsection
