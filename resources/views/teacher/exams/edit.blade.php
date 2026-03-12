@extends('layouts.teacher')

@section('title', 'Modifier l\'examen')

@section('content')
    <div class="max-w-2xl">
        <div class="bg-white rounded shadow-sm p-6">
            <form method="POST" action="{{ route('teacher.exams.update', $exam) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Titre</label>
                    <input type="text" name="title" value="{{ old('title', $exam->title) }}"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                           required>
                    @error('title') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">{{ old('description', $exam->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Durée (minutes)</label>
                    <input type="number" name="duration" value="{{ old('duration', $exam->duration) }}" min="1"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                           required>
                    @error('duration') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Matière</label>
                    <select name="subject_id"
                            class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        <option value="">— Aucune —</option>
                        @foreach($subjects as $subject)
                            <option value="{{ $subject->id }}"
                                {{ old('subject_id', $exam->subject_id) == $subject->id ? 'selected' : '' }}>
                                {{ $subject->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                    <select name="status"
                            class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        <option value="draft" {{ old('status', $exam->status) === 'draft' ? 'selected' : '' }}>Brouillon</option>
                        <option value="published" {{ old('status', $exam->status) === 'published' ? 'selected' : '' }}>Publié</option>
                    </select>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                        Enregistrer
                    </button>
                    <a href="{{ route('teacher.exams.show', $exam) }}"
                       class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
