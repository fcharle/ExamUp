@extends('layouts.teacher')

@section('title', $exam->title)

@push('styles')
<style>
[x-cloak] { display: none !important; }
</style>
@endpush

@section('content')
<div x-data="{ tab: '{{ request('tab', 'questions') }}' }">

    {{-- Header --}}
    <div class="bg-white rounded shadow-sm p-5 mb-5">
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-3 flex-wrap mb-1">
                    <a href="{{ route('teacher.exams.index') }}" class="text-xs text-gray-400 hover:text-gray-600">← Examens</a>
                    <h1 class="text-lg font-semibold text-gray-800">{{ $exam->title }}</h1>
                    <span class="text-xs px-2 py-0.5 rounded-full {{ $exam->status === 'published' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-600' }}">
                        {{ $exam->status === 'published' ? 'Publié' : 'Brouillon' }}
                    </span>
                </div>
                @if($exam->description)
                    <p class="text-sm text-gray-500 mb-2">{{ $exam->description }}</p>
                @endif
                <div class="flex items-center gap-4 text-xs text-gray-400 flex-wrap">
                    @if($exam->subject)
                        <span class="font-medium text-gray-500">{{ $exam->subject->name }}</span>
                    @endif
                    <span>{{ $exam->questions->count() }} question{{ $exam->questions->count() !== 1 ? 's' : '' }}</span>
                    <span>{{ $exam->duration }} min</span>
                    <span>{{ $exam->totalPoints() }} pts</span>
                    @if($exam->question_count)
                        <span class="text-blue-500">{{ $exam->question_count }} tirées / étudiant</span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 flex-shrink-0">
                <a href="{{ route('teacher.exams.edit', $exam) }}"
                   class="border px-3 py-1.5 rounded text-sm text-gray-600 hover:bg-gray-50">Modifier</a>
                <a href="{{ route('teacher.exams.assign.create', $exam) }}"
                   class="bg-gray-900 text-white px-3 py-1.5 rounded text-sm hover:bg-gray-700">Assigner</a>
            </div>
        </div>
    </div>

    {{-- Tab navigation --}}
    <div class="flex items-center gap-1 mb-5 border-b border-gray-200">
        <button type="button" @click="tab = 'questions'"
                :class="tab === 'questions' ? 'border-b-2 border-gray-900 text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2.5 text-sm font-medium -mb-px transition-colors">
            Questions
            <span class="ml-1 text-xs {{ $exam->questions->isEmpty() ? 'text-gray-400' : 'text-gray-500' }}">
                ({{ $exam->questions->count() }})
            </span>
        </button>
        <button type="button" @click="tab = 'assignments'"
                :class="tab === 'assignments' ? 'border-b-2 border-gray-900 text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2.5 text-sm font-medium -mb-px transition-colors">
            Assignations
            <span class="ml-1 text-xs text-gray-400">({{ $exam->assignments->count() }})</span>
        </button>
        <button type="button" @click="tab = 'stats'"
                :class="tab === 'stats' ? 'border-b-2 border-gray-900 text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2.5 text-sm font-medium -mb-px transition-colors">
            Statistiques
            @if($stats)
                <span class="ml-1 text-xs text-gray-400">({{ $stats['count'] }})</span>
            @endif
        </button>
        <button type="button" @click="tab = 'grading'"
                :class="tab === 'grading' ? 'border-b-2 border-gray-900 text-gray-900' : 'text-gray-500 hover:text-gray-700'"
                class="px-4 py-2.5 text-sm font-medium -mb-px transition-colors">
            Corrections
            @if($pendingCount > 0)
                <span class="ml-1 text-xs bg-orange-100 text-orange-600 px-1.5 py-0.5 rounded-full">{{ $pendingCount }}</span>
            @endif
        </button>
    </div>

    {{-- ============================================================ --}}
    {{-- TAB: Questions                                               --}}
    {{-- ============================================================ --}}
    <div x-show="tab === 'questions'">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-medium text-gray-700">{{ $exam->questions->count() }} question{{ $exam->questions->count() !== 1 ? 's' : '' }} dans cet examen</h2>
            <div class="flex gap-2">
                <a href="{{ route('teacher.exams.questions.index', $exam) }}"
                   class="text-sm border border-gray-300 text-gray-600 px-3 py-1.5 rounded hover:bg-gray-50">
                    Banque de questions
                </a>
                <a href="{{ route('teacher.questions.create', $exam) }}"
                   class="text-sm bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-gray-700">
                    + Ajouter une question
                </a>
            </div>
        </div>

        @if($exam->questions->isEmpty())
            <div class="bg-white rounded shadow-sm p-12 text-center text-gray-400">
                <p class="text-sm mb-4">Aucune question dans cet examen.</p>
                <div class="flex justify-center gap-2">
                    <a href="{{ route('teacher.questions.create', $exam) }}"
                       class="text-sm border border-gray-300 text-gray-600 px-4 py-2 rounded hover:bg-gray-50">
                        + Créer une question
                    </a>
                    <a href="{{ route('teacher.exams.questions.index', $exam) }}"
                       class="text-sm border border-gray-300 text-gray-600 px-4 py-2 rounded hover:bg-gray-50">
                        Importer depuis la banque
                    </a>
                </div>
            </div>
        @else
            <div class="space-y-3">
                @foreach($exam->questions as $index => $question)
                    <div class="bg-white rounded shadow-sm p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap mb-1">
                                    <span class="w-5 h-5 flex-shrink-0 rounded-full bg-gray-100 text-gray-500 text-xs flex items-center justify-center font-medium">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="text-sm font-medium text-gray-800">{{ $question->title }}</span>
                                    <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-500 font-medium uppercase">
                                        {{ $question->type }}
                                        @if($question->type === 'code' && $question->language)
                                            — {{ $question->language }}
                                        @endif
                                    </span>
                                    @if($question->category)
                                        <span class="text-xs text-gray-400">{{ $question->category }}</span>
                                    @endif
                                    @if($question->difficulty)
                                        <span class="text-xs {{ $question->difficulty === 'easy' ? 'text-green-600' : ($question->difficulty === 'hard' ? 'text-red-500' : 'text-yellow-600') }}">
                                            {{ ['easy' => 'Facile', 'medium' => 'Moyen', 'hard' => 'Difficile'][$question->difficulty] }}
                                        </span>
                                    @endif
                                    <span class="text-xs text-gray-400">{{ $question->points }} pt{{ $question->points !== 1 ? 's' : '' }}</span>
                                </div>

                                <p class="text-sm text-gray-600 pl-7">{{ $question->question_text }}</p>

                                @if($question->type === 'qcm' && $question->answers->isNotEmpty())
                                    <ul class="mt-2 pl-7 space-y-0.5">
                                        @foreach($question->answers as $answer)
                                            <li class="text-xs {{ $answer->is_correct ? 'text-green-600 font-medium' : 'text-gray-400' }}">
                                                {{ $answer->is_correct ? '✓' : '○' }} {{ $answer->answer_text }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                @if($question->type === 'code' && $question->starter_code)
                                    <pre class="mt-2 ml-7 bg-gray-50 border rounded p-3 text-xs text-gray-600 overflow-x-auto">{{ $question->starter_code }}</pre>
                                @endif
                            </div>

                            <div class="flex gap-2 text-sm flex-shrink-0">
                                <a href="{{ route('teacher.questions.edit', [$exam, $question]) }}"
                                   class="text-gray-500 hover:underline">Modifier</a>
                                <form method="POST" action="{{ route('teacher.questions.destroy', [$exam, $question]) }}"
                                      onsubmit="return confirm('Supprimer cette question ?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-red-400 hover:underline">Supprimer</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ============================================================ --}}
    {{-- TAB: Assignations                                            --}}
    {{-- ============================================================ --}}
    <div x-show="tab === 'assignments'" x-cloak>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-medium text-gray-700">Assignations ({{ $exam->assignments->count() }})</h2>
            <a href="{{ route('teacher.exams.assign.create', $exam) }}"
               class="text-sm bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-gray-700">
                + Assigner à une classe
            </a>
        </div>

        @if($exam->assignments->isEmpty())
            <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400 text-sm">
                Cet examen n'est assigné à aucune classe.
                <div class="mt-3">
                    <a href="{{ route('teacher.exams.assign.create', $exam) }}"
                       class="text-sm border border-gray-300 text-gray-600 px-4 py-2 rounded hover:bg-gray-50">
                        Assigner maintenant
                    </a>
                </div>
            </div>
        @else
            <div class="space-y-2">
                @foreach($exam->assignments as $assignment)
                    <div class="bg-white rounded shadow-sm px-5 py-4 flex items-center justify-between">
                        <div>
                            <div class="font-medium text-sm text-gray-800">{{ $assignment->classroom->name }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">
                                @if($assignment->mode === 'deadline')
                                    Limite : {{ $assignment->deadline_at?->format('d/m/Y à H:i') ?? '—' }}
                                @else
                                    Créneau : {{ $assignment->starts_at?->format('d/m H:i') }} → {{ $assignment->ends_at?->format('d/m H:i') }}
                                    @if($assignment->duration_override)
                                        &bull; {{ $assignment->duration_override }} min
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-3 text-xs">
                            <a href="{{ route('teacher.assignments.edit', $assignment) }}"
                               class="text-gray-500 hover:underline">Modifier</a>
                            <form method="POST" action="{{ route('teacher.assignments.destroy', $assignment) }}"
                                  onsubmit="return confirm('Supprimer cette assignation ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-400 hover:underline">Retirer</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ============================================================ --}}
    {{-- TAB: Statistiques                                            --}}
    {{-- ============================================================ --}}
    <div x-show="tab === 'stats'" x-cloak>
        @if(!$stats)
            <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400 text-sm">
                Aucune copie soumise pour le moment. Les statistiques apparaîtront dès qu'un étudiant aura terminé l'examen.
            </div>
        @else
            {{-- Global metrics --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
                <div class="bg-white rounded shadow-sm p-4 text-center">
                    <div class="text-2xl font-bold text-gray-900">{{ $stats['count'] }}</div>
                    <div class="text-xs text-gray-500 mt-1">Copies rendues</div>
                </div>
                <div class="bg-white rounded shadow-sm p-4 text-center">
                    <div class="text-2xl font-bold text-gray-900">{{ $stats['average'] }}</div>
                    <div class="text-xs text-gray-500 mt-1">Moyenne / {{ $exam->totalPoints() }} pts</div>
                </div>
                <div class="bg-white rounded shadow-sm p-4 text-center">
                    <div class="text-2xl font-bold text-green-600">{{ $stats['max'] }}</div>
                    <div class="text-xs text-gray-500 mt-1">Meilleure note</div>
                </div>
                <div class="bg-white rounded shadow-sm p-4 text-center">
                    <div class="text-2xl font-bold text-red-500">{{ $stats['min'] }}</div>
                    <div class="text-xs text-gray-500 mt-1">Note la plus basse</div>
                </div>
                @if($stats['pass_rate'] !== null)
                    <div class="bg-white rounded shadow-sm p-4 text-center">
                        <div class="text-2xl font-bold {{ $stats['pass_rate'] >= 50 ? 'text-green-600' : 'text-red-500' }}">
                            {{ $stats['pass_rate'] }} %
                        </div>
                        <div class="text-xs text-gray-500 mt-1">Taux de réussite</div>
                    </div>
                @endif
            </div>

            {{-- Résultats individuels --}}
            <div class="bg-white rounded shadow-sm overflow-hidden mb-5">
                <div class="px-5 py-3 border-b bg-gray-50">
                    <h3 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Résultats individuels</h3>
                </div>
                <div class="divide-y">
                    @foreach($stats['attempts']->sortByDesc('score') as $attempt)
                        <div class="px-5 py-3 flex items-center justify-between text-sm">
                            <span class="text-gray-700">{{ $attempt->student->name }}</span>
                            <div class="flex items-center gap-4">
                                @if($attempt->score !== null)
                                    <span class="font-medium text-gray-800">
                                        {{ $attempt->score }} / {{ $exam->totalPoints() }} pts
                                    </span>
                                    @if($exam->totalPoints() > 0)
                                        <span class="text-xs text-gray-400">
                                            {{ round($attempt->score / $exam->totalPoints() * 20, 1) }}/20
                                        </span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">En attente de correction</span>
                                @endif
                                <a href="{{ route('teacher.grading.show', [$exam, $attempt]) }}"
                                   class="text-xs text-gray-400 hover:underline">Voir</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Par question --}}
            @if(!empty($stats['question_stats']))
                <div class="bg-white rounded shadow-sm overflow-hidden mb-5">
                    <div class="px-5 py-3 border-b bg-gray-50">
                        <h3 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Performance par question</h3>
                    </div>
                    <div class="divide-y">
                        @foreach($stats['question_stats'] as $qs)
                            <div class="px-5 py-3">
                                <div class="flex items-center justify-between">
                                    <div class="flex-1 min-w-0 mr-4">
                                        <div class="text-sm font-medium text-gray-800 truncate">{{ $qs['question']->title }}</div>
                                        <div class="text-xs text-gray-400 mt-0.5">
                                            {{ strtoupper($qs['question']->type) }} &bull;
                                            {{ $qs['responses'] }} réponse{{ $qs['responses'] !== 1 ? 's' : '' }}
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0">
                                        @if($qs['success_rate'] !== null)
                                            <div class="text-sm font-medium {{ $qs['success_rate'] >= 70 ? 'text-green-600' : ($qs['success_rate'] >= 40 ? 'text-yellow-600' : 'text-red-500') }}">
                                                {{ $qs['success_rate'] }} %
                                            </div>
                                            <div class="text-xs text-gray-400">réussite</div>
                                        @elseif($qs['avg_score'] !== null)
                                            <div class="text-sm font-medium text-gray-700">
                                                {{ $qs['avg_score'] }} / {{ $qs['question']->points }}
                                            </div>
                                            <div class="text-xs text-gray-400">moy. points</div>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Lien vers stats complètes --}}
            <div class="text-center">
                <a href="{{ route('teacher.exams.stats', $exam) }}"
                   class="text-sm text-gray-500 hover:underline">
                    Voir l'analyse complète avec analyse IA →
                </a>
            </div>
        @endif
    </div>

    {{-- ============================================================ --}}
    {{-- TAB: Corrections                                             --}}
    {{-- ============================================================ --}}
    <div x-show="tab === 'grading'" x-cloak>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-medium text-gray-700">Corrections</h2>
            <a href="{{ route('teacher.grading.index', $exam) }}"
               class="text-sm bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-gray-700">
                Voir toutes les copies
            </a>
        </div>

        @php
            $submittedAttempts = $stats ? $stats['attempts'] : collect();
        @endphp

        @if($submittedAttempts->isEmpty())
            <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400 text-sm">
                Aucune copie soumise pour le moment.
            </div>
        @else
            <div class="bg-white rounded shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b bg-gray-50 flex items-center justify-between">
                    <h3 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">
                        {{ $submittedAttempts->count() }} copie{{ $submittedAttempts->count() !== 1 ? 's' : '' }} soumise{{ $submittedAttempts->count() !== 1 ? 's' : '' }}
                    </h3>
                    @if($pendingCount > 0)
                        <span class="text-xs bg-orange-100 text-orange-600 px-2 py-1 rounded-full">
                            {{ $pendingCount }} réponse{{ $pendingCount !== 1 ? 's' : '' }} en attente de correction
                        </span>
                    @else
                        <span class="text-xs text-green-600">Toutes les corrections sont à jour</span>
                    @endif
                </div>
                <div class="divide-y">
                    @foreach($submittedAttempts->sortByDesc('finished_at') as $attempt)
                        <a href="{{ route('teacher.grading.show', [$exam, $attempt]) }}"
                           class="flex items-center justify-between px-5 py-3 hover:bg-gray-50 transition-colors">
                            <div>
                                <div class="text-sm font-medium text-gray-800">{{ $attempt->student->name }}</div>
                                <div class="text-xs text-gray-400 mt-0.5">
                                    Soumis {{ $attempt->finished_at->diffForHumans() }}
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                @if($attempt->score !== null)
                                    <span class="text-sm font-medium text-gray-700">
                                        {{ $attempt->score }} / {{ $exam->totalPoints() }} pts
                                    </span>
                                @else
                                    <span class="text-xs text-orange-500">À corriger</span>
                                @endif
                                <span class="text-gray-300">›</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

</div>
@endsection

@push('scripts')
<script>
// Persist tab in URL without reload
document.addEventListener('alpine:init', () => {
    Alpine.effect(() => {});
});
</script>
@endpush
