@extends('layouts.teacher')

@section('title', 'Assigner — ' . $exam->title)

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.exams.show', $exam) }}" class="text-sm text-gray-500 hover:underline">
            &larr; Retour à {{ $exam->title }}
        </a>
    </div>

    <div class="max-w-xl">
        <div class="bg-white rounded shadow-sm p-6">
            @if($classrooms->isEmpty())
                <p class="text-gray-400 text-sm">
                    Vous n'avez aucune classe. Contactez l'administrateur pour en créer une.
                </p>
            @else
                @if($errors->any())
                    <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                        @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('teacher.exams.assign.store', $exam) }}" class="space-y-5" id="assignForm">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Classe</label>
                        <select name="classroom_id"
                                class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                                required>
                            <option value="">— Choisir une classe —</option>
                            @foreach($classrooms as $classroom)
                                <option value="{{ $classroom->id }}"
                                        {{ old('classroom_id') == $classroom->id ? 'selected' : '' }}
                                        {{ in_array($classroom->id, $assignedClassroomIds) ? 'data-already=1' : '' }}>
                                    {{ $classroom->name }}
                                    {{ in_array($classroom->id, $assignedClassroomIds) ? '(déjà assigné — sera mis à jour)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Mode de passage</label>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="mode" value="deadline" id="modeDeadline"
                                       {{ old('mode', 'deadline') === 'deadline' ? 'checked' : '' }}>
                                Date limite
                            </label>
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="radio" name="mode" value="supervised" id="modeSupervised"
                                       {{ old('mode') === 'supervised' ? 'checked' : '' }}>
                                Créneau surveillé
                            </label>
                        </div>
                    </div>

                    {{-- Mode deadline --}}
                    <div id="deadlineFields" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Disponible dès le <span class="text-gray-400 font-normal">(optionnel)</span>
                            </label>
                            <input type="datetime-local" name="available_from"
                                   value="{{ old('available_from') }}"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date limite de rendu</label>
                            <input type="datetime-local" name="deadline_at"
                                   value="{{ old('deadline_at') }}"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                    </div>

                    {{-- Mode supervised --}}
                    <div id="supervisedFields" class="space-y-4 hidden">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Ouverture du créneau</label>
                                <input type="datetime-local" name="starts_at"
                                       value="{{ old('starts_at') }}"
                                       class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Fermeture du créneau</label>
                                <input type="datetime-local" name="ends_at"
                                       value="{{ old('ends_at') }}"
                                       class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Durée de composition (minutes)
                                <span class="text-gray-400 font-normal">— laisser vide pour utiliser la durée de l'examen ({{ $exam->duration }} min)</span>
                            </label>
                            <input type="number" name="duration_override"
                                   value="{{ old('duration_override') }}"
                                   min="1" max="{{ $exam->duration }}"
                                   placeholder="{{ $exam->duration }}"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <button type="submit"
                                class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                            Assigner
                        </button>
                        <a href="{{ route('teacher.exams.show', $exam) }}"
                           class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                            Annuler
                        </a>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const deadlineFields = document.getElementById('deadlineFields');
        const supervisedFields = document.getElementById('supervisedFields');

        function toggleMode() {
            const supervised = document.getElementById('modeSupervised').checked;
            deadlineFields.classList.toggle('hidden', supervised);
            supervisedFields.classList.toggle('hidden', !supervised);
        }

        document.getElementById('modeDeadline').addEventListener('change', toggleMode);
        document.getElementById('modeSupervised').addEventListener('change', toggleMode);
        toggleMode();
    </script>
@endpush
