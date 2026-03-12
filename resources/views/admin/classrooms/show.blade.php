@extends('layouts.admin')

@section('title', $classroom->name)

@section('content')
<div x-data="classroomShow()" class="space-y-6">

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
                        <input type="text" x-model="newTeacher.first_name"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-600 mb-1">Nom</label>
                        <input type="text" x-model="newTeacher.last_name"
                               class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-gray-600 mb-1">Email</label>
                    <input type="email" x-model="newTeacher.email"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
            </div>
            <div class="flex gap-3 mt-5">
                <button type="button" @click="createTeacher()" :disabled="creating"
                        class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700 disabled:opacity-60">
                    <span x-show="!creating">Créer</span><span x-show="creating">Création…</span>
                </button>
                <button type="button" @click="showModal=false"
                        class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">Annuler</button>
            </div>
        </div>
    </div>

    @if(session('error'))
        <div class="p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    @if(session('success'))
        <div class="p-3 bg-green-50 border border-green-200 rounded text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Infos générales --}}
    <div class="bg-white rounded shadow-sm p-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <p class="text-lg font-semibold text-gray-800">{{ $classroom->name }}</p>
                    @if($classroom->isArchived())
                        <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded">Archivée</span>
                    @elseif($classroom->starts_at && $classroom->starts_at->gt(now()->startOfDay()))
                        <span class="text-xs bg-yellow-50 text-yellow-600 px-2 py-0.5 rounded">À venir</span>
                    @else
                        <span class="text-xs bg-green-50 text-green-600 px-2 py-0.5 rounded">Active</span>
                    @endif
                </div>
                @if($classroom->school_year)
                    <p class="text-xs text-gray-500 mt-0.5">Année {{ $classroom->school_year }}</p>
                @endif
                @if($classroom->starts_at || $classroom->ends_at)
                    <p class="text-xs text-gray-400 mt-0.5">
                        {{ $classroom->starts_at?->format('d/m/Y') ?? '—' }} → {{ $classroom->ends_at?->format('d/m/Y') ?? '—' }}
                    </p>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.classrooms.update', $classroom) }}"
                  class="flex items-end gap-2 flex-wrap justify-end">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Nom</label>
                    <input type="text" name="name" value="{{ $classroom->name }}" required
                           class="border rounded px-2 py-1.5 text-sm w-44 focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Année</label>
                    <input type="text" name="school_year" value="{{ $classroom->school_year }}"
                           placeholder="2025-2026"
                           class="border rounded px-2 py-1.5 text-sm w-28 focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Début</label>
                    <input type="date" name="starts_at" value="{{ $classroom->starts_at?->format('Y-m-d') }}"
                           class="border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Fin</label>
                    <input type="date" name="ends_at" value="{{ $classroom->ends_at?->format('Y-m-d') }}"
                           class="border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Prof. responsable</label>
                    <select name="teacher_id" required
                            class="border rounded px-2 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" {{ $classroom->teacher_id == $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                        class="bg-gray-900 text-white px-3 py-1.5 rounded text-sm hover:bg-gray-700">
                    Mettre à jour
                </button>
            </form>
        </div>
    </div>

    {{-- Matières --}}
    <div class="bg-white rounded shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b flex items-center justify-between">
            <h2 class="font-medium text-gray-800">Matières ({{ $classroom->subjects->count() }})</h2>
        </div>

        {{-- Ajouter une matière --}}
        <div class="px-5 py-3 border-b bg-gray-50">
            <form method="POST" action="{{ route('admin.classrooms.subjects.attach', $classroom) }}"
                  class="flex items-center gap-2 flex-wrap">
                @csrf
                <select name="subject_id" required
                        class="border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                    <option value="">— Matière à ajouter —</option>
                    @foreach($allSubjects->whereNotIn('id', $classroomSubjectIds) as $subject)
                        <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                    @endforeach
                </select>
                <select name="teacher_id"
                        class="border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400"
                        x-ref="subjectTeacherSelect">
                    <option value="">— Professeur —</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->name }}</option>
                    @endforeach
                    <template x-for="t in newTeachers" :key="t.id">
                        <option :value="t.id" x-text="t.name"></option>
                    </template>
                </select>
                <button type="button" @click="openModal('attach')"
                        class="px-2 py-1.5 border rounded text-sm text-gray-500 hover:bg-gray-50">+ prof</button>
                <button type="submit"
                        class="bg-gray-900 text-white px-4 py-1.5 rounded text-sm hover:bg-gray-700">
                    Ajouter
                </button>
            </form>
        </div>

        @if($classroom->subjects->isEmpty())
            <div class="px-5 py-6 text-center text-sm text-gray-500">
                Aucune matière assignée à cette classe.
            </div>
        @else
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="text-left px-5 py-3 font-medium text-gray-600">Matière</th>
                        <th class="text-left px-5 py-3 font-medium text-gray-600">Professeur assigné</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($classroom->subjects as $subject)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full flex-shrink-0"
                                          style="background-color: {{ $subject->color }}"></span>
                                    <span class="font-medium text-gray-800">{{ $subject->name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <form method="POST"
                                      action="{{ route('admin.classrooms.subjects.teacher', [$classroom, $subject]) }}"
                                      class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="teacher_id"
                                            class="border rounded px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-gray-400">
                                        <option value="">— Aucun —</option>
                                        @foreach($teachers as $teacher)
                                            <option value="{{ $teacher->id }}"
                                                {{ $subject->pivot->teacher_id == $teacher->id ? 'selected' : '' }}>
                                                {{ $teacher->name }}
                                            </option>
                                        @endforeach
                                        <template x-for="t in newTeachers" :key="t.id">
                                            <option :value="t.id" x-text="t.name"></option>
                                        </template>
                                    </select>
                                    <button type="button" @click="openModal('pivot_{{ $subject->id }}')"
                                            class="px-1.5 py-1 border rounded text-xs text-gray-400 hover:bg-gray-50">+</button>
                                    <button type="submit" class="text-xs text-blue-600 hover:underline">Changer</button>
                                </form>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST"
                                      action="{{ route('admin.classrooms.subjects.detach', [$classroom, $subject]) }}"
                                      onsubmit="return confirm('Retirer cette matière ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs">Retirer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Étudiants --}}
    <div class="bg-white rounded shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b">
            <h2 class="font-medium text-gray-800">Étudiants ({{ $classroom->students->count() }})</h2>
        </div>

        @if($students->isNotEmpty())
            <div class="px-5 py-3 border-b bg-gray-50">
                <form method="POST" action="{{ route('admin.classrooms.students.add', $classroom) }}"
                      class="flex items-center gap-2">
                    @csrf
                    <select name="student_id"
                            class="flex-1 border rounded px-3 py-1.5 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                        <option value="">— Ajouter un étudiant —</option>
                        @foreach($students as $student)
                            <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                        @endforeach
                    </select>
                    <button type="submit"
                            class="bg-gray-900 text-white px-4 py-1.5 rounded text-sm hover:bg-gray-700">
                        Ajouter
                    </button>
                </form>
            </div>
        @endif

        @if($classroom->students->isEmpty())
            <div class="px-5 py-6 text-center text-sm text-gray-500">Aucun étudiant.</div>
        @else
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                    @foreach($classroom->students as $student)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-3 font-medium text-gray-800">{{ $student->name }}</td>
                            <td class="px-5 py-3 text-gray-500">{{ $student->email }}</td>
                            <td class="px-5 py-3 text-right">
                                <form method="POST"
                                      action="{{ route('admin.classrooms.students.remove', [$classroom, $student]) }}"
                                      onsubmit="return confirm('Retirer cet étudiant ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs">Retirer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <a href="{{ route('admin.classrooms.index') }}" class="text-sm text-gray-500 hover:underline">← Retour</a>
</div>
@endsection

@push('scripts')
<script>
function classroomShow() {
    return {
        showModal: false,
        creating: false,
        modalTarget: null,
        newTeacher: { first_name: '', last_name: '', email: '' },
        newTeachers: [],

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

                this.$nextTick(() => {
                    if (this.modalTarget === 'attach') {
                        const sel = this.$refs.subjectTeacherSelect;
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
