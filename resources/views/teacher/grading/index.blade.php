@extends('layouts.teacher')

@section('title', 'Corrections — ' . $exam->title)

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.exams.show', $exam) }}" class="text-sm text-gray-500 hover:underline">
            &larr; Retour à {{ $exam->title }}
        </a>
    </div>

    @if($assignments->isEmpty())
        <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400">
            Cet examen n'est assigné à aucune classe.
        </div>
    @else
        @foreach($assignments as $assignment)
            <div class="bg-white rounded shadow-sm mb-4 overflow-hidden">
                <div class="px-5 py-3 bg-gray-50 border-b flex items-center justify-between">
                    <div class="font-medium text-gray-800 text-sm">{{ $assignment->classroom->name }}</div>
                    <div class="text-xs text-gray-400">
                        @if($assignment->mode === 'deadline')
                            Limite : {{ $assignment->deadline_at?->format('d/m/Y H:i') ?? '—' }}
                        @else
                            Créneau : {{ $assignment->starts_at?->format('d/m H:i') }} → {{ $assignment->ends_at?->format('d/m H:i') }}
                        @endif
                        &bull; {{ $assignment->attempts->count() }} copie(s)
                    </div>
                </div>

                @if($assignment->attempts->isEmpty())
                    <p class="px-5 py-4 text-sm text-gray-400">Aucune copie soumise.</p>
                @else
                    <table class="w-full text-sm">
                        <thead class="text-xs uppercase tracking-wide text-gray-400 border-b">
                            <tr>
                                <th class="px-5 py-2 text-left">Étudiant</th>
                                <th class="px-5 py-2 text-left">Soumis le</th>
                                <th class="px-5 py-2 text-left">Score</th>
                                <th class="px-5 py-2 text-left"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach($assignment->attempts as $attempt)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3 font-medium text-gray-800">{{ $attempt->student->name }}</td>
                                    <td class="px-5 py-3 text-gray-500">{{ $attempt->finished_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-5 py-3">
                                        @if($attempt->score !== null)
                                            <span class="font-medium">{{ $attempt->score }} / {{ $exam->totalPoints() }}</span>
                                        @else
                                            <span class="text-orange-400">À corriger</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        @if($attempt->graded_at)
                                            <span class="inline-flex items-center gap-1 text-xs text-green-700 bg-green-50 px-2 py-0.5 rounded-full">
                                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>
                                                Note publiée
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-xs text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">
                                                Non publiée
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        <a href="{{ route('teacher.grading.show', [$exam, $attempt]) }}"
                                           class="text-gray-600 hover:underline">Voir la copie</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endforeach
    @endif
@endsection
