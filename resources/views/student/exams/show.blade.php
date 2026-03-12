@extends('layouts.student')

@section('title', $assignment->exam->title)

@section('content')
    <div class="mb-4">
        <a href="{{ route('student.assignments.index') }}" class="text-sm text-gray-500 hover:underline">
            &larr; Mes examens
        </a>
    </div>

    <div class="max-w-2xl">

        <div class="bg-white rounded shadow-sm p-6 mb-4">
            <h2 class="text-2xl font-bold text-gray-800 mb-1">{{ $assignment->exam->title }}</h2>
            <div class="text-xs text-gray-400 mb-4">{{ $assignment->classroom->name }}</div>

            @if($assignment->exam->description)
                <p class="text-gray-600 text-sm mb-5 leading-relaxed">{{ $assignment->exam->description }}</p>
            @endif

            {{-- Statistiques --}}
            <div class="grid grid-cols-3 gap-4 mb-5">
                <div class="bg-gray-50 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-800">{{ $assignment->effectiveDuration() }}</div>
                    <div class="text-xs text-gray-500 mt-1">minutes</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-800">{{ $assignment->exam->questions->count() }}</div>
                    <div class="text-xs text-gray-500 mt-1">questions</div>
                </div>
                <div class="bg-gray-50 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-800">{{ $assignment->exam->totalPoints() }}</div>
                    <div class="text-xs text-gray-500 mt-1">points au total</div>
                </div>
            </div>

            {{-- Créneau / délai --}}
            <div class="bg-gray-50 border rounded-lg p-4 text-sm text-gray-600 mb-5">
                @if($assignment->mode === 'deadline')
                    @if($assignment->available_from)
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-gray-400">Disponible dès :</span>
                            <strong>{{ $assignment->available_from->format('d/m/Y à H:i') }}</strong>
                        </div>
                    @endif
                    <div class="flex items-center gap-2">
                        <span class="text-gray-400">À rendre avant :</span>
                        <strong>{{ $assignment->deadline_at?->format('d/m/Y à H:i') ?? '—' }}</strong>
                    </div>
                @else
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-gray-400">Début :</span>
                        <strong>{{ $assignment->starts_at?->format('d/m/Y à H:i') }}</strong>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-gray-400">Fin :</span>
                        <strong>{{ $assignment->ends_at?->format('d/m/Y à H:i') }}</strong>
                    </div>
                @endif
            </div>

            {{-- Consignes --}}
            <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 text-sm text-blue-800 mb-5">
                <div class="font-medium mb-2">Consignes</div>
                <ul class="space-y-1 list-disc list-inside">
                    <li>Une fois démarré, le chronomètre ne peut pas être mis en pause.</li>
                    <li>Vos réponses sont sauvegardées automatiquement.</li>
                    <li>L'examen se soumettra automatiquement à la fin du temps imparti.</li>
                    <li>Une fois soumis, vous ne pouvez plus modifier vos réponses.</li>
                    <li>Restez sur cet onglet pendant toute la durée de l'examen.</li>
                </ul>
            </div>

            @if($attempt && $attempt->isFinished())
                @if($attempt->isScoreVisible())
                    <div class="bg-green-50 border border-green-200 rounded-lg p-5">
                        <div class="font-medium text-green-800 mb-1">Examen corrigé</div>
                        <p class="text-sm text-green-700">
                            Soumis le {{ $attempt->finished_at->format('d/m/Y à H:i') }}.
                            Score : <strong>{{ $attempt->score }} / {{ $assignment->exam->totalPoints() }}</strong>
                        </p>
                        <a href="{{ route('student.attempts.review', $attempt) }}"
                           class="mt-3 inline-block text-xs text-green-700 underline hover:text-green-900">
                            Voir la correction détaillée
                        </a>
                    </div>
                @else
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-5">
                        <div class="font-medium text-blue-800 mb-1">Examen soumis</div>
                        <p class="text-sm text-blue-700">
                            Soumis le {{ $attempt->finished_at->format('d/m/Y à H:i') }}.
                            Votre résultat sera visible une fois validé par le professeur.
                        </p>
                    </div>
                @endif

            @elseif($attempt && !$attempt->isFinished())
                <div class="bg-orange-50 border border-orange-200 rounded-lg p-4 text-sm text-orange-800 mb-4">
                    Vous avez un examen en cours — le chronomètre tourne.
                </div>
                <a href="{{ route('student.attempts.take', $attempt) }}"
                   class="inline-block bg-gray-900 text-white px-6 py-2.5 rounded text-sm hover:bg-gray-700 font-medium">
                    Reprendre l'examen
                </a>

            @elseif($assignment->isAccessibleNow())
                <form method="POST" action="{{ route('student.assignments.start', $assignment) }}">
                    @csrf
                    <button type="submit"
                            class="w-full bg-gray-900 text-white py-3 rounded-lg text-sm font-medium hover:bg-gray-700 transition-colors">
                        Commencer l'examen
                    </button>
                </form>

            @else
                <div class="bg-gray-50 border rounded-lg p-4 text-sm text-gray-500 text-center">
                    {{ $assignment->statusLabel() }}
                </div>
            @endif
        </div>

        {{-- Composition de l'examen --}}
        @php $types = $assignment->exam->questions->groupBy('type'); @endphp
        @if($types->isNotEmpty())
            <div class="bg-white rounded shadow-sm p-5">
                <div class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-3">Composition de l'examen</div>
                <div class="flex gap-5 flex-wrap">
                    @if($types->has('qcm'))
                        <div class="text-sm text-gray-600"><span class="font-medium text-gray-800">{{ $types['qcm']->count() }}</span> QCM</div>
                    @endif
                    @if($types->has('text'))
                        <div class="text-sm text-gray-600"><span class="font-medium text-gray-800">{{ $types['text']->count() }}</span> question(s) rédigée(s)</div>
                    @endif
                    @if($types->has('code'))
                        <div class="text-sm text-gray-600"><span class="font-medium text-gray-800">{{ $types['code']->count() }}</span> question(s) de code</div>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
