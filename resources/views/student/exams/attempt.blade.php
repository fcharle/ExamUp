@extends('layouts.exam')

@section('title', $attempt->assignment->exam->title)

@push('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css">
    <style>
        .CodeMirror { height: 240px; font-size: 13px; }
        body { user-select: none; }
        .allow-select { user-select: text; }
        .dot-answered  { background-color: #16a34a; }
        .dot-current   { background-color: #1d4ed8; box-shadow: 0 0 0 2px #93c5fd; }
        .dot-unanswered { background-color: #d1d5db; }
    </style>
@endpush

@php
    $exam       = $attempt->assignment->exam;
    $assignment = $attempt->assignment;
    $duration   = $assignment->effectiveDuration();
    $total      = count($questions);
@endphp

@section('body')

{{-- Overlay plein écran --}}
<div id="fsWarning" class="fixed inset-0 bg-black/70 z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl p-8 max-w-sm text-center shadow-2xl">
        <div class="text-4xl mb-3" id="fsIcon">🖥️</div>
        <h2 class="text-lg font-bold text-gray-800 mb-2" id="fsTitle">Passer en mode examen</h2>
        <p class="text-sm text-gray-500 mb-5" id="fsMsg">Pour commencer, passez en plein écran. Toute sortie du plein écran sera enregistrée.</p>
        <button onclick="enterFullscreen()"
                class="bg-gray-900 text-white px-6 py-2 rounded text-sm hover:bg-gray-700">
            Passer en plein écran
        </button>
    </div>
</div>

{{-- HEADER --}}
<header class="bg-white border-b flex-shrink-0 px-4 py-2.5 flex items-center gap-3">

    <div class="flex-1 min-w-0">
        <div class="font-semibold text-gray-800 truncate text-sm">{{ $exam->title }}</div>
        <div class="text-xs text-gray-400">{{ $assignment->classroom->name }}</div>
    </div>

    {{-- Dots progression --}}
    <div class="flex items-center gap-1 flex-wrap" id="progressDots">
        @foreach($questions as $i => $question)
            <button type="button"
                    onclick="goTo({{ $i }})"
                    class="w-4 h-4 rounded-full transition-all dot-unanswered"
                    id="dot_{{ $i }}"
                    title="Q{{ $i + 1 }}">
            </button>
        @endforeach
    </div>

    <div class="text-xs text-gray-400 whitespace-nowrap">
        <span id="answeredCount">0</span>/{{ $total }}
    </div>

    {{-- Statut sauvegarde --}}
    <div id="saveStatus" class="hidden text-xs text-green-600 whitespace-nowrap flex items-center gap-1">
        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
        </svg>
        <span id="saveTime"></span>
    </div>

    {{-- Timer --}}
    <div id="timer"
         class="font-mono font-bold text-base px-3 py-1 rounded bg-gray-100 text-gray-800 min-w-[76px] text-center">
        --:--
    </div>

    {{-- Bouton plein écran --}}
    <button type="button" onclick="enterFullscreen()" title="Plein écran"
            class="text-gray-400 hover:text-gray-700 p-1.5 rounded hover:bg-gray-100">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"/>
        </svg>
    </button>
</header>

{{-- CONTENU : questions --}}
<main class="flex-1 overflow-y-auto">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <form id="examForm" method="POST" action="{{ route('student.attempts.submit', $attempt) }}">
            @csrf

            @foreach($questions as $i => $question)
                @php $saved = $savedAnswers->get($question->id); @endphp

                <div class="question-panel {{ $i === 0 ? '' : 'hidden' }}"
                     data-index="{{ $i }}"
                     data-question-id="{{ $question->id }}"
                     data-type="{{ $question->type }}">

                    <div class="flex items-start justify-between mb-6">
                        <div class="flex-1">
                            <div class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-1">
                                Question {{ $i + 1 }} sur {{ $total }}
                            </div>
                            <h2 class="text-xl font-semibold text-gray-800 allow-select leading-snug">
                                {{ $question->title }}
                            </h2>
                            @if($question->question_text)
                                <p class="text-sm text-gray-600 mt-2 allow-select leading-relaxed">
                                    {{ $question->question_text }}
                                </p>
                            @endif
                        </div>
                        <span class="ml-4 flex-shrink-0 text-xs font-medium bg-gray-100 text-gray-600 px-2.5 py-1 rounded-full">
                            {{ $question->points }} pt(s)
                        </span>
                    </div>

                    {{-- QCM --}}
                    @if($question->type === 'qcm')
                        <div class="space-y-2.5">
                            @foreach($question->answers as $answer)
                                <label class="flex items-center gap-3 p-4 rounded-xl border-2 border-gray-100 cursor-pointer
                                              hover:border-blue-200 hover:bg-blue-50/50 transition-all
                                              has-[:checked]:border-blue-400 has-[:checked]:bg-blue-50">
                                    <input type="radio"
                                           name="answers[{{ $question->id }}]"
                                           value="{{ $answer->id }}"
                                           class="w-4 h-4 accent-blue-600"
                                           data-question="{{ $question->id }}"
                                           {{ $saved && $saved->answer_text == $answer->id ? 'checked' : '' }}
                                           onchange="onAnswerChange({{ $question->id }})">
                                    <span class="text-sm text-gray-800 allow-select">{{ $answer->answer_text }}</span>
                                </label>
                            @endforeach
                        </div>

                    {{-- Texte libre --}}
                    @elseif($question->type === 'text')
                        <textarea name="answers[{{ $question->id }}]"
                                  rows="7"
                                  placeholder="Rédigez votre réponse ici…"
                                  data-question="{{ $question->id }}"
                                  oninput="onAnswerChange({{ $question->id }})"
                                  class="w-full border-2 border-gray-100 rounded-xl px-4 py-3 text-sm focus:outline-none
                                         focus:border-blue-400 resize-y allow-select transition-colors">{{ $saved ? $saved->answer_text : '' }}</textarea>

                    {{-- Code --}}
                    @elseif($question->type === 'code')
                        <div>
                            @if($question->language)
                                <div class="text-xs font-medium text-gray-400 uppercase mb-1">{{ $question->language }}</div>
                            @endif
                            <div class="rounded-xl overflow-hidden border-2 border-gray-100">
                                <textarea class="code-editor allow-select"
                                          data-language="{{ $question->language }}"
                                          data-question="{{ $question->id }}"
                                          id="editor_{{ $question->id }}">{{ $saved ? $saved->answer_text : $question->starter_code }}</textarea>
                            </div>
                            <input type="hidden"
                                   name="answers[{{ $question->id }}]"
                                   id="hidden_{{ $question->id }}"
                                   value="{{ $saved ? $saved->answer_text : $question->starter_code }}">
                        </div>
                    @endif

                </div>
            @endforeach
        </form>
    </div>
</main>

{{-- FOOTER navigation --}}
<footer class="bg-white border-t flex-shrink-0 px-4 py-3 flex items-center justify-between">
    <button type="button" onclick="goTo(currentIndex - 1)"
            id="btnPrev"
            class="flex items-center gap-2 px-4 py-2 rounded-lg border text-sm text-gray-700
                   hover:bg-gray-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Précédente
    </button>

    <span class="text-sm text-gray-400">
        <span id="currentNum">1</span> / {{ $total }}
    </span>

    <div class="flex items-center gap-2">
        <button type="button" onclick="goTo(currentIndex + 1)"
                id="btnNext"
                class="flex items-center gap-2 px-4 py-2 rounded-lg border text-sm text-gray-700
                       hover:bg-gray-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
            Suivante
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </button>

        <button type="button" onclick="submitExam()"
                class="bg-gray-900 text-white px-5 py-2 rounded-lg text-sm hover:bg-gray-700 transition-colors ml-1">
            Terminer l'examen
        </button>
    </div>
</footer>

@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/python/python.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/clike/clike.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/php/php.min.js"></script>
<script>
// ================================================================
// Configuration
// ================================================================
const AUTOSAVE_URL     = "{{ route('student.attempts.autosave', $attempt) }}";
const EVENT_URL        = "{{ route('student.attempts.event', $attempt) }}";
const CSRF_TOKEN       = document.querySelector('meta[name="csrf-token"]').content;
const DURATION_MINUTES = {{ $duration }};
const STARTED_AT       = new Date('{{ $attempt->started_at->toISOString() }}');

@if($assignment->mode === 'supervised' && $assignment->ends_at)
const END_AT = (function() {
    const byDuration = new Date(STARTED_AT.getTime() + DURATION_MINUTES * 60 * 1000);
    const endsAt = new Date('{{ $assignment->ends_at->toISOString() }}');
    return byDuration < endsAt ? byDuration : endsAt;
})();
@else
const END_AT = new Date(STARTED_AT.getTime() + DURATION_MINUTES * 60 * 1000);
@endif

// ================================================================
// CodeMirror
// ================================================================
const langModes = { javascript: 'javascript', python: 'python', java: 'text/x-java', php: 'application/x-httpd-php' };
const editors = {};

document.querySelectorAll('.code-editor').forEach(textarea => {
    const qid = textarea.dataset.question;
    const editor = CodeMirror.fromTextArea(textarea, {
        mode: langModes[textarea.dataset.language] || 'text/plain',
        theme: 'dracula',
        lineNumbers: true,
        indentUnit: 4,
        tabSize: 4,
        lineWrapping: true,
    });
    editors[qid] = editor;
    editor.on('change', () => {
        const h = document.getElementById('hidden_' + qid);
        if (h) h.value = editor.getValue();
        onAnswerChange(parseInt(qid));
    });
});

function syncCodeEditors() {
    for (const [qid, editor] of Object.entries(editors)) {
        const h = document.getElementById('hidden_' + qid);
        if (h) h.value = editor.getValue();
    }
}

// ================================================================
// Navigation
// ================================================================
const panels = document.querySelectorAll('.question-panel');
let currentIndex = 0;

function goTo(index) {
    if (index < 0 || index >= panels.length) return;
    triggerAutosave();

    panels[currentIndex].classList.add('hidden');
    updateDot(currentIndex);

    currentIndex = index;
    panels[currentIndex].classList.remove('hidden');
    document.getElementById('currentNum').textContent = currentIndex + 1;

    // Dot courant
    const dot = document.getElementById('dot_' + currentIndex);
    dot.classList.remove('dot-answered', 'dot-unanswered', 'dot-current');
    dot.classList.add('dot-current');

    document.getElementById('btnPrev').disabled = currentIndex === 0;
    document.getElementById('btnNext').disabled = currentIndex === panels.length - 1;

    const qid = panels[currentIndex].dataset.questionId;
    if (editors[qid]) setTimeout(() => editors[qid].refresh(), 10);
}

// ================================================================
// État des réponses / progression
// ================================================================
function isAnswered(panel) {
    const type = panel.dataset.type;
    const qid  = panel.dataset.questionId;
    if (type === 'qcm')  return !!panel.querySelector('input[type="radio"]:checked');
    if (type === 'text') { const t = panel.querySelector('textarea'); return t && t.value.trim().length > 0; }
    if (type === 'code') {
        const e = editors[qid];
        if (e) return e.getValue().trim().length > 0;
        const h = document.getElementById('hidden_' + qid);
        return h && h.value.trim().length > 0;
    }
    return false;
}

function updateDot(index) {
    if (index === currentIndex) return;
    const dot = document.getElementById('dot_' + index);
    dot.classList.remove('dot-answered', 'dot-unanswered', 'dot-current');
    dot.classList.add(isAnswered(panels[index]) ? 'dot-answered' : 'dot-unanswered');
}

function updateAllDots() {
    panels.forEach((_, i) => { if (i !== currentIndex) updateDot(i); });
    const answered = Array.from(panels).filter(p => isAnswered(p)).length;
    document.getElementById('answeredCount').textContent = answered;
}

function onAnswerChange(qid) {
    updateAllDots();
    scheduleAutosave();
}

// Init
goTo(0);
updateAllDots();

// ================================================================
// Chronomètre
// ================================================================
const timerEl = document.getElementById('timer');
let timerExpired = false;

function updateTimer() {
    const remaining = Math.max(0, Math.floor((END_AT - new Date()) / 1000));
    const m = Math.floor(remaining / 60).toString().padStart(2, '0');
    const s = (remaining % 60).toString().padStart(2, '0');
    timerEl.textContent = m + ':' + s;

    timerEl.className = 'font-mono font-bold text-base px-3 py-1 rounded min-w-[76px] text-center ' +
        (remaining <= 60 ? 'bg-red-100 text-red-700' :
         remaining <= 300 ? 'bg-orange-100 text-orange-700' :
         'bg-gray-100 text-gray-800');

    if (remaining <= 0 && !timerExpired) {
        timerExpired = true;
        syncCodeEditors();
        document.getElementById('examForm').submit();
    }
}

updateTimer();
setInterval(updateTimer, 1000);

// ================================================================
// Sauvegarde automatique
// ================================================================
let autosaveTimer = null;

function collectAnswers() {
    syncCodeEditors();
    const answers = {};
    const formData = new FormData(document.getElementById('examForm'));
    for (const [key, value] of formData.entries()) {
        const m = key.match(/^answers\[(\d+)\]$/);
        if (m) answers[m[1]] = value;
    }
    return answers;
}

async function triggerAutosave() {
    try {
        const resp = await fetch(AUTOSAVE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
            body: JSON.stringify({ answers: collectAnswers() }),
        });
        if (resp.ok) {
            const data = await resp.json();
            document.getElementById('saveTime').textContent = data.saved_at;
            document.getElementById('saveStatus').classList.remove('hidden');
        }
    } catch (e) {}
}

function scheduleAutosave() {
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(triggerAutosave, 2000);
}

setInterval(triggerAutosave, 30000);

// ================================================================
// Surveillance
// ================================================================
function logEvent(type) {
    fetch(EVENT_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
        body: JSON.stringify({ event_type: type }),
    }).catch(() => {});
}

document.addEventListener('visibilitychange', () => { if (document.hidden) logEvent('tab_hidden'); });
window.addEventListener('blur', () => logEvent('window_blur'));
document.addEventListener('copy', () => logEvent('copy_attempt'));

// ================================================================
// Plein écran
// ================================================================
function enterFullscreen() {
    document.documentElement.requestFullscreen().catch(() => {});
    document.getElementById('fsWarning').classList.add('hidden');
}

document.addEventListener('fullscreenchange', () => {
    if (!document.fullscreenElement) {
        logEvent('fullscreen_exit');
        const warn = document.getElementById('fsWarning');
        document.getElementById('fsIcon').textContent = '⚠️';
        document.getElementById('fsTitle').textContent = 'Mode examen interrompu';
        document.getElementById('fsMsg').textContent = 'Vous avez quitté le plein écran. Cet événement a été enregistré.';
        warn.classList.remove('hidden');
        warn.style.display = '';
    } else {
        document.getElementById('fsWarning').classList.add('hidden');
    }
});

// ================================================================
// Soumission finale
// ================================================================
let submitting = false;

async function submitExam() {
    const unanswered = Array.from(panels).filter(p => !isAnswered(p)).length;
    const msg = unanswered > 0
        ? `Vous avez ${unanswered} question(s) sans réponse. Terminer quand même ?`
        : 'Terminer l\'examen et soumettre vos réponses ?';
    if (!confirm(msg)) return;
    submitting = true;
    syncCodeEditors();
    await triggerAutosave();
    document.getElementById('examForm').submit();
}

window.addEventListener('beforeunload', (e) => {
    if (!submitting && !timerExpired) { e.preventDefault(); e.returnValue = ''; }
});
</script>
@endpush
