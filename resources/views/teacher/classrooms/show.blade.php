@extends('layouts.teacher')

@section('title', $classroom->name)

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.classrooms.index') }}" class="text-sm text-gray-400 hover:text-gray-600">← Mes classes</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Étudiants (lecture seule) --}}
        <div class="bg-white rounded shadow-sm p-5">
            <h2 class="font-medium text-gray-800 mb-4">
                Étudiants
                <span class="ml-1 text-sm font-normal text-gray-400">({{ $classroom->students->count() }})</span>
            </h2>

            @if($classroom->students->isEmpty())
                <p class="text-gray-400 text-sm italic">Aucun étudiant dans cette classe.</p>
            @else
                <ul class="divide-y">
                    @foreach($classroom->students as $student)
                        <li class="py-3 flex items-center gap-3">
                            @if($student->avatarUrl())
                                <img src="{{ $student->avatarUrl() }}"
                                     alt="{{ $student->name }}"
                                     class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                            @else
                                <div class="w-9 h-9 rounded-full bg-gray-100 flex items-center justify-center text-gray-600 text-xs font-bold flex-shrink-0 select-none">
                                    {{ $student->initials() }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-gray-800 truncate">{{ $student->name }}</div>
                                <div class="text-xs text-gray-400 truncate">{{ $student->email }}</div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Examens assignés --}}
        <div class="bg-white rounded shadow-sm p-5">
            <h2 class="font-medium text-gray-800 mb-4">
                Examens assignés
                <span class="ml-1 text-sm font-normal text-gray-400">({{ $classroom->assignments->count() }})</span>
            </h2>

            @if($classroom->assignments->isEmpty())
                <p class="text-gray-400 text-sm italic">Aucun examen assigné à cette classe.</p>
            @else
                <ul class="divide-y">
                    @foreach($classroom->assignments as $assignment)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-gray-800 truncate">
                                        {{ $assignment->exam->title }}
                                    </div>
                                    <div class="text-xs text-gray-400 mt-0.5">
                                        @if($assignment->mode === 'deadline')
                                            Limite : {{ $assignment->deadline_at?->format('d/m/Y H:i') ?? '—' }}
                                        @else
                                            Créneau :
                                            {{ $assignment->starts_at?->format('d/m H:i') ?? '—' }}
                                            →
                                            {{ $assignment->ends_at?->format('d/m H:i') ?? '—' }}
                                        @endif
                                    </div>
                                </div>
                                <div class="flex gap-2 text-xs flex-shrink-0">
                                    <a href="{{ route('teacher.assignments.edit', $assignment) }}"
                                       class="text-gray-500 hover:underline">Modifier</a>
                                    <form method="POST"
                                          action="{{ route('teacher.assignments.destroy', $assignment) }}"
                                          onsubmit="return confirm('Supprimer cette assignation ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-400 hover:underline">Retirer</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endsection
