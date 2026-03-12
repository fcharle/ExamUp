@extends('layouts.teacher')

@section('title', 'Banque de questions')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <div>
            <p class="text-sm text-gray-500">{{ $questions->total() }} question(s) dans la banque commune</p>
        </div>
        <a href="{{ route('teacher.question-bank.create') }}"
           class="bg-gray-900 text-white text-sm px-4 py-2 rounded hover:bg-gray-700">
            + Nouvelle question
        </a>
    </div>

    {{-- Filtres --}}
    <form method="GET" class="bg-white rounded shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Type</label>
            <select name="type" class="border rounded px-3 py-1.5 text-sm">
                <option value="">Tous</option>
                <option value="qcm" {{ request('type') === 'qcm' ? 'selected' : '' }}>QCM</option>
                <option value="text" {{ request('type') === 'text' ? 'selected' : '' }}>Texte</option>
                <option value="code" {{ request('type') === 'code' ? 'selected' : '' }}>Code</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Difficulté</label>
            <select name="difficulty" class="border rounded px-3 py-1.5 text-sm">
                <option value="">Toutes</option>
                <option value="easy" {{ request('difficulty') === 'easy' ? 'selected' : '' }}>Facile</option>
                <option value="medium" {{ request('difficulty') === 'medium' ? 'selected' : '' }}>Moyen</option>
                <option value="hard" {{ request('difficulty') === 'hard' ? 'selected' : '' }}>Difficile</option>
            </select>
        </div>
        @if($categories->isNotEmpty())
            <div>
                <label class="block text-xs text-gray-500 mb-1">Catégorie</label>
                <select name="category" class="border rounded px-3 py-1.5 text-sm">
                    <option value="">Toutes</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button type="submit" class="bg-gray-100 border text-gray-700 text-sm px-4 py-1.5 rounded hover:bg-gray-200">
            Filtrer
        </button>
        @if(request()->hasAny(['type', 'difficulty', 'category']))
            <a href="{{ route('teacher.question-bank.index') }}" class="text-sm text-gray-400 hover:underline">
                Réinitialiser
            </a>
        @endif
    </form>

    @if($questions->isEmpty())
        <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400">
            Aucune question dans la banque. Soyez le premier à en créer une.
        </div>
    @else
        <div class="space-y-3">
            @foreach($questions as $question)
                <div class="bg-white rounded shadow-sm p-5 flex items-start justify-between gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <span class="font-medium text-gray-800 text-sm">{{ $question->title }}</span>
                            <span class="text-xs px-2 py-0.5 rounded bg-gray-100 text-gray-500">{{ strtoupper($question->type) }}</span>
                            <span class="text-xs px-2 py-0.5 rounded {{ $question->difficulty === 'easy' ? 'bg-green-100 text-green-700' : ($question->difficulty === 'hard' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700') }}">
                                {{ ['easy' => 'Facile', 'medium' => 'Moyen', 'hard' => 'Difficile'][$question->difficulty] ?? $question->difficulty }}
                            </span>
                            @if($question->category)
                                <span class="text-xs text-gray-400">{{ $question->category }}</span>
                            @endif
                            <span class="text-xs text-gray-400">{{ $question->points }} pt(s)</span>
                        </div>
                        <p class="text-sm text-gray-500 truncate">{{ $question->question_text }}</p>
                        <p class="text-xs text-gray-400 mt-1">Créée par {{ $question->teacher->name ?? 'inconnu' }}</p>
                    </div>
                    @if($question->teacher_id === auth()->id())
                    <div class="flex gap-3 text-sm flex-shrink-0">
                        <a href="{{ route('teacher.question-bank.edit', $question) }}"
                           class="text-gray-500 hover:underline">Modifier</a>
                        <form method="POST" action="{{ route('teacher.question-bank.destroy', $question) }}"
                              onsubmit="return confirm('Supprimer cette question ?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:underline">Supprimer</button>
                        </form>
                    </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $questions->links() }}</div>
    @endif
@endsection
