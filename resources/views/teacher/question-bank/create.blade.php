@extends('layouts.teacher')

@section('title', 'Nouvelle question — Banque')

@push('styles')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
@endpush

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.question-bank.index') }}" class="text-sm text-gray-500 hover:underline">
            &larr; Banque de questions
        </a>
    </div>

    <div class="max-w-2xl">
        <div class="bg-white rounded shadow-sm p-6">
            <form method="POST" action="{{ route('teacher.question-bank.store') }}" class="space-y-5" id="questionForm">
                @csrf

                @if($errors->any())
                    <div class="p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Titre</label>
                        <input type="text" name="title" value="{{ old('title') }}"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Catégorie</label>
                        <input type="text" name="category" value="{{ old('category') }}"
                               placeholder="ex: Algorithmique, SQL…"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Difficulté</label>
                        <select name="difficulty" class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            <option value="easy" {{ old('difficulty') === 'easy' ? 'selected' : '' }}>Facile</option>
                            <option value="medium" {{ old('difficulty', 'medium') === 'medium' ? 'selected' : '' }}>Moyen</option>
                            <option value="hard" {{ old('difficulty') === 'hard' ? 'selected' : '' }}>Difficile</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Énoncé</label>
                    <textarea name="question_text" rows="3"
                              class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                              required>{{ old('question_text') }}</textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                        <select name="type" id="typeSelect"
                                class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            <option value="qcm" {{ old('type') === 'qcm' ? 'selected' : '' }}>QCM</option>
                            <option value="text" {{ old('type') === 'text' ? 'selected' : '' }}>Texte libre</option>
                            <option value="code" {{ old('type') === 'code' ? 'selected' : '' }}>Code</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Points</label>
                        <input type="number" name="points" value="{{ old('points', 1) }}" min="1"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400" required>
                    </div>
                </div>

                {{-- QCM Section --}}
                <div id="qcmSection">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Réponses</label>
                    <div id="answersList" class="space-y-2">
                        @foreach(old('answers', [['answer_text' => '', 'is_correct' => false], ['answer_text' => '', 'is_correct' => false]]) as $i => $answer)
                            <div class="flex items-center gap-2">
                                <input type="text" name="answers[{{ $i }}][answer_text]"
                                       value="{{ $answer['answer_text'] ?? '' }}"
                                       placeholder="Réponse {{ $i + 1 }}"
                                       class="flex-1 border rounded px-3 py-1.5 text-sm">
                                <label class="flex items-center gap-1 text-sm text-gray-600 whitespace-nowrap">
                                    <input type="checkbox" name="answers[{{ $i }}][is_correct]" value="1"
                                           {{ !empty($answer['is_correct']) ? 'checked' : '' }}>
                                    Correcte
                                </label>
                                <button type="button" onclick="this.closest('.flex').remove()"
                                        class="text-red-400 hover:text-red-600 text-xs">✕</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" id="addAnswer" class="mt-2 text-sm text-gray-500 hover:underline">
                        + Ajouter une réponse
                    </button>
                </div>

                {{-- Code Section --}}
                <div id="codeSection" class="hidden space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Langage</label>
                        <select name="language" class="w-full border rounded px-3 py-2 text-sm">
                            <option value="">— Choisir —</option>
                            <option value="javascript" {{ old('language') === 'javascript' ? 'selected' : '' }}>JavaScript</option>
                            <option value="python" {{ old('language') === 'python' ? 'selected' : '' }}>Python</option>
                            <option value="java" {{ old('language') === 'java' ? 'selected' : '' }}>Java</option>
                            <option value="php" {{ old('language') === 'php' ? 'selected' : '' }}>PHP</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Code de départ (optionnel)</label>
                        <textarea name="starter_code" rows="6"
                                  class="w-full border rounded px-3 py-2 text-sm font-mono">{{ old('starter_code') }}</textarea>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button type="submit" class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                        Enregistrer dans la banque
                    </button>
                    <a href="{{ route('teacher.question-bank.index') }}"
                       class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">Annuler</a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const typeSelect = document.getElementById('typeSelect');
        const qcmSection = document.getElementById('qcmSection');
        const codeSection = document.getElementById('codeSection');
        const answersList = document.getElementById('answersList');
        let answerIndex = {{ count(old('answers', [[], []])) }};

        function toggleSections() {
            const type = typeSelect.value;
            qcmSection.classList.toggle('hidden', type !== 'qcm');
            codeSection.classList.toggle('hidden', type !== 'code');
        }
        typeSelect.addEventListener('change', toggleSections);
        toggleSections();

        document.getElementById('addAnswer').addEventListener('click', () => {
            const div = document.createElement('div');
            div.className = 'flex items-center gap-2';
            div.innerHTML = `
                <input type="text" name="answers[${answerIndex}][answer_text]"
                       placeholder="Réponse ${answerIndex + 1}"
                       class="flex-1 border rounded px-3 py-1.5 text-sm">
                <label class="flex items-center gap-1 text-sm text-gray-600 whitespace-nowrap">
                    <input type="checkbox" name="answers[${answerIndex}][is_correct]" value="1"> Correcte
                </label>
                <button type="button" onclick="this.closest('.flex').remove()"
                        class="text-red-400 hover:text-red-600 text-xs">✕</button>`;
            answersList.appendChild(div);
            answerIndex++;
        });
    </script>
@endpush
