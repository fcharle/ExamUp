@extends('layouts.teacher')

@section('title', 'Nouveau conseil')

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.tips.index') }}" class="text-sm text-gray-400 hover:text-gray-600">← Conseils</a>
    </div>

    <div class="max-w-xl bg-white rounded shadow-sm p-6">
        <form method="POST" action="{{ route('teacher.tips.store') }}" class="space-y-5">
            @csrf

            @if(request('redirect_back'))
                <input type="hidden" name="redirect_back" value="{{ request('redirect_back') }}">
            @endif

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Étudiant <span class="text-red-500">*</span></label>
                <select name="student_id" required
                        class="w-full border rounded px-3 py-2 text-sm @error('student_id') border-red-400 @enderror">
                    <option value="">— Choisir un étudiant —</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}"
                            {{ (old('student_id', $selectedStudent) == $student->id) ? 'selected' : '' }}>
                            {{ $student->name }}
                        </option>
                    @endforeach
                </select>
                @error('student_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Matière</label>
                <select name="subject_id"
                        class="w-full border rounded px-3 py-2 text-sm">
                    <option value="">— Aucune matière —</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}"
                            {{ (old('subject_id', $selectedSubject) == $subject->id) ? 'selected' : '' }}>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Titre <span class="text-red-500">*</span></label>
                <input type="text" name="title" required value="{{ old('title') }}"
                       placeholder="Ex : Revoir les boucles en Java"
                       class="w-full border rounded px-3 py-2 text-sm @error('title') border-red-400 @enderror">
                @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                <textarea name="description" rows="4"
                          placeholder="Détails sur ce que l'étudiant doit revoir..."
                          class="w-full border rounded px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Priorité</label>
                <div class="flex gap-3">
                    @foreach(['low' => ['Faible', 'border-gray-300 text-gray-600'], 'medium' => ['Moyenne', 'border-yellow-400 text-yellow-700'], 'high' => ['Haute', 'border-red-400 text-red-600']] as $val => $config)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="priority" value="{{ $val }}"
                                   {{ old('priority', 'medium') === $val ? 'checked' : '' }}
                                   class="accent-gray-900">
                            <span class="text-sm border-b-2 {{ $config[1] }}">{{ $config[0] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                    Ajouter le conseil
                </button>
                <a href="{{ route('teacher.tips.index') }}"
                   class="border border-gray-300 text-gray-600 px-5 py-2 rounded text-sm hover:bg-gray-50">
                    Annuler
                </a>
            </div>
        </form>
    </div>
@endsection
