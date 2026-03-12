@extends('layouts.admin')

@section('title', 'Créer une classe')

@section('content')
<div class="max-w-3xl" x-data="classroomForm()">

    {{-- Modal création prof --}}
    <div x-show="showModal"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40"
         x-cloak>
        <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6" @click.outside="showModal=false">
            <h3 class="text-base font-semibold text-gray-800 mb-4">Créer un professeur</h3>

            <div id="modal-error" class="hidden mb-3 p-2 bg-red-50 border border-red-200 rounded text-xs text-red-700"></div>

            <div class="space-y-3">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Prénom</label>
                        <input type="text" x-model="newTeacher.first_name" placeholder="Jean"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Nom</label>
                        <input type="text" x-model="newTeacher.last_name" placeholder="Dupont"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Email</label>
                    <input type="email" x-model="newTeacher.email" placeholder="jean.dupont@ecole.fr"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
            </div>

            <div class="flex gap-3 mt-5">
                <button type="button" @click="createTeacher()"
                        :disabled="creating"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700 disabled:opacity-60">
                    <span x-show="!creating">Créer</span>
                    <span x-show="creating">Création…</span>
                </button>
                <button type="button" @click="showModal=false"
                        class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                    Annuler
                </button>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.classrooms.store') }}" class="space-y-6">
        @csrf

        @if($errors->any())
            <div class="p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Infos générales --}}
        <div class="bg-white rounded shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-semibold text-gray-700 border-b pb-2">Informations générales</h2>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nom de la classe</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="ex : BTS SIO – SLAM 1"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Année scolaire</label>
                    <input type="text" name="school_year" value="{{ old('school_year', date('Y') . '-' . (date('Y')+1)) }}"
                           placeholder="2025-2026"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date de début</label>
                    <input type="date" name="starts_at" value="{{ old('starts_at') }}"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    @error('starts_at')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date de fin</label>
                    <input type="date" name="ends_at" value="{{ old('ends_at') }}"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    @error('ends_at')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Professeur responsable</label>
                <div class="flex gap-2">
                    <select name="teacher_id" required
                            class="flex-1 border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                        <option value="">— Choisir —</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" {{ old('teacher_id') == $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                        <template x-for="t in newTeachers" :key="t.id">
                            <option :value="t.id" :selected="true" x-text="t.name"></option>
                        </template>
                    </select>
                    <button type="button" @click="openModal('responsible')"
                            class="px-3 py-2 border rounded text-sm text-gray-600 hover:bg-gray-50 whitespace-nowrap">
                        + Nouveau prof
                    </button>
                </div>
            </div>
        </div>

        {{-- Matières --}}
        <div class="bg-white rounded shadow-sm p-6">
            <h2 class="text-sm font-semibold text-gray-700 border-b pb-2 mb-4">Matières enseignées</h2>

            @if($subjects->isEmpty())
                <p class="text-sm text-yellow-600">
                    Aucune matière disponible.
                    <a href="{{ route('admin.subjects.index') }}" class="underline">Créez des matières d'abord.</a>
                </p>
            @else
                {{-- Recherche --}}
                <div class="mb-3">
                    <input type="text" x-model="search" placeholder="Rechercher une matière…"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-72 overflow-y-auto pr-1">
                    @foreach($subjects as $subject)
                        <div x-show="'{{ strtolower($subject->name) }}'.includes(search.toLowerCase())"
                             class="border rounded p-3"
                             :class="selectedSubjects.includes({{ $subject->id }}) ? 'border-gray-900 bg-gray-50' : 'border-gray-200'">

                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox"
                                       name="subjects[]"
                                       value="{{ $subject->id }}"
                                       @change="toggleSubject({{ $subject->id }})"
                                       {{ in_array($subject->id, old('subjects', [])) ? 'checked' : '' }}
                                       class="rounded text-gray-900">
                                <span class="w-2.5 h-2.5 rounded-full flex-shrink-0"
                                      style="background-color: {{ $subject->color }}"></span>
                                <span class="text-sm font-medium text-gray-700">{{ $subject->name }}</span>
                            </label>

                            {{-- Sélecteur de prof pour cette matière --}}
                            <div x-show="selectedSubjects.includes({{ $subject->id }})" class="mt-2 pl-5" x-cloak>
                                <div class="flex gap-1.5">
                                    <select name="subject_teachers[{{ $subject->id }}]"
                                            class="flex-1 border rounded px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-gray-400">
                                        <option value="">— Professeur —</option>
                                        @foreach($teachers as $teacher)
                                            <option value="{{ $teacher->id }}"
                                                {{ old('subject_teachers.' . $subject->id) == $teacher->id ? 'selected' : '' }}>
                                                {{ $teacher->name }}
                                            </option>
                                        @endforeach
                                        <template x-for="t in newTeachers" :key="t.id">
                                            <option :value="t.id" x-text="t.name"></option>
                                        </template>
                                    </select>
                                    <button type="button"
                                            @click="openModal({{ $subject->id }})"
                                            class="px-2 py-1 border rounded text-xs text-gray-500 hover:bg-gray-50">
                                        +
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-gray-900 text-white px-6 py-2 rounded text-sm hover:bg-gray-700">
                Créer la classe
            </button>
            <a href="{{ route('admin.classrooms.index') }}"
               class="px-6 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                Annuler
            </a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function classroomForm() {
    return {
        search: '',
        showModal: false,
        creating: false,
        modalTarget: null,
        newTeacher: { first_name: '', last_name: '', email: '' },
        newTeachers: [],
        selectedSubjects: @json(old('subjects', [])),

        toggleSubject(id) {
            if (this.selectedSubjects.includes(id)) {
                this.selectedSubjects = this.selectedSubjects.filter(s => s !== id);
            } else {
                this.selectedSubjects.push(id);
            }
        },

        openModal(target) {
            this.modalTarget = target;
            this.newTeacher = { first_name: '', last_name: '', email: '' };
            document.getElementById('modal-error').classList.add('hidden');
            this.showModal = true;
        },

        async createTeacher() {
            this.creating = true;
            document.getElementById('modal-error').classList.add('hidden');

            try {
                const res = await fetch('{{ route('admin.classrooms.teacher.create') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(this.newTeacher),
                });

                const data = await res.json();

                if (!res.ok) {
                    const msgs = Object.values(data.errors || {}).flat().join(' ');
                    document.getElementById('modal-error').textContent = msgs;
                    document.getElementById('modal-error').classList.remove('hidden');
                    this.creating = false;
                    return;
                }

                this.newTeachers.push(data);
                this.showModal = false;

                // Auto-select in the appropriate dropdown on next tick
                this.$nextTick(() => {
                    if (this.modalTarget === 'responsible') {
                        const sel = document.querySelector('select[name="teacher_id"]');
                        if (sel) sel.value = data.id;
                    } else {
                        const sel = document.querySelector(`select[name="subject_teachers[${this.modalTarget}]"]`);
                        if (sel) sel.value = data.id;
                    }
                });
            } catch (e) {
                document.getElementById('modal-error').textContent = 'Erreur réseau.';
                document.getElementById('modal-error').classList.remove('hidden');
            }

            this.creating = false;
        }
    }
}
</script>
@endpush
