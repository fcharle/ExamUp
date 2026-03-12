@extends('layouts.teacher')

@section('title', 'Modifier l\'assignation')

@section('content')
    <div class="mb-4">
        <a href="{{ route('teacher.exams.show', $assignment->exam) }}" class="text-sm text-gray-500 hover:underline">
            &larr; Retour à {{ $assignment->exam->title }}
        </a>
    </div>

    <div class="max-w-xl">
        <div class="bg-white rounded shadow-sm p-6">
            <div class="mb-5 text-sm text-gray-500">
                Classe : <span class="font-medium text-gray-800">{{ $assignment->classroom->name }}</span>
            </div>

            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                    @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('teacher.assignments.update', $assignment) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Mode de passage</label>
                    <div class="flex gap-4">
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" name="mode" value="deadline" id="modeDeadline"
                                   {{ old('mode', $assignment->mode) === 'deadline' ? 'checked' : '' }}>
                            Date limite
                        </label>
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input type="radio" name="mode" value="supervised" id="modeSupervised"
                                   {{ old('mode', $assignment->mode) === 'supervised' ? 'checked' : '' }}>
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
                               value="{{ old('available_from', $assignment->available_from?->format('Y-m-d\TH:i')) }}"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date limite de rendu</label>
                        <input type="datetime-local" name="deadline_at"
                               value="{{ old('deadline_at', $assignment->deadline_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                    </div>
                </div>

                {{-- Mode supervised --}}
                <div id="supervisedFields" class="space-y-4 hidden">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ouverture du créneau</label>
                            <input type="datetime-local" name="starts_at"
                                   value="{{ old('starts_at', $assignment->starts_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Fermeture du créneau</label>
                            <input type="datetime-local" name="ends_at"
                                   value="{{ old('ends_at', $assignment->ends_at?->format('Y-m-d\TH:i')) }}"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Durée de composition (minutes)</label>
                        <input type="number" name="duration_override"
                               value="{{ old('duration_override', $assignment->duration_override) }}"
                               min="1"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400">
                    </div>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                        Enregistrer
                    </button>
                    <a href="{{ route('teacher.exams.show', $assignment->exam) }}"
                       class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function toggleMode() {
            const supervised = document.getElementById('modeSupervised').checked;
            document.getElementById('deadlineFields').classList.toggle('hidden', supervised);
            document.getElementById('supervisedFields').classList.toggle('hidden', !supervised);
        }
        document.getElementById('modeDeadline').addEventListener('change', toggleMode);
        document.getElementById('modeSupervised').addEventListener('change', toggleMode);
        toggleMode();
    </script>
@endpush
