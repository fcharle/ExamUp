@extends('layouts.student')

@section('title', 'Correction — ' . $attempt->assignment->exam->title)

@section('content')
    {{-- En-tête --}}
    <div class="bg-white rounded shadow-sm p-5 mb-6 flex items-center justify-between">
        <div>
            <p class="text-lg font-semibold text-gray-800">{{ $attempt->assignment->exam->title }}</p>
            <p class="text-xs text-gray-500 mt-0.5">
                {{ $attempt->assignment->classroom->name }}
                @if($attempt->assignment->exam->subject)
                    &bull; {{ $attempt->assignment->exam->subject->name }}
                @endif
                &bull; Rendu le {{ $attempt->finished_at->format('d/m/Y à H:i') }}
            </p>
        </div>
        <div class="text-right">
            <p class="text-2xl font-bold {{ $grade >= 10 ? 'text-green-600' : 'text-red-500' }}">
                {{ $grade }}/20
            </p>
            <p class="text-xs text-gray-400">{{ $attempt->score }}/{{ $totalPoints }} pts</p>
            <p class="text-xs text-gray-400 mt-0.5">Corrigé le {{ $attempt->graded_at->format('d/m/Y') }}</p>
        </div>
    </div>

    {{-- Questions --}}
    <div class="space-y-5">
        @foreach($questions as $index => $question)
            @php
                $studentAnswer = $studentAnswers->get($question->id);
                $answerText    = $studentAnswer?->answer_text;
                $score         = $studentAnswer?->score;
                $feedback      = $studentAnswer?->teacher_feedback;
            @endphp

            <div class="bg-white rounded shadow-sm p-5">
                {{-- Question header --}}
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <p class="font-medium text-gray-800">
                            <span class="text-gray-400 mr-1">{{ $index + 1 }}.</span>
                            {{ $question->title }}
                        </p>
                        <p class="text-sm text-gray-600 mt-1 whitespace-pre-line">{{ $question->question_text }}</p>
                    </div>
                    <div class="ml-4 flex-shrink-0 text-right">
                        @if($score !== null)
                            <span class="text-sm font-semibold {{ $score >= $question->points ? 'text-green-600' : ($score > 0 ? 'text-yellow-600' : 'text-red-500') }}">
                                {{ $score }}/{{ $question->points }} pts
                            </span>
                        @else
                            <span class="text-xs text-yellow-600 bg-yellow-50 px-2 py-0.5 rounded-full">
                                En attente
                            </span>
                        @endif
                    </div>
                </div>

                {{-- QCM --}}
                @if($question->type === 'qcm')
                    @php $correctAnswer = $question->answers->firstWhere('is_correct', true); @endphp
                    <div class="space-y-1.5">
                        @foreach($question->answers as $answer)
                            @php
                                $isChosen  = (string) $answerText === (string) $answer->id;
                                $isCorrect = $answer->is_correct;
                            @endphp
                            <div class="flex items-center gap-2 px-3 py-2 rounded text-sm
                                {{ $isCorrect ? 'bg-green-50 border border-green-200' : ($isChosen && !$isCorrect ? 'bg-red-50 border border-red-200' : 'bg-gray-50 border border-gray-100') }}">
                                <span class="w-4 h-4 rounded-full border-2 flex-shrink-0 flex items-center justify-center
                                    {{ $isCorrect ? 'border-green-500 bg-green-500' : ($isChosen ? 'border-red-400 bg-red-400' : 'border-gray-300') }}">
                                    @if($isCorrect || $isChosen)
                                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    @endif
                                </span>
                                <span class="{{ $isCorrect ? 'text-green-700 font-medium' : ($isChosen && !$isCorrect ? 'text-red-600' : 'text-gray-600') }}">
                                    {{ $answer->answer_text }}
                                </span>
                                @if($isCorrect)
                                    <span class="ml-auto text-xs text-green-600">Bonne réponse</span>
                                @elseif($isChosen && !$isCorrect)
                                    <span class="ml-auto text-xs text-red-500">Votre réponse</span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                {{-- Texte --}}
                @elseif($question->type === 'text')
                    <div class="mb-3">
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Votre réponse</p>
                        <div class="bg-gray-50 border rounded p-3 text-sm text-gray-700">
                            {{ $answerText ?: '(aucune réponse)' }}
                        </div>
                    </div>

                {{-- Code --}}
                @else
                    <div class="mb-3">
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Votre code</p>
                        <pre class="bg-gray-900 text-green-400 rounded p-4 text-xs font-mono overflow-x-auto">{{ $answerText ?: '(aucun code)' }}</pre>
                    </div>
                    @if($question->starter_code)
                        <div class="mb-3">
                            <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Code de départ</p>
                            <pre class="bg-gray-50 border rounded p-3 text-xs font-mono overflow-x-auto text-gray-600">{{ $question->starter_code }}</pre>
                        </div>
                    @endif
                @endif

                {{-- Commentaire professeur --}}
                @if($feedback)
                    <div class="mt-3 pt-3 border-t">
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Commentaire du professeur</p>
                        <div class="bg-blue-50 border border-blue-100 rounded p-3 text-sm text-blue-800">
                            {{ $feedback }}
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Bilan IA personnalisé --}}
    <div class="mt-6 bg-white rounded shadow-sm p-5"
         x-data="{
             loading: false,
             feedback: null,
             error: null,
             shown: false,
             async load() {
                 if (this.shown) return;
                 this.loading = true;
                 this.error = null;
                 try {
                     const res = await fetch('{{ route('student.attempts.ai-feedback', $attempt) }}', {
                         headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                     });
                     const data = await res.json();
                     if (!res.ok) throw new Error(data.error ?? 'Erreur serveur');
                     this.feedback = data.feedback;
                     this.shown = true;
                 } catch(e) {
                     this.error = e.message;
                 } finally {
                     this.loading = false;
                 }
             }
         }">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-gray-700 uppercase tracking-wide">Bilan personnalisé</h3>
            <button type="button" @click="load()"
                    :disabled="loading || shown"
                    x-show="!shown"
                    class="inline-flex items-center gap-1.5 text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded hover:bg-gray-50 disabled:opacity-50">
                <span x-show="!loading">✦ Voir mon bilan IA</span>
                <span x-show="loading" x-cloak>Génération en cours…</span>
            </button>
        </div>

        <div x-show="error" x-cloak class="text-sm text-red-500" x-text="error"></div>

        <div x-show="feedback" x-cloak class="text-sm text-gray-700 leading-relaxed" x-text="feedback"></div>

        <div x-show="!shown && !loading && !error" class="text-sm text-gray-400">
            Obtenez un retour personnalisé basé sur vos résultats.
        </div>
    </div>

    <div class="mt-4">
        <a href="{{ route('student.dashboard') }}" class="text-sm text-gray-500 hover:underline">← Retour au tableau de bord</a>
    </div>
@endsection
