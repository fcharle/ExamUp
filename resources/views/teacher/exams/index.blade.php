@extends('layouts.teacher')

@section('title', 'Mes examens')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-gray-500">{{ $exams->count() }} examen{{ $exams->count() !== 1 ? 's' : '' }}</p>
        <a href="{{ route('teacher.exams.create') }}"
           class="bg-gray-900 text-white text-sm px-4 py-2 rounded hover:bg-gray-700">
            + Créer un examen
        </a>
    </div>

    @if($exams->isEmpty())
        <div class="bg-white rounded shadow-sm p-12 text-center">
            <p class="text-gray-400 text-sm mb-4">Aucun examen pour l'instant.</p>
            <a href="{{ route('teacher.exams.create') }}"
               class="inline-block bg-gray-900 text-white text-sm px-5 py-2 rounded hover:bg-gray-700">
                Créer votre premier examen
            </a>
        </div>
    @else
        <div class="space-y-2">
            @foreach($exams as $exam)
                <a href="{{ route('teacher.exams.show', $exam) }}"
                   class="block bg-white rounded shadow-sm px-5 py-4 hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-3">
                                <span class="font-medium text-gray-800 truncate">{{ $exam->title }}</span>
                                <span class="flex-shrink-0 text-xs px-2 py-0.5 rounded-full {{ $exam->status === 'published' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-600' }}">
                                    {{ $exam->status === 'published' ? 'Publié' : 'Brouillon' }}
                                </span>
                            </div>
                            <div class="flex items-center gap-4 mt-1.5 text-xs text-gray-400">
                                @if($exam->subject)
                                    <span class="font-medium text-gray-500">{{ $exam->subject->name }}</span>
                                @endif
                                <span>{{ $exam->questions_count }} question{{ $exam->questions_count !== 1 ? 's' : '' }}</span>
                                <span>{{ $exam->duration }} min</span>
                                <span>{{ $exam->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                        <span class="text-gray-300 text-lg ml-4">›</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
@endsection
