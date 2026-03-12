@extends('layouts.teacher')

@section('title', 'Statistiques — ' . $exam->title)

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.exams.show', $exam) }}" class="text-sm text-gray-500 hover:underline">
            &larr; {{ $exam->title }}
        </a>
    </div>

    @if($attempts->isEmpty())
        <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400">
            Aucune copie soumise pour le moment. Les statistiques s'afficheront dès qu'un étudiant aura terminé l'examen.
        </div>
    @else

        {{-- Global stats --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded shadow-sm p-5 text-center">
                <div class="text-3xl font-bold text-gray-900">{{ $global['count'] }}</div>
                <div class="text-xs text-gray-500 mt-1">Copies rendues</div>
            </div>
            <div class="bg-white rounded shadow-sm p-5 text-center">
                <div class="text-3xl font-bold text-gray-900">{{ $global['average'] }}</div>
                <div class="text-xs text-gray-500 mt-1">Moyenne / {{ $exam->totalPoints() }} pts</div>
            </div>
            <div class="bg-white rounded shadow-sm p-5 text-center">
                <div class="text-3xl font-bold text-green-600">{{ $global['max'] }}</div>
                <div class="text-xs text-gray-500 mt-1">Note max</div>
            </div>
            <div class="bg-white rounded shadow-sm p-5 text-center">
                <div class="text-3xl font-bold text-red-500">{{ $global['min'] }}</div>
                <div class="text-xs text-gray-500 mt-1">Note min</div>
            </div>
            @if($global['pass_rate'] !== null)
                <div class="bg-white rounded shadow-sm p-5 text-center">
                    <div class="text-3xl font-bold {{ $global['pass_rate'] >= 50 ? 'text-green-600' : 'text-red-500' }}">
                        {{ $global['pass_rate'] }} %
                    </div>
                    <div class="text-xs text-gray-500 mt-1">Taux de réussite</div>
                </div>
            @endif
        </div>

        {{-- Per-question stats --}}
        <div class="bg-white rounded shadow-sm overflow-hidden mb-6">
            <div class="px-5 py-4 border-b">
                <h3 class="font-medium text-gray-800 text-sm">Analyse par question
                    <span class="text-gray-400 font-normal">(triées de la plus difficile à la plus facile)</span>
                </h3>
            </div>
            <div class="divide-y">
                @foreach($questionStats as $stat)
                    <div class="px-5 py-4 flex items-center gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="text-sm font-medium text-gray-800 truncate">{{ $stat['question']->title }}</div>
                            <div class="text-xs text-gray-400 flex gap-3 mt-0.5">
                                <span>{{ strtoupper($stat['question']->type) }}</span>
                                <span>{{ $stat['question']->points }} pt(s)</span>
                                <span>{{ $stat['responses'] }} réponse(s)</span>
                            </div>
                        </div>

                        @if($stat['success_rate'] !== null)
                            <div class="text-right">
                                <div class="text-lg font-semibold {{ $stat['success_rate'] >= 70 ? 'text-green-600' : ($stat['success_rate'] >= 40 ? 'text-yellow-600' : 'text-red-500') }}">
                                    {{ $stat['success_rate'] }} %
                                </div>
                                <div class="text-xs text-gray-400">de réussite</div>
                            </div>
                            <div class="w-24">
                                <div class="w-full bg-gray-100 rounded-full h-2">
                                    <div class="h-2 rounded-full {{ $stat['success_rate'] >= 70 ? 'bg-green-500' : ($stat['success_rate'] >= 40 ? 'bg-yellow-400' : 'bg-red-400') }}"
                                         style="width: {{ $stat['success_rate'] }}%"></div>
                                </div>
                            </div>
                        @else
                            <div class="text-right">
                                <div class="text-sm text-gray-400">Score moyen</div>
                                <div class="text-lg font-semibold text-gray-700">{{ $stat['avg_score'] ?? '—' }}</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Individual results --}}
        <div class="bg-white rounded shadow-sm overflow-hidden mb-6">
            <div class="px-5 py-4 border-b">
                <h3 class="font-medium text-gray-800 text-sm">Résultats individuels</h3>
            </div>
            <div class="divide-y">
                @foreach($attempts->sortByDesc('score') as $attempt)
                    <div class="px-5 py-3 flex items-center justify-between text-sm">
                        <span class="text-gray-700">{{ $attempt->student->name }}</span>
                        <div class="flex items-center gap-4">
                            <span class="text-gray-500">{{ $attempt->finished_at->format('d/m à H:i') }}</span>
                            @if($attempt->score !== null)
                                <span class="font-medium text-gray-900">{{ $attempt->score }} / {{ $exam->totalPoints() }}</span>
                            @else
                                <span class="text-gray-400">En attente</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Analyse IA --}}
        <div class="bg-white rounded shadow-sm p-5"
             x-data="{
                 loading: false,
                 analysis: null,
                 error: null,
                 shown: false,
                 async analyze() {
                     if (this.shown) return;
                     this.loading = true;
                     this.error = null;
                     try {
                         const res = await fetch('{{ route('teacher.ai.analyze-exam', $exam) }}', {
                             headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                         });
                         const data = await res.json();
                         if (!res.ok) throw new Error(data.error ?? 'Erreur serveur');
                         this.analysis = data;
                         this.shown = true;
                     } catch(e) {
                         this.error = e.message;
                     } finally {
                         this.loading = false;
                     }
                 }
             }">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Analyse IA</h3>
                <button type="button" @click="analyze()"
                        :disabled="loading || shown"
                        x-show="!shown"
                        class="inline-flex items-center gap-1.5 text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded hover:bg-gray-50 disabled:opacity-50">
                    <span x-show="!loading">✦ Analyser avec l'IA</span>
                    <span x-show="loading" x-cloak>Analyse en cours…</span>
                </button>
            </div>

            <div x-show="error" x-cloak class="text-sm text-red-500" x-text="error"></div>

            <div x-show="!shown && !loading && !error" class="text-sm text-gray-400">
                Obtenez une analyse pédagogique de vos résultats : points difficiles, lacunes collectives, points forts et recommandations.
            </div>

            <div x-show="analysis" x-cloak class="space-y-4 text-sm">
                <p class="text-gray-700" x-text="analysis?.summary"></p>

                <template x-if="analysis?.difficult_questions?.length">
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Questions difficiles</h4>
                        <ul class="space-y-1">
                            <template x-for="q in analysis.difficult_questions" :key="q.title">
                                <li class="flex items-start gap-2">
                                    <span class="text-red-400 mt-0.5">▸</span>
                                    <span>
                                        <span class="font-medium text-gray-800" x-text="q.title"></span>
                                        <span class="text-gray-500"> — </span>
                                        <span class="text-gray-600" x-text="q.analysis ?? q.reason"></span>
                                    </span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <template x-if="analysis?.weak_concepts?.length">
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Concepts à retravailler</h4>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="concept in analysis.weak_concepts" :key="concept">
                                <span class="px-2.5 py-1 rounded-full text-xs bg-orange-50 text-orange-700 border border-orange-200" x-text="concept"></span>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="analysis?.strengths?.length">
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Points forts de la classe</h4>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="s in analysis.strengths" :key="s">
                                <span class="px-2.5 py-1 rounded-full text-xs bg-green-50 text-green-700 border border-green-200" x-text="s"></span>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="analysis?.recommendations?.length">
                    <div>
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Recommandations pédagogiques</h4>
                        <ul class="space-y-1">
                            <template x-for="rec in analysis.recommendations" :key="rec">
                                <li class="flex items-start gap-2">
                                    <span class="text-indigo-400 mt-0.5">✦</span>
                                    <span class="text-gray-700" x-text="rec"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </div>

    @endif
@endsection
