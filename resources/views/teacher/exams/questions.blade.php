@extends('layouts.teacher')

@section('title', 'Builder — ' . $exam->title)

@section('content')
<div x-data="examBuilder('{{ csrf_token() }}', {{ $exam->id }}, '{{ addslashes($exam->subject?->name ?? '') }}')"
     x-cloak>

    {{-- Header --}}
    <div class="bg-white rounded shadow-sm p-4 mb-5 flex items-center justify-between flex-wrap gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('teacher.exams.show', $exam) }}"
               class="text-sm text-gray-400 hover:text-gray-600 flex-shrink-0">← Retour</a>
            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-base font-semibold text-gray-800 truncate">{{ $exam->title }}</span>
                    <span class="text-xs px-2 py-0.5 rounded-full flex-shrink-0
                        {{ $exam->status === 'published' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-600' }}">
                        {{ $exam->status === 'published' ? 'Publié' : 'Brouillon' }}
                    </span>
                    @if($exam->subject)
                        <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 flex-shrink-0">
                            {{ $exam->subject->name }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-gray-400 mt-0.5">
                    {{ $exam->duration }} min
                    &bull; <span x-text="examQuestions.length + ' question(s)'"></span>
                    &bull; <span x-text="totalPoints + ' pt(s) total'"></span>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('teacher.questions.create', $exam) }}"
               class="text-sm border px-3 py-1.5 rounded text-gray-600 hover:bg-gray-50">+ Créer une question</a>
            <a href="{{ route('teacher.exams.stats', $exam) }}"
               class="text-sm border px-3 py-1.5 rounded text-gray-600 hover:bg-gray-50">Stats</a>
            <a href="{{ route('teacher.grading.index', $exam) }}"
               class="text-sm border px-3 py-1.5 rounded text-gray-600 hover:bg-gray-50">Corrections</a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 text-sm px-3 py-2 rounded bg-green-100 text-green-800">{{ session('success') }}</div>
    @endif

    {{-- 2-panel layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        {{-- ===== LEFT: Questions in exam ===== --}}
        <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <h2 class="font-medium text-gray-800">
                    Questions de l'examen
                    <span class="text-gray-400 font-normal text-sm" x-text="'(' + examQuestions.length + ')'"></span>
                </h2>
                @if($exam->question_count)
                    <span class="text-xs bg-blue-50 text-blue-600 px-2 py-1 rounded">
                        Tirage aléatoire : {{ $exam->question_count }} / {{ $exam->questions->count() }}
                    </span>
                @endif
            </div>

            <template x-if="examQuestions.length === 0">
                <div class="bg-white rounded shadow-sm p-8 text-center text-gray-400 text-sm">
                    Aucune question. Ajoutez-en depuis la banque ou générez avec l'IA →
                </div>
            </template>

            <div class="space-y-2">
                <template x-for="(q, index) in examQuestions" :key="q.id">
                    <div class="bg-white rounded shadow-sm p-4 flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap mb-0.5">
                                <span class="text-xs text-gray-400 flex-shrink-0" x-text="(index + 1) + '.'"></span>
                                <span class="text-sm font-medium text-gray-800" x-text="q.title"></span>
                                <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-500 uppercase flex-shrink-0" x-text="q.type"></span>
                                <span class="text-xs flex-shrink-0"
                                      :class="{'text-green-600': q.difficulty==='easy', 'text-red-500': q.difficulty==='hard', 'text-yellow-600': q.difficulty==='medium'}"
                                      x-text="{'easy':'Facile','medium':'Moyen','hard':'Difficile'}[q.difficulty] || q.difficulty"></span>
                                <span class="text-xs text-gray-400 flex-shrink-0" x-text="q.points + ' pt(s)'"></span>
                            </div>
                            <p class="text-xs text-gray-500 truncate" x-text="q.question_text"></p>
                        </div>
                        <button type="button"
                                @click="detachQuestion(q.id)"
                                class="text-xs text-red-400 hover:text-red-600 hover:underline flex-shrink-0">
                            Retirer
                        </button>
                    </div>
                </template>
            </div>
        </div>

        {{-- ===== RIGHT: Bank + AI ===== --}}
        <div class="flex flex-col gap-3">

            {{-- Tabs --}}
            <div class="flex gap-1 bg-gray-100 rounded p-1">
                <button @click="activeTab = 'bank'"
                        :class="activeTab === 'bank' ? 'bg-white shadow-sm text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                        class="flex-1 text-sm py-1.5 rounded font-medium transition-all">
                    Banque de questions
                </button>
                <button @click="activeTab = 'ai'"
                        :class="activeTab === 'ai' ? 'bg-white shadow-sm text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                        class="flex-1 text-sm py-1.5 rounded font-medium transition-all">
                    Assistant IA
                </button>
            </div>

            {{-- ── BANK TAB ── --}}
            <div x-show="activeTab === 'bank'" class="flex flex-col gap-3">
                <div class="bg-white rounded shadow-sm p-3 flex flex-wrap gap-2">
                    <select x-model="filterType"
                            class="border rounded px-2 py-1.5 text-xs text-gray-600 focus:outline-none focus:ring-1 focus:ring-gray-400">
                        <option value="">Tous types</option>
                        <option value="qcm">QCM</option>
                        <option value="text">Texte</option>
                        <option value="code">Code</option>
                    </select>
                    <select x-model="filterDiff"
                            class="border rounded px-2 py-1.5 text-xs text-gray-600 focus:outline-none focus:ring-1 focus:ring-gray-400">
                        <option value="">Toutes difficultés</option>
                        <option value="easy">Facile</option>
                        <option value="medium">Moyen</option>
                        <option value="hard">Difficile</option>
                    </select>
                    <select x-model="filterCategory"
                            class="border rounded px-2 py-1.5 text-xs text-gray-600 focus:outline-none focus:ring-1 focus:ring-gray-400">
                        <option value="">Toutes catégories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <input type="text" x-model="filterSearch" placeholder="Rechercher..."
                           class="border rounded px-2 py-1.5 text-xs flex-1 min-w-24 focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>

                <div class="space-y-1.5 max-h-[36rem] overflow-y-auto pr-1">
                    @forelse($bankQuestions as $bq)
                        <div class="bg-white rounded border border-gray-200 p-3 flex items-center justify-between gap-3"
                             x-show="bankFilter({{ json_encode(['type' => $bq->type, 'diff' => $bq->difficulty, 'category' => $bq->category ?? '', 'search' => strtolower($bq->title . ' ' . $bq->question_text)]) }})">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm text-gray-700">{{ $bq->title }}</span>
                                    <span class="text-xs px-1.5 py-0.5 rounded bg-gray-100 text-gray-400 uppercase">{{ $bq->type }}</span>
                                    <span class="text-xs {{ $bq->difficulty === 'easy' ? 'text-green-600' : ($bq->difficulty === 'hard' ? 'text-red-500' : 'text-yellow-600') }}">
                                        {{ ['easy' => 'Facile', 'medium' => 'Moyen', 'hard' => 'Difficile'][$bq->difficulty] ?? '' }}
                                    </span>
                                    @if($bq->category)
                                        <span class="text-xs text-gray-400">{{ $bq->category }}</span>
                                    @endif
                                    <span class="text-xs text-gray-400">{{ $bq->points }} pt(s)</span>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('teacher.exams.questions.attach', [$exam, $bq]) }}" class="flex-shrink-0">
                                @csrf
                                <button type="submit" class="text-xs bg-gray-900 text-white px-3 py-1.5 rounded hover:bg-gray-700">
                                    + Ajouter
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="bg-white rounded shadow-sm p-6 text-center text-gray-400 text-sm">
                            Toutes vos questions sont déjà dans cet examen.
                            <a href="{{ route('teacher.question-bank.create') }}" class="text-gray-700 underline ml-1">Créer une question</a>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ── AI TAB ── --}}
            <div x-show="activeTab === 'ai'" class="flex flex-col gap-3">

                <div class="flex gap-1 bg-gray-50 border rounded p-1">
                    <button @click="aiTab = 'questions'"
                            :class="aiTab === 'questions' ? 'bg-white shadow-sm border border-gray-200 text-gray-800' : 'text-gray-500'"
                            class="flex-1 text-xs py-1.5 rounded transition-all">
                        Générer des questions
                    </button>
                    <button @click="aiTab = 'exam'"
                            :class="aiTab === 'exam' ? 'bg-white shadow-sm border border-gray-200 text-gray-800' : 'text-gray-500'"
                            class="flex-1 text-xs py-1.5 rounded transition-all">
                        Brouillon complet
                    </button>
                </div>

                {{-- Generate questions --}}
                <div x-show="aiTab === 'questions'" class="flex flex-col gap-3">
                    <div class="bg-white rounded shadow-sm p-4">
                        <h3 class="text-sm font-medium text-gray-700 mb-3">Générer des questions avec l'IA</h3>
                        <div class="space-y-3">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Matière</label>
                                    <input type="text" x-model="qGen.subject" :placeholder="examSubject || 'Ex: Python, Maths...'"
                                           class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Thème / Chapitre</label>
                                    <input type="text" x-model="qGen.topic" placeholder="Ex: Boucles, POO..."
                                           class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Type</label>
                                    <select x-model="qGen.type" class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                        <option value="qcm">QCM</option>
                                        <option value="text">Texte</option>
                                        <option value="code">Code</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Niveau</label>
                                    <select x-model="qGen.level" class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                        <option value="easy">Débutant</option>
                                        <option value="medium">Intermédiaire</option>
                                        <option value="hard">Avancé</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Nb questions</label>
                                    <input type="number" x-model="qGen.count" min="1" max="10"
                                           class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                            </div>
                            <button @click="generateQuestions()" :disabled="qGenLoading"
                                    class="w-full bg-gray-900 text-white py-2 rounded text-sm hover:bg-gray-700 disabled:opacity-50 flex items-center justify-center gap-2">
                                <svg x-show="qGenLoading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="qGenLoading ? 'Génération en cours...' : 'Générer avec l\'IA'"></span>
                            </button>
                            <div x-show="qGenError" x-text="qGenError" class="text-xs text-red-600 bg-red-50 border border-red-100 rounded p-2"></div>
                        </div>
                    </div>

                    {{-- Preview --}}
                    <div x-show="generatedQuestions.length > 0" class="bg-white rounded shadow-sm p-4">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-sm font-medium text-gray-700">
                                Propositions <span class="text-gray-400 font-normal" x-text="'(' + generatedQuestions.length + ')'"></span>
                            </h3>
                            <div class="flex gap-3">
                                <button @click="acceptAll()" class="text-xs text-green-600 hover:underline">Tout accepter</button>
                                <button @click="rejectAll()" class="text-xs text-red-500 hover:underline">Tout rejeter</button>
                            </div>
                        </div>
                        <div class="space-y-2 max-h-80 overflow-y-auto">
                            <template x-for="(q, i) in generatedQuestions" :key="i">
                                <div class="border rounded p-3 text-sm transition-all"
                                     :class="q.accepted === true ? 'border-green-300 bg-green-50' : (q.accepted === false ? 'border-gray-200 bg-gray-50 opacity-40' : 'border-gray-200')">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-medium text-gray-800 text-xs" x-text="q.title"></p>
                                            <p class="text-xs text-gray-500 mt-0.5 truncate" x-text="q.question_text"></p>
                                            <div class="flex gap-2 mt-1 flex-wrap">
                                                <span class="text-xs px-1.5 py-0.5 bg-gray-100 text-gray-500 rounded uppercase" x-text="q.type"></span>
                                                <span class="text-xs text-gray-400" x-text="{'easy':'Facile','medium':'Moyen','hard':'Difficile'}[q.difficulty]"></span>
                                                <span class="text-xs text-gray-400" x-text="q.points + ' pt(s)'"></span>
                                            </div>
                                            <template x-if="q.type === 'qcm' && q.answers && q.answers.length">
                                                <ul class="mt-1 space-y-0.5">
                                                    <template x-for="a in q.answers">
                                                        <li class="text-xs" :class="a.is_correct ? 'text-green-700 font-medium' : 'text-gray-400'"
                                                            x-text="(a.is_correct ? '✓ ' : '○ ') + a.answer_text"></li>
                                                    </template>
                                                </ul>
                                            </template>
                                        </div>
                                        <div class="flex gap-1 flex-shrink-0">
                                            <button @click="q.accepted = true"
                                                    :class="q.accepted === true ? 'bg-green-500 text-white' : 'border border-green-300 text-green-600 hover:bg-green-50'"
                                                    class="text-xs px-2 py-1 rounded">✓</button>
                                            <button @click="q.accepted = false"
                                                    :class="q.accepted === false ? 'bg-red-400 text-white' : 'border border-red-200 text-red-400 hover:bg-red-50'"
                                                    class="text-xs px-2 py-1 rounded">✗</button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="mt-3 flex items-center gap-2 flex-wrap">
                            <button @click="saveAcceptedQuestions()" :disabled="savingQuestions || acceptedCount === 0"
                                    class="bg-gray-900 text-white px-4 py-1.5 rounded text-xs hover:bg-gray-700 disabled:opacity-50">
                                <span x-text="savingQuestions ? 'Sauvegarde...' : 'Ajouter à l\'examen (' + acceptedCount + ' question(s))'"></span>
                            </button>
                            <button @click="generatedQuestions = []" class="text-xs text-gray-400 hover:underline">Effacer</button>
                        </div>
                        <div x-show="saveSuccess" x-text="saveSuccess" class="mt-2 text-xs text-green-600"></div>
                        <div x-show="saveError" x-text="saveError" class="mt-2 text-xs text-red-600"></div>
                    </div>
                </div>

                {{-- Generate exam draft --}}
                <div x-show="aiTab === 'exam'" class="flex flex-col gap-3">
                    <div class="bg-white rounded shadow-sm p-4">
                        <h3 class="text-sm font-medium text-gray-700 mb-3">Générer un brouillon d'examen complet</h3>
                        <div class="space-y-3">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Matière</label>
                                    <input type="text" x-model="examGen.subject" :placeholder="examSubject || 'Ex: Python'"
                                           class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Durée (min)</label>
                                    <input type="number" x-model="examGen.duration" min="15" max="360"
                                           class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Nb questions</label>
                                    <input type="number" x-model="examGen.total_questions" min="1" max="50"
                                           class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Difficulté</label>
                                    <select x-model="examGen.difficulty" class="w-full border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                        <option value="easy">Facile</option>
                                        <option value="medium">Intermédiaire</option>
                                        <option value="hard">Difficile</option>
                                        <option value="mixed">Progressive</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Répartition (QCM / Texte / Code)</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <input type="number" x-model="examGen.qcm_count" min="0" placeholder="QCM"
                                           class="border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                    <input type="number" x-model="examGen.text_count" min="0" placeholder="Texte"
                                           class="border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                    <input type="number" x-model="examGen.code_count" min="0" placeholder="Code"
                                           class="border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                                </div>
                            </div>
                            <button @click="generateExamDraft()" :disabled="examGenLoading"
                                    class="w-full bg-gray-900 text-white py-2 rounded text-sm hover:bg-gray-700 disabled:opacity-50 flex items-center justify-center gap-2">
                                <svg x-show="examGenLoading" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span x-text="examGenLoading ? 'Génération...' : 'Générer le plan d\'examen'"></span>
                            </button>
                            <div x-show="examGenError" x-text="examGenError" class="text-xs text-red-600 bg-red-50 border border-red-100 rounded p-2"></div>
                        </div>
                    </div>

                    <div x-show="examDraft" class="bg-white rounded shadow-sm p-4">
                        <h3 class="text-sm font-semibold text-gray-800 mb-0.5" x-text="examDraft && examDraft.title"></h3>
                        <p class="text-xs text-gray-500 mb-2" x-text="examDraft && examDraft.description"></p>
                        <p class="text-xs text-gray-400 mb-3"
                           x-text="examDraft ? examDraft.questions.length + ' questions — ' + examDraft.questions.reduce((s,q) => s+(+q.points||0), 0) + ' pts' : ''"></p>
                        <div class="space-y-1.5 max-h-64 overflow-y-auto mb-3">
                            <template x-if="examDraft" x-for="(q, i) in examDraft.questions" :key="i">
                                <div class="border border-gray-200 rounded p-2 text-xs">
                                    <span class="font-medium text-gray-800" x-text="(i+1) + '. ' + q.title"></span>
                                    <span class="ml-2 px-1.5 py-0.5 bg-gray-100 text-gray-500 rounded uppercase" x-text="q.type"></span>
                                    <span class="ml-1 text-gray-400" x-text="q.points + ' pt(s)'"></span>
                                    <p class="text-gray-500 mt-0.5 truncate" x-text="q.question_text"></p>
                                </div>
                            </template>
                        </div>
                        <div class="flex gap-2 items-center">
                            <button @click="importDraftToExam()" :disabled="importingDraft"
                                    class="bg-gray-900 text-white px-4 py-1.5 rounded text-xs hover:bg-gray-700 disabled:opacity-50">
                                <span x-text="importingDraft ? 'Import...' : 'Importer dans cet examen'"></span>
                            </button>
                            <button @click="examDraft = null" class="text-xs text-gray-400 hover:underline">Annuler</button>
                        </div>
                        <div x-show="importSuccess" x-text="importSuccess" class="mt-2 text-xs text-green-600"></div>
                        <div x-show="importError" x-text="importError" class="mt-2 text-xs text-red-600"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function examBuilder(csrfToken, examId, examSubject) {
    return {
        csrfToken, examId, examSubject,
        activeTab: 'bank',
        aiTab: 'questions',

        // Bank filters
        filterType: '', filterDiff: '', filterCategory: '', filterSearch: '',

        // Exam questions (mirrors server state)
        examQuestions: @json($exam->questions->map(fn($q) => [
            'id'            => $q->id,
            'title'         => $q->title,
            'question_text' => $q->question_text,
            'type'          => $q->type,
            'difficulty'    => $q->difficulty,
            'points'        => $q->points,
        ])),

        // AI question gen
        qGen: { subject: '', topic: '', type: 'qcm', level: 'medium', count: 3 },
        qGenLoading: false, qGenError: '',
        generatedQuestions: [],
        savingQuestions: false, saveSuccess: '', saveError: '',

        // AI exam gen
        examGen: {
            subject: '',
            duration: {{ $exam->duration ?? 60 }},
            total_questions: 10,
            qcm_count: 5, text_count: 3, code_count: 2,
            difficulty: 'mixed'
        },
        examGenLoading: false, examGenError: '',
        examDraft: null,
        importingDraft: false, importSuccess: '', importError: '',

        init() {
            this.qGen.subject = this.examSubject;
            this.examGen.subject = this.examSubject;
        },

        get totalPoints() {
            return this.examQuestions.reduce((s, q) => s + (q.points || 0), 0);
        },
        get acceptedCount() {
            return this.generatedQuestions.filter(q => q.accepted === true).length;
        },

        bankFilter(q) {
            if (this.filterType && q.type !== this.filterType) return false;
            if (this.filterDiff && q.diff !== this.filterDiff) return false;
            if (this.filterCategory && q.category !== this.filterCategory) return false;
            if (this.filterSearch && !q.search.includes(this.filterSearch.toLowerCase())) return false;
            return true;
        },

        async detachQuestion(questionId) {
            if (!confirm('Retirer cette question de l\'examen ?')) return;
            try {
                const res = await fetch(`/teacher/exams/${this.examId}/questions/${questionId}/detach`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrfToken, 'X-HTTP-Method-Override': 'DELETE', 'Accept': 'application/json' },
                });
                if (res.ok || res.status === 302) {
                    this.examQuestions = this.examQuestions.filter(q => q.id !== questionId);
                } else {
                    window.location.reload();
                }
            } catch {
                window.location.reload();
            }
        },

        async generateQuestions() {
            if (!this.qGen.topic.trim()) { this.qGenError = 'Veuillez indiquer un thème.'; return; }
            if (!this.qGen.subject.trim()) { this.qGenError = 'Veuillez indiquer la matière.'; return; }
            this.qGenLoading = true; this.qGenError = ''; this.generatedQuestions = [];
            try {
                const res = await fetch('{{ route('teacher.ai.generate-questions') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify(this.qGen),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.error || 'Erreur lors de la génération.');
                this.generatedQuestions = (data.questions || []).map(q => ({ ...q, accepted: null }));
            } catch (e) { this.qGenError = e.message; }
            finally { this.qGenLoading = false; }
        },

        acceptAll() { this.generatedQuestions = this.generatedQuestions.map(q => ({ ...q, accepted: true })); },
        rejectAll() { this.generatedQuestions = this.generatedQuestions.map(q => ({ ...q, accepted: false })); },

        async saveAcceptedQuestions() {
            const accepted = this.generatedQuestions.filter(q => q.accepted === true);
            if (!accepted.length) return;
            this.savingQuestions = true; this.saveSuccess = ''; this.saveError = '';
            try {
                const res = await fetch('{{ route('teacher.ai.ai.save-questions') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ questions: accepted, exam_id: this.examId }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.error || 'Erreur lors de la sauvegarde.');
                this.saveSuccess = data.message + ' Rechargement...';
                this.generatedQuestions = this.generatedQuestions.filter(q => q.accepted !== true);
                setTimeout(() => window.location.reload(), 1000);
            } catch (e) { this.saveError = e.message; }
            finally { this.savingQuestions = false; }
        },

        async generateExamDraft() {
            if (!this.examGen.subject.trim()) { this.examGenError = 'Veuillez indiquer la matière.'; return; }
            this.examGenLoading = true; this.examGenError = ''; this.examDraft = null;
            try {
                const res = await fetch('{{ route('teacher.ai.generate-exam-draft') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify(this.examGen),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.error || 'Erreur lors de la génération.');
                this.examDraft = data.draft;
            } catch (e) { this.examGenError = e.message; }
            finally { this.examGenLoading = false; }
        },

        async importDraftToExam() {
            if (!this.examDraft) return;
            this.importingDraft = true; this.importSuccess = ''; this.importError = '';
            try {
                const res = await fetch('{{ route('teacher.ai.ai.save-questions') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' },
                    body: JSON.stringify({ questions: this.examDraft.questions, exam_id: this.examId }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.error || 'Erreur lors de l\'import.');
                this.importSuccess = data.message + ' Rechargement...';
                setTimeout(() => window.location.reload(), 1200);
            } catch (e) { this.importError = e.message; }
            finally { this.importingDraft = false; }
        },
    };
}
</script>
@endpush
