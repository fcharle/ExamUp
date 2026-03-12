@extends('layouts.teacher')

@section('title', 'Créer un examen')

@push('styles')
<style>
[x-cloak] { display: none !important; }
.question-card { transition: box-shadow 0.15s ease; }
.question-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
.tpl-card {
    transition: all 0.15s ease;
    cursor: pointer;
    border: 2px solid #e5e7eb;
}
.tpl-card:hover { border-color: #9ca3af; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
.tpl-card.active { border-color: #111827; box-shadow: 0 0 0 3px rgba(17,24,39,0.1); }
</style>
@endpush

@php
    $bankQuestionsData = $bankQuestions->map(fn($q) => [
        'id'            => $q->id,
        'title'         => $q->title,
        'question_text' => $q->question_text,
        'type'          => $q->type,
        'points'        => $q->points,
        'difficulty'    => $q->difficulty,
        'category'      => $q->category,
    ])->values();
@endphp

@section('content')
<script>
window.__examConfig = {
    bankQuestions: @json($bankQuestionsData),
    categories: @json($categories)
};
</script>
<div x-data="examBuilder({
    csrf: '{{ csrf_token() }}',
    storeUrl: '{{ route('teacher.exams.store') }}',
    generateDraftUrl: '{{ route('teacher.ai.generate-exam-draft') }}',
    bankQuestions: window.__examConfig.bankQuestions,
    categories: window.__examConfig.categories
})">

    {{-- ================================================================ --}}
    {{-- ÉTAPE 1 : Choix du modèle                                        --}}
    {{-- ================================================================ --}}
    <div x-show="step === 'template'">
        <div class="mb-8">
            <a href="{{ route('teacher.exams.index') }}" class="text-sm text-gray-400 hover:text-gray-600">← Examens</a>
            <h1 class="text-xl font-semibold text-gray-800 mt-3">Quel type d'examen souhaitez-vous créer ?</h1>
            <p class="text-sm text-gray-500 mt-1">Choisissez un modèle pour démarrer rapidement ou créez librement.</p>
        </div>

        <div class="grid grid-cols-2 gap-4 max-w-3xl mb-6">
            <template x-for="tpl in templates" :key="tpl.id">
                <div class="tpl-card bg-white rounded-xl p-6"
                     :class="{ 'active': selectedTemplate === tpl.id }"
                     @click="selectedTemplate = tpl.id">
                    <div class="text-3xl mb-3" x-text="tpl.icon"></div>
                    <div class="font-semibold text-gray-800 mb-1 text-sm" x-text="tpl.name"></div>
                    <div class="text-xs text-gray-500 mb-4 leading-relaxed" x-text="tpl.description"></div>
                    <div class="flex flex-wrap gap-1.5">
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded" x-text="tpl.duration"></span>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded" x-text="tpl.questions"></span>
                        <template x-for="type in tpl.types" :key="type">
                            <span class="text-xs bg-indigo-50 text-indigo-600 px-2 py-1 rounded uppercase font-medium" x-text="type"></span>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <button type="button" @click="startBuild()"
                :disabled="!selectedTemplate"
                class="bg-gray-900 text-white px-6 py-2.5 rounded text-sm hover:bg-gray-700 disabled:opacity-40 disabled:cursor-not-allowed">
            Continuer avec ce modèle →
        </button>
    </div>

    {{-- ================================================================ --}}
    {{-- ÉTAPE 2 : Builder                                                --}}
    {{-- ================================================================ --}}
    <div x-show="step === 'build'" x-cloak>

        {{-- Header --}}
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <button type="button" @click="step = 'template'"
                        class="text-sm text-gray-400 hover:text-gray-600">← Modèles</button>
                <span class="text-gray-300">/</span>
                <span class="text-sm font-medium text-gray-700" x-text="templateLabel"></span>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-sm text-gray-500" x-show="questions.length > 0">
                    <span class="font-semibold text-gray-800" x-text="questions.length"></span>
                    <span x-text="questions.length > 1 ? ' questions' : ' question'"></span>
                    &bull;
                    <span class="font-semibold text-gray-800" x-text="totalPoints"></span>
                    <span x-text="totalPoints > 1 ? ' pts' : ' pt'"></span>
                </div>
                <div x-show="saveError" x-cloak class="text-sm text-red-500" x-text="saveError"></div>
                <button type="button" @click="save()"
                        :disabled="saving || !title.trim()"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700 disabled:opacity-40 disabled:cursor-not-allowed">
                    <span x-show="!saving">Créer l'examen</span>
                    <span x-show="saving" x-cloak>Enregistrement…</span>
                </button>
            </div>
        </div>

        {{-- Two-column layout --}}
        <div class="flex gap-5 items-start">

            {{-- LEFT: Infos + récap + IA --}}
            <div class="w-72 flex-shrink-0 space-y-4">

                {{-- Informations de l'examen --}}
                <div class="bg-white rounded shadow-sm p-5 space-y-4">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Informations</h2>

                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Titre <span class="text-red-400">*</span></label>
                        <input type="text" x-model="title" placeholder="Titre de l'examen"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                               :class="{ 'border-red-300': saveAttempted && !title.trim() }">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Description</label>
                        <textarea x-model="description" rows="2" placeholder="Optionnel"
                                  class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400 resize-none"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Matière</label>
                        <select x-model="subject_id"
                                class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            <option value="">— Aucune —</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Durée (min)</label>
                            <input type="number" x-model="duration" min="1"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Tirage</label>
                            <input type="number" x-model="question_count" min="1" placeholder="Toutes"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Statut</label>
                        <select x-model="status"
                                class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            <option value="draft">Brouillon</option>
                            <option value="published">Publié</option>
                        </select>
                    </div>
                </div>

                {{-- Récapitulatif --}}
                <div class="bg-white rounded shadow-sm p-4">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Récapitulatif</h2>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Questions</span>
                            <span class="font-medium text-gray-800" x-text="questions.length || '—'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Total points</span>
                            <span class="font-medium text-gray-800" x-text="totalPoints > 0 ? totalPoints + ' pts' : '—'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Durée</span>
                            <span class="font-medium text-gray-800" x-text="duration ? duration + ' min' : '—'"></span>
                        </div>
                        <template x-if="question_count">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Tirage / étudiant</span>
                                <span class="font-medium text-gray-800" x-text="question_count + ' questions'"></span>
                            </div>
                        </template>
                        <template x-if="qcmCount > 0 || textCount > 0 || codeCount > 0">
                            <div class="pt-2 border-t space-y-1">
                                <template x-if="qcmCount > 0">
                                    <div class="flex justify-between text-xs text-gray-400">
                                        <span>QCM</span><span x-text="qcmCount"></span>
                                    </div>
                                </template>
                                <template x-if="textCount > 0">
                                    <div class="flex justify-between text-xs text-gray-400">
                                        <span>Texte</span><span x-text="textCount"></span>
                                    </div>
                                </template>
                                <template x-if="codeCount > 0">
                                    <div class="flex justify-between text-xs text-gray-400">
                                        <span>Code</span><span x-text="codeCount"></span>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Génération IA --}}
                <div class="bg-white rounded shadow-sm p-4">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">✦ Générer avec l'IA</h2>
                    <p class="text-xs text-gray-400 mb-3">L'IA génère un brouillon complet à partir de vos paramètres.</p>
                    <div class="space-y-2">
                        <input type="text" x-model="aiSubject" placeholder="Sujet ou chapitre…"
                               class="w-full border rounded px-3 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-gray-400">
                        <div class="grid grid-cols-2 gap-2">
                            <select x-model="aiDifficulty"
                                    class="border rounded px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-gray-400">
                                <option value="easy">Facile</option>
                                <option value="medium">Moyen</option>
                                <option value="hard">Difficile</option>
                                <option value="mixed">Mixte</option>
                            </select>
                            <input type="number" x-model="aiCount" min="1" max="20" placeholder="Nb questions"
                                   class="border rounded px-2 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                        <button type="button" @click="generateWithAI()"
                                :disabled="aiGenerating || !aiSubject.trim()"
                                class="w-full text-xs border border-gray-300 text-gray-600 px-3 py-1.5 rounded hover:bg-gray-50 disabled:opacity-40 flex items-center justify-center gap-1.5">
                            <span x-show="!aiGenerating">✦ Générer un brouillon</span>
                            <span x-show="aiGenerating" x-cloak>Génération en cours…</span>
                        </button>
                        <div x-show="aiError" x-cloak class="text-xs text-red-500" x-text="aiError"></div>
                        <div x-show="aiSuccess" x-cloak class="text-xs text-green-600" x-text="aiSuccess"></div>
                    </div>
                </div>
            </div>

            {{-- RIGHT: Builder --}}
            <div class="flex-1 min-w-0">

                {{-- Tab bar --}}
                <div class="flex items-center gap-1 mb-4">
                    <button type="button" @click="panel = null"
                            :class="panel === null ? 'bg-white shadow-sm text-gray-900 border border-gray-200' : 'text-gray-500 hover:text-gray-700'"
                            class="px-4 py-2 rounded text-sm font-medium transition-colors">
                        Questions
                        <span class="ml-1 text-xs text-gray-400" x-text="questions.length > 0 ? '(' + questions.length + ')' : ''"></span>
                    </button>
                    <button type="button" @click="openNewQuestion()"
                            :class="panel === 'new' ? 'bg-white shadow-sm text-gray-900 border border-gray-200' : 'text-gray-500 hover:text-gray-700'"
                            class="px-4 py-2 rounded text-sm font-medium transition-colors">
                        + Créer
                    </button>
                    <button type="button" @click="panel = 'bank'"
                            :class="panel === 'bank' ? 'bg-white shadow-sm text-gray-900 border border-gray-200' : 'text-gray-500 hover:text-gray-700'"
                            class="px-4 py-2 rounded text-sm font-medium transition-colors">
                        Banque
                        <span class="ml-1 text-xs text-gray-400">({{ $bankQuestions->count() }})</span>
                    </button>
                </div>

                {{-- Question list --}}
                <div x-show="panel === null">
                    <template x-if="questions.length === 0">
                        <div class="bg-white rounded shadow-sm p-12 text-center">
                            <p class="text-gray-400 text-sm mb-4">Aucune question pour l'instant.</p>
                            <div class="flex justify-center gap-2">
                                <button type="button" @click="openNewQuestion()"
                                        class="text-sm border border-gray-300 text-gray-600 px-4 py-2 rounded hover:bg-gray-50">
                                    + Créer une question
                                </button>
                                <button type="button" @click="panel = 'bank'"
                                        class="text-sm border border-gray-300 text-gray-600 px-4 py-2 rounded hover:bg-gray-50">
                                    Importer depuis la banque
                                </button>
                            </div>
                        </div>
                    </template>

                    <template x-if="questions.length > 0">
                        <div class="space-y-2">
                            <template x-for="(q, i) in questions" :key="q._key">
                                <div class="question-card bg-white rounded shadow-sm p-4 flex items-start gap-3">
                                    <span class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 text-gray-500 text-xs flex items-center justify-center font-medium mt-0.5"
                                          x-text="i + 1"></span>
                                    <div class="flex-1 min-w-0">
                                        <div class="font-medium text-sm text-gray-800 truncate" x-text="q.title"></div>
                                        <div class="text-xs text-gray-400 mt-0.5 truncate" x-text="q.question_text"></div>
                                        <div class="flex items-center gap-3 mt-1.5">
                                            <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 uppercase font-medium" x-text="q.type"></span>
                                            <span class="text-xs text-gray-500" x-text="q.points + ' pt' + (q.points > 1 ? 's' : '')"></span>
                                            <template x-if="q.difficulty">
                                                <span class="text-xs text-gray-400" x-text="{ easy:'Facile', medium:'Moyen', hard:'Difficile' }[q.difficulty] ?? q.difficulty"></span>
                                            </template>
                                            <template x-if="q.source === 'bank'">
                                                <span class="text-xs text-indigo-500">banque</span>
                                            </template>
                                            <template x-if="q.source === 'ai'">
                                                <span class="text-xs text-purple-500">✦ IA</span>
                                            </template>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 flex-shrink-0">
                                        <button type="button" @click="moveUp(i)" :disabled="i === 0"
                                                class="p-1 rounded text-gray-400 hover:text-gray-700 hover:bg-gray-100 disabled:opacity-30"
                                                title="Monter">↑</button>
                                        <button type="button" @click="moveDown(i)" :disabled="i === questions.length - 1"
                                                class="p-1 rounded text-gray-400 hover:text-gray-700 hover:bg-gray-100 disabled:opacity-30"
                                                title="Descendre">↓</button>
                                        <button type="button" @click="removeQuestion(q._key)"
                                                class="p-1 rounded text-gray-400 hover:text-red-500 hover:bg-red-50 ml-1"
                                                title="Supprimer">×</button>
                                    </div>
                                </div>
                            </template>

                            <div class="flex gap-2 pt-2">
                                <button type="button" @click="openNewQuestion()"
                                        class="text-sm text-gray-500 border border-dashed border-gray-300 rounded px-4 py-2 hover:bg-gray-50 hover:text-gray-700">
                                    + Créer une question
                                </button>
                                <button type="button" @click="panel = 'bank'"
                                        class="text-sm text-gray-500 border border-dashed border-gray-300 rounded px-4 py-2 hover:bg-gray-50 hover:text-gray-700">
                                    + Importer depuis la banque
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- New question panel --}}
                <div x-show="panel === 'new'" x-cloak class="bg-white rounded shadow-sm p-5">
                    <h3 class="text-sm font-semibold text-gray-700 mb-4">Nouvelle question</h3>

                    <div class="flex gap-2 mb-4">
                        <button type="button" @click="newQ.type = 'qcm'"
                                :class="newQ.type === 'qcm' ? 'bg-gray-900 text-white' : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
                                class="px-3 py-1.5 rounded text-xs font-medium">QCM</button>
                        <button type="button" @click="newQ.type = 'text'"
                                :class="newQ.type === 'text' ? 'bg-gray-900 text-white' : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
                                class="px-3 py-1.5 rounded text-xs font-medium">Texte libre</button>
                        <button type="button" @click="newQ.type = 'code'"
                                :class="newQ.type === 'code' ? 'bg-gray-900 text-white' : 'border border-gray-300 text-gray-600 hover:bg-gray-50'"
                                class="px-3 py-1.5 rounded text-xs font-medium">Code</button>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Titre <span class="text-red-400">*</span></label>
                            <input type="text" x-model="newQ.title" placeholder="Titre court de la question"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Énoncé <span class="text-red-400">*</span></label>
                            <textarea x-model="newQ.question_text" rows="3" placeholder="Énoncé de la question…"
                                      class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400 resize-none"></textarea>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Points</label>
                                <input type="number" x-model="newQ.points" min="1"
                                       class="w-full border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Difficulté</label>
                                <select x-model="newQ.difficulty"
                                        class="w-full border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                                    <option value="easy">Facile</option>
                                    <option value="medium">Moyen</option>
                                    <option value="hard">Difficile</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-1">Catégorie</label>
                                <input type="text" x-model="newQ.category" placeholder="Optionnel"
                                       class="w-full border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            </div>
                        </div>

                        <template x-if="newQ.type === 'code'">
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Langage</label>
                                    <select x-model="newQ.language"
                                            class="w-full border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                                        <option value="javascript">JavaScript</option>
                                        <option value="python">Python</option>
                                        <option value="php">PHP</option>
                                        <option value="java">Java</option>
                                        <option value="sql">SQL</option>
                                        <option value="">Autre</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-500 mb-1">Code de départ <span class="text-gray-400 font-normal">(optionnel)</span></label>
                                    <textarea x-model="newQ.starter_code" rows="3" placeholder="// code de départ…"
                                              class="w-full border rounded px-3 py-1.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-gray-400 resize-none"></textarea>
                                </div>
                            </div>
                        </template>

                        <template x-if="newQ.type === 'qcm'">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 mb-2">Réponses <span class="text-gray-400 font-normal">(cocher la bonne)</span></label>
                                <div class="space-y-2">
                                    <template x-for="(answer, ai) in newQ.answers" :key="ai">
                                        <div class="flex items-center gap-2">
                                            <input type="radio" :name="'correct_' + newQ._formKey"
                                                   :checked="answer.is_correct"
                                                   @change="setCorrect(ai)"
                                                   class="w-4 h-4 text-gray-900 cursor-pointer flex-shrink-0">
                                            <input type="text" x-model="answer.text" placeholder="Réponse…"
                                                   class="flex-1 border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                                            <button type="button" @click="removeAnswer(ai)"
                                                    :disabled="newQ.answers.length <= 2"
                                                    class="text-gray-400 hover:text-red-500 disabled:opacity-30 flex-shrink-0 text-lg leading-none">×</button>
                                        </div>
                                    </template>
                                </div>
                                <button type="button" @click="addAnswer()"
                                        class="mt-2 text-xs text-gray-500 hover:text-gray-700 underline">
                                    + Ajouter une réponse
                                </button>
                            </div>
                        </template>
                    </div>

                    <div x-show="newQError" x-cloak class="mt-3 text-xs text-red-500" x-text="newQError"></div>

                    <div class="flex gap-2 mt-5 pt-4 border-t">
                        <button type="button" @click="addNewQuestion()"
                                class="bg-gray-900 text-white px-4 py-2 rounded text-sm hover:bg-gray-700">
                            Ajouter à l'examen
                        </button>
                        <button type="button" @click="panel = null"
                                class="px-4 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                            Annuler
                        </button>
                    </div>
                </div>

                {{-- Bank panel --}}
                <div x-show="panel === 'bank'" x-cloak class="bg-white rounded shadow-sm">
                    <div class="p-4 border-b">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Banque de questions</h3>
                        <div class="grid grid-cols-4 gap-2">
                            <input type="text" x-model="bankSearch" placeholder="Rechercher…"
                                   class="col-span-2 border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            <select x-model="bankType"
                                    class="border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                                <option value="">Tous types</option>
                                <option value="qcm">QCM</option>
                                <option value="text">Texte</option>
                                <option value="code">Code</option>
                            </select>
                            <select x-model="bankDiff"
                                    class="border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                                <option value="">Toutes difficultés</option>
                                <option value="easy">Facile</option>
                                <option value="medium">Moyen</option>
                                <option value="hard">Difficile</option>
                            </select>
                            <template x-if="bankCategories.length > 0">
                                <select x-model="bankCat"
                                        class="col-span-2 border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                                    <option value="">Toutes catégories</option>
                                    <template x-for="cat in bankCategories" :key="cat">
                                        <option :value="cat" x-text="cat"></option>
                                    </template>
                                </select>
                            </template>
                        </div>
                    </div>

                    <div class="divide-y max-h-96 overflow-y-auto">
                        <template x-if="filteredBank.length === 0">
                            <div class="p-8 text-center text-sm text-gray-400">
                                <template x-if="bankQuestions.length === 0">
                                    <span>Votre banque de questions est vide.</span>
                                </template>
                                <template x-if="bankQuestions.length > 0">
                                    <span>Aucune question ne correspond aux filtres.</span>
                                </template>
                            </div>
                        </template>

                        <template x-for="q in filteredBank" :key="q.id">
                            <div class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50">
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-medium text-gray-800 truncate" x-text="q.title"></div>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-600 uppercase font-medium" x-text="q.type"></span>
                                        <span class="text-xs text-gray-500" x-text="q.points + ' pt' + (q.points > 1 ? 's' : '')"></span>
                                        <template x-if="q.difficulty">
                                            <span class="text-xs text-gray-400" x-text="{ easy:'Facile', medium:'Moyen', hard:'Difficile' }[q.difficulty] ?? q.difficulty"></span>
                                        </template>
                                        <template x-if="q.category">
                                            <span class="text-xs text-gray-400 truncate" x-text="q.category"></span>
                                        </template>
                                    </div>
                                </div>
                                <button type="button" @click="addFromBank(q)"
                                        class="flex-shrink-0 text-xs bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-gray-700">
                                    Ajouter
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="p-3 border-t flex justify-end">
                        <button type="button" @click="panel = null"
                                class="text-sm text-gray-500 hover:text-gray-700">Fermer</button>
                    </div>
                </div>

            </div>{{-- end right --}}
        </div>{{-- end two-column --}}
    </div>{{-- end step build --}}

