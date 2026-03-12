@extends('layouts.teacher')

@section('title', 'Copie de ' . $attempt->student->name)

@section('content')
    <div class="mb-4 flex items-center justify-between">
        @if($fromAssignment)
            <a href="{{ route('teacher.corrections.batch', $fromAssignment) }}" class="text-sm text-gray-500 hover:underline">
                &larr; Retour au lot
            </a>
        @else
            <a href="{{ route('teacher.grading.index', $exam) }}" class="text-sm text-gray-500 hover:underline">
                &larr; Retour aux corrections
            </a>
        @endif

        @if($fromAssignment && $batchPosition)
            <div class="flex items-center gap-3">
                <span class="text-xs text-gray-500">
                    Copie <strong>{{ $batchPosition['current'] }}</strong> / {{ $batchPosition['total'] }}
                    &bull;
                    <span class="text-green-600">{{ $batchPosition['graded'] }} corrigée(s)</span>
                </span>
                <div class="w-32 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                    @php $pct = $batchPosition['total'] > 0 ? round($batchPosition['graded'] / $batchPosition['total'] * 100) : 0; @endphp
                    <div class="h-full rounded-full" style="width:{{ $pct }}%; background:linear-gradient(90deg,#1d4ed8,#0891b2)"></div>
                </div>
                <span class="text-xs font-medium text-gray-600">{{ $pct }}%</span>
            </div>
        @endif
    </div>

    <div class="mb-6 bg-white rounded shadow-sm p-5 flex items-start justify-between gap-4">
        <div class="text-sm text-gray-500">
            Étudiant : <span class="font-medium text-gray-800">{{ $attempt->student->name }}</span> &bull;
            Soumis le {{ $attempt->finished_at->format('d/m/Y à H:i') }} &bull;
            Score actuel : <span class="font-medium">{{ $attempt->score ?? 0 }} / {{ $exam->totalPoints() }}</span>
        </div>

        @if($attempt->events->isNotEmpty())
            @php
                $eventLabels = ['tab_hidden' => 'Changement d\'onglet', 'fullscreen_exit' => 'Sortie plein écran', 'window_blur' => 'Perte de focus', 'copy_attempt' => 'Copie'];
                $grouped = $attempt->events->groupBy('event_type');
            @endphp
            <div class="text-right flex-shrink-0">
                <div class="text-xs text-gray-400 mb-1">Surveillance</div>
                <div class="flex flex-wrap gap-1 justify-end">
                    @foreach($grouped as $type => $events)
                        <span class="px-2 py-0.5 rounded text-xs bg-orange-100 text-orange-700"
                              title="{{ $events->map(fn($e) => $e->occurred_at->format('H:i:s'))->join(', ') }}">
                            {{ $eventLabels[$type] ?? $type }} ×{{ $events->count() }}
                        </span>
                    @endforeach
                </div>
            </div>
        @else
            <div class="text-xs text-green-600 flex-shrink-0">Aucun événement suspect</div>
        @endif
    </div>

    <form method="POST" action="{{ route('teacher.grading.update', [$exam, $attempt]) }}" class="space-y-5">
        @csrf

        @foreach($attempt->studentAnswers as $studentAnswer)
            @php $question = $studentAnswer->question; @endphp

            <div class="bg-white rounded shadow-sm p-5">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <div class="font-medium text-gray-800">{{ $question->title }}</div>
                        <div class="text-sm text-gray-500 mt-0.5">{{ $question->question_text }}</div>
                        <div class="text-xs text-gray-400 mt-1">
                            Type : {{ strtoupper($question->type) }} &bull; Max : {{ $question->points }} pt(s)
                        </div>
                    </div>
                </div>

                {{-- Réponse de l'étudiant --}}
                <div class="mb-4">
                    <div class="text-xs font-medium text-gray-500 mb-1 uppercase tracking-wide">Réponse de l'étudiant</div>

                    @if($question->type === 'qcm')
                        @php
                            $chosenAnswer = $question->answers->firstWhere('id', $studentAnswer->answer_text);
                        @endphp
                        <div class="text-sm {{ $studentAnswer->score > 0 ? 'text-green-600' : 'text-red-500' }}">
                            {{ $chosenAnswer ? $chosenAnswer->answer_text : '(aucune réponse)' }}
                            @if($studentAnswer->score > 0)
                                — Correct
                            @else
                                — Incorrect
                            @endif
                        </div>
                        <input type="hidden" name="answers[{{ $studentAnswer->id }}][score]" value="{{ $studentAnswer->score ?? 0 }}">

                    @elseif($question->type === 'code')
                        <pre class="bg-gray-50 border rounded p-3 text-xs font-mono overflow-x-auto">{{ $studentAnswer->answer_text ?: '(aucun code)' }}</pre>
                    @else
                        <div class="bg-gray-50 border rounded p-3 text-sm text-gray-700">
                            {{ $studentAnswer->answer_text ?: '(aucune réponse)' }}
                        </div>
                    @endif
                </div>

                {{-- Correction (pour text et code) --}}
                @if($question->type !== 'qcm')
                    <div x-data="{
                        loading: false,
                        suggestion: null,
                        error: null,
                        async suggest() {
                            this.loading = true;
                            this.suggestion = null;
                            this.error = null;
                            try {
                                const res = await fetch('{{ route('teacher.ai.suggest-grading') }}', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                                    body: JSON.stringify({
                                        question_text: {{ json_encode($question->question_text) }},
                                        question_type: {{ json_encode($question->type) }},
                                        max_points: {{ $question->points }},
                                        student_answer: {{ json_encode($studentAnswer->answer_text ?? '') }},
                                    })
                                });
                                const data = await res.json();
                                if (!res.ok) throw new Error(data.error ?? 'Erreur serveur');
                                this.suggestion = data;
                            } catch(e) {
                                this.error = e.message;
                            } finally {
                                this.loading = false;
                            }
                        },
                        apply() {
                            if (!this.suggestion) return;
                            document.getElementById('score-{{ $studentAnswer->id }}').value = this.suggestion.suggested_score;
                            document.getElementById('feedback-{{ $studentAnswer->id }}').value = this.suggestion.feedback;
                        }
                    }">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Score (/ {{ $question->points }})</label>
                                <input type="number" id="score-{{ $studentAnswer->id }}" name="answers[{{ $studentAnswer->id }}][score]"
                                       value="{{ old('answers.' . $studentAnswer->id . '.score', $studentAnswer->score) }}"
                                       min="0" max="{{ $question->points }}" step="0.5"
                                       class="w-full border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Commentaire</label>
                                <input type="text" id="feedback-{{ $studentAnswer->id }}" name="answers[{{ $studentAnswer->id }}][teacher_feedback]"
                                       value="{{ old('answers.' . $studentAnswer->id . '.teacher_feedback', $studentAnswer->teacher_feedback) }}"
                                       class="w-full border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            </div>
                        </div>

                        {{-- AI suggestion --}}
                        <div class="mt-3">
                            <button type="button" @click="suggest()"
                                    :disabled="loading"
                                    class="inline-flex items-center gap-1.5 text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded hover:bg-gray-50 disabled:opacity-50">
                                <span x-show="!loading">✦ Suggérer une note IA</span>
                                <span x-show="loading" x-cloak>Analyse en cours…</span>
                            </button>

                            <div x-show="error" x-cloak class="mt-2 text-xs text-red-500" x-text="error"></div>

                            <div x-show="suggestion" x-cloak class="mt-3 bg-indigo-50 border border-indigo-100 rounded p-3 text-sm space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-medium text-indigo-700 uppercase tracking-wide">Suggestion IA</span>
                                    <button type="button" @click="apply()"
                                            class="text-xs bg-indigo-600 text-white px-3 py-1 rounded hover:bg-indigo-700">
                                        Appliquer
                                    </button>
                                </div>
                                <div class="text-indigo-800">
                                    <span class="font-semibold" x-text="suggestion?.suggested_score"></span>
                                    / {{ $question->points }} pts
                                </div>
                                <div class="text-indigo-700 text-xs" x-text="suggestion?.feedback"></div>
                                <div class="text-gray-400 text-xs italic" x-text="suggestion?.rationale"></div>
                            </div>
                        </div>
                    </div>
                @else
                    <input type="hidden" name="answers[{{ $studentAnswer->id }}][teacher_feedback]" value="">
                @endif
            </div>
        @endforeach

        {{-- Hidden field for batch context --}}
        @if($fromAssignment)
            <input type="hidden" name="from_assignment_id" value="{{ $fromAssignment->id }}">
        @endif

        <div class="flex items-center gap-3 flex-wrap">
            @if($fromAssignment)
                {{-- Batch mode: primary action is "Save & Next" --}}
                <button type="submit" formaction="{{ route('teacher.grading.save-and-next', [$exam, $attempt]) }}"
                        class="btn-primary px-6 py-2 text-sm inline-flex items-center gap-2">
                    Enregistrer & Suivant
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                <button type="submit"
                        class="border border-gray-200 text-gray-700 px-5 py-2 rounded text-sm hover:bg-gray-50">
                    Enregistrer seulement
                </button>
                @if($attempt->graded_at)
                    <span class="text-xs text-green-600 flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Note publiée
                    </span>
                @endif
            @else
                {{-- Normal mode: save + separate publish --}}
                <button type="submit"
                        class="bg-gray-900 text-white px-6 py-2 rounded text-sm hover:bg-gray-700">
                    Enregistrer la correction
                </button>

                @if($attempt->graded_at)
                    <span class="text-xs text-green-600 font-medium flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Note publiée le {{ $attempt->graded_at->format('d/m/Y à H:i') }}
                    </span>
                    <form method="POST" action="{{ route('teacher.grading.publish', [$exam, $attempt]) }}" class="inline">
                        @csrf
                        <button type="submit" class="text-xs text-gray-500 hover:text-gray-700 border border-gray-300 px-3 py-1.5 rounded hover:bg-gray-50">
                            Republier
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('teacher.grading.publish', [$exam, $attempt]) }}" class="inline">
                        @csrf
                        <button type="submit" class="btn-primary px-6 py-2 text-sm">
                            Publier la note
                        </button>
                    </form>
                    <p class="text-xs text-gray-400">L'étudiant ne voit pas encore son résultat</p>
                @endif
            @endif
        </div>
    </form>
@endsection
