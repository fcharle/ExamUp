@extends('layouts.teacher')

@section('title', 'Mes classes')

@section('content')
    <div class="mb-6">
        <p class="text-gray-500 text-sm">{{ $classrooms->count() }} classe(s) assignée(s)</p>
    </div>

    @if($classrooms->isEmpty())
        <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400">
            Aucune classe ne vous est assignée pour l'instant.
        </div>
    @else
        <div class="space-y-3">
            @foreach($classrooms as $classroom)
                <div class="bg-white rounded shadow-sm p-5 flex items-center justify-between">
                    <div>
                        <div class="font-medium text-gray-800">{{ $classroom->name }}</div>
                        <div class="text-xs text-gray-400 mt-1">{{ $classroom->students_count }} étudiant(s)</div>
                    </div>

                    <a href="{{ route('teacher.classrooms.show', $classroom) }}"
                       class="text-sm text-gray-600 hover:underline">
                        Voir
                    </a>
                </div>
            @endforeach
        </div>
    @endif
@endsection