</div>{{-- end x-data --}}
@endsection

@push('scripts')
<script>
function examBuilder(config) {
    return {
        csrf:             config.csrf,
        storeUrl:         config.storeUrl,
        generateDraftUrl: config.generateDraftUrl,
        bankQuestions:    config.bankQuestions,
        bankCategories:   config.categories,

        // ── Step: template vs build ──────────────────────────────────
        step:             'template',
        selectedTemplate: null,

        templates: [
            {
                id:          'quiz',
                icon:        '⚡',
                name:        'Quiz rapide',
                description: 'Vérification rapide de compréhension en début ou fin de cours.',
                duration:    '10 – 15 min',
                questions:   '5 – 8 questions',
                types:       ['QCM'],
                defaults:    { duration: 15 },
            },
            {
                id:          'controle',
                icon:        '📝',
                name:        'Contrôle standard',
                description: 'Évaluation classique avec mix de types de questions.',
                duration:    '45 – 60 min',
                questions:   '10 – 18 questions',
                types:       ['QCM', 'texte'],
                defaults:    { duration: 60 },
            },
            {
                id:          'examen',
                icon:        '🎓',
                name:        'Examen final',
                description: 'Évaluation approfondie en fin de période ou de module.',
                duration:    '90 – 120 min',
                questions:   '15 – 25 questions',
                types:       ['QCM', 'texte', 'code'],
                defaults:    { duration: 120 },
            },
            {
                id:          'custom',
                icon:        '✏️',
                name:        'Personnalisé',
                description: 'Créez librement votre propre structure d\'examen.',
                duration:    'Libre',
                questions:   'Libre',
                types:       [],
                defaults:    { duration: 60 },
            },
        ],

        get templateLabel() {
            const tpl = this.templates.find(t => t.id === this.selectedTemplate);
            return tpl ? tpl.name : 'Nouvel examen';
        },

        startBuild() {
            if (!this.selectedTemplate) return;
            const tpl = this.templates.find(t => t.id === this.selectedTemplate);
            if (tpl) this.duration = tpl.defaults.duration;
            this.step = 'build';
        },

        // ── Exam metadata ────────────────────────────────────────────
        title:          '',
        description:    '',
        subject_id:     '',
        duration:       60,
        question_count: '',
        status:         'draft',

        // ── Questions list ───────────────────────────────────────────
        questions: [],

        // ── UI state ─────────────────────────────────────────────────
        panel:         null,
        saveAttempted: false,
        saving:        false,
        saveError:     null,

        // ── AI generation ────────────────────────────────────────────
        aiSubject:    '',
        aiDifficulty: 'mixed',
        aiCount:      10,
        aiGenerating: false,
        aiError:      null,
        aiSuccess:    null,

        // ── New question form ─────────────────────────────────────────
        newQ: {
            _formKey:      1,
            title:         '',
            question_text: '',
            type:          'qcm',
            points:        1,
            difficulty:    'medium',
            category:      '',
            language:      'javascript',
            starter_code:  '',
            answers:       [
                { text: '', is_correct: false },
                { text: '', is_correct: false },
            ],
        },
        newQError: null,

        // ── Bank filters ──────────────────────────────────────────────
        bankSearch: '',
        bankType:   '',
        bankDiff:   '',
        bankCat:    '',

        // ── Computed ──────────────────────────────────────────────────
        get totalPoints() {
            return this.questions.reduce((s, q) => s + (parseFloat(q.points) || 0), 0);
        },
        get qcmCount()  { return this.questions.filter(q => q.type === 'qcm').length; },
        get textCount() { return this.questions.filter(q => q.type === 'text').length; },
        get codeCount() { return this.questions.filter(q => q.type === 'code').length; },

        get filteredBank() {
            const s = this.bankSearch.toLowerCase();
            return this.bankQuestions.filter(q => {
                if (this.bankType && q.type !== this.bankType)       return false;
                if (this.bankDiff && q.difficulty !== this.bankDiff) return false;
                if (this.bankCat  && q.category  !== this.bankCat)   return false;
                if (s && !q.title.toLowerCase().includes(s) &&
                    !(q.question_text || '').toLowerCase().includes(s)) return false;
                if (this.questions.some(eq => eq.source === 'bank' && eq.id === q.id)) return false;
                return true;
            });
        },

        // ── Actions ───────────────────────────────────────────────────
        openNewQuestion() {
            this.newQError = null;
            this.panel = 'new';
        },

        addAnswer() {
            this.newQ.answers.push({ text: '', is_correct: false });
        },

        removeAnswer(i) {
            if (this.newQ.answers.length > 2) this.newQ.answers.splice(i, 1);
        },

        setCorrect(i) {
            this.newQ.answers.forEach((a, idx) => { a.is_correct = (idx === i); });
        },

        addNewQuestion() {
            this.newQError = null;

            if (!this.newQ.title.trim()) {
                this.newQError = 'Le titre est requis.';
                return;
            }
            if (!this.newQ.question_text.trim()) {
                this.newQError = "L'énoncé est requis.";
                return;
            }
            if (this.newQ.type === 'qcm') {
                if (!this.newQ.answers.some(a => a.is_correct)) {
                    this.newQError = 'Cochez la bonne réponse.';
                    return;
                }
                if (!this.newQ.answers.some(a => a.text.trim())) {
                    this.newQError = 'Renseignez au moins une réponse.';
                    return;
                }
            }

            this.questions.push({
                _key:          Date.now() + Math.random(),
                source:        'new',
                title:         this.newQ.title,
                question_text: this.newQ.question_text,
                type:          this.newQ.type,
                points:        parseInt(this.newQ.points) || 1,
                difficulty:    this.newQ.difficulty,
                category:      this.newQ.category || null,
                language:      this.newQ.language || null,
                starter_code:  this.newQ.starter_code || null,
                answers: this.newQ.type === 'qcm'
                    ? this.newQ.answers
                        .filter(a => a.text.trim())
                        .map(a => ({ answer_text: a.text, is_correct: a.is_correct }))
                    : [],
            });

            this.newQ = {
                _formKey:      this.newQ._formKey + 1,
                title:         '',
                question_text: '',
                type:          this.newQ.type,
                points:        1,
                difficulty:    this.newQ.difficulty,
                category:      this.newQ.category,
                language:      this.newQ.language,
                starter_code:  '',
                answers:       [{ text: '', is_correct: false }, { text: '', is_correct: false }],
            };
            this.panel = null;
        },

        addFromBank(q) {
            if (this.questions.some(eq => eq.source === 'bank' && eq.id === q.id)) return;
            this.questions.push({
                _key:          Date.now() + Math.random(),
                source:        'bank',
                id:            q.id,
                title:         q.title,
                question_text: q.question_text,
                type:          q.type,
                points:        q.points,
                difficulty:    q.difficulty,
                category:      q.category,
            });
        },

        removeQuestion(key) {
            this.questions = this.questions.filter(q => q._key !== key);
        },

        moveUp(i) {
            if (i > 0) {
                [this.questions[i - 1], this.questions[i]] = [this.questions[i], this.questions[i - 1]];
                this.questions = [...this.questions];
            }
        },

        moveDown(i) {
            if (i < this.questions.length - 1) {
                [this.questions[i + 1], this.questions[i]] = [this.questions[i], this.questions[i + 1]];
                this.questions = [...this.questions];
            }
        },

        async generateWithAI() {
            if (!this.aiSubject.trim()) return;
            this.aiGenerating = true;
            this.aiError      = null;
            this.aiSuccess    = null;

            const total     = parseInt(this.aiCount) || 10;
            const qcmCount  = Math.ceil(total * 0.5);
            const textCount = Math.floor(total * 0.3);
            const codeCount = total - qcmCount - textCount;

            try {
                const res = await fetch(this.generateDraftUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept':       'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({
                        subject:         this.aiSubject,
                        duration:        parseInt(this.duration) || 60,
                        total_questions: total,
                        qcm_count:       qcmCount,
                        text_count:      textCount,
                        code_count:      codeCount > 0 ? codeCount : 0,
                        difficulty:      this.aiDifficulty,
                    }),
                });

                const data = await res.json();
                if (!res.ok) throw new Error(data.error ?? 'Erreur IA');

                const draft = data.draft;

                if (!this.title.trim() && draft.title)       this.title       = draft.title;
                if (!this.description.trim() && draft.description) this.description = draft.description;

                let added = 0;
                if (Array.isArray(draft.questions)) {
                    for (const q of draft.questions) {
                        this.questions.push({
                            _key:          Date.now() + Math.random(),
                            source:        'ai',
                            title:         q.title || (q.question_text ?? '').slice(0, 60),
                            question_text: q.question_text || '',
                            type:          q.type || 'text',
                            points:        q.points || 1,
                            difficulty:    q.difficulty || 'medium',
                            category:      q.category || null,
                            language:      q.language || null,
                            starter_code:  q.starter_code || null,
                            answers:       q.answers || [],
                        });
                        added++;
                    }
                }

                this.aiSuccess = `${added} question${added > 1 ? 's' : ''} générée${added > 1 ? 's' : ''} avec succès.`;
                this.panel = null;

            } catch (e) {
                this.aiError = e.message;
            } finally {
                this.aiGenerating = false;
            }
        },

        async save() {
            this.saveAttempted = true;
            if (!this.title.trim()) return;

            this.saving    = true;
            this.saveError = null;

            const payload = {
                title:          this.title,
                description:    this.description || null,
                subject_id:     this.subject_id  || null,
                duration:       parseInt(this.duration) || 60,
                question_count: this.question_count ? parseInt(this.question_count) : null,
                status:         this.status,
                questions:      this.questions.map(q =>
                    q.source === 'bank'
                        ? { id: q.id }
                        : {
                            title:         q.title,
                            question_text: q.question_text,
                            type:          q.type,
                            points:        q.points,
                            difficulty:    q.difficulty,
                            category:      q.category || null,
                            language:      q.language || null,
                            starter_code:  q.starter_code || null,
                            answers:       q.answers || [],
                          }
                ),
            };

            try {
                const res = await fetch(this.storeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept':       'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();

                if (!res.ok) {
                    const firstError = data.errors
                        ? Object.values(data.errors)[0]?.[0]
                        : null;
                    this.saveError = firstError ?? data.message ?? 'Erreur lors de la sauvegarde.';
                    return;
                }

                window.location.href = data.redirect;

            } catch (e) {
                this.saveError = 'Erreur réseau. Vérifiez votre connexion.';
            } finally {
                this.saving = false;
            }
        },
    };
}
</script>
@endpush
