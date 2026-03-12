@extends('layouts.admin')

@section('title', 'Banque de matières')

@section('content')
    <div class="flex gap-6">

        {{-- Liste des matières --}}
        <div class="flex-1">
            @if($subjects->isEmpty())
                <div class="bg-white rounded shadow-sm p-8 text-center text-gray-500 text-sm">
                    Aucune matière créée. Utilisez le formulaire ci-contre pour en ajouter.
                </div>
            @else
                <div class="bg-white rounded shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left px-4 py-3 font-medium text-gray-600">Matière</th>
                                <th class="text-left px-4 py-3 font-medium text-gray-600">Classes</th>
                                <th class="text-left px-4 py-3 font-medium text-gray-600">Examens</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($subjects as $subject)
                                <tr class="hover:bg-gray-50" x-data="{ editing: false }">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <span class="w-3 h-3 rounded-full inline-block flex-shrink-0"
                                                  style="background-color: {{ $subject->color }}"></span>
                                            <span x-show="!editing" class="font-medium text-gray-800">{{ $subject->name }}</span>
                                            {{-- Inline edit form --}}
                                            <form x-show="editing" method="POST"
                                                  action="{{ route('admin.subjects.update', $subject) }}"
                                                  class="flex items-center gap-2" x-cloak>
                                                @csrf
                                                @method('PUT')
                                                <input type="color" name="color" value="{{ $subject->color }}"
                                                       class="w-7 h-7 rounded cursor-pointer border-0">
                                                <input type="text" name="name" value="{{ $subject->name }}" required
                                                       class="border rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400 w-40">
                                                <button type="submit" class="text-green-600 text-xs hover:underline">Sauvegarder</button>
                                                <button type="button" @click="editing=false" class="text-gray-400 text-xs hover:underline">Annuler</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">{{ $subject->classrooms_count }}</td>
                                    <td class="px-4 py-3 text-gray-500">{{ $subject->exams_count }}</td>
                                    <td class="px-4 py-3 text-right space-x-3">
                                        <button type="button" @click="editing=!editing"
                                                x-show="!editing"
                                                class="text-blue-600 hover:underline text-xs">
                                            Modifier
                                        </button>
                                        <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}"
                                              class="inline"
                                              onsubmit="return confirm('Supprimer {{ $subject->name }} ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs">
                                                Supprimer
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Formulaire ajout --}}
        <div class="w-72 flex-shrink-0">
            <div class="bg-white rounded shadow-sm p-5">
                <h2 class="text-sm font-semibold text-gray-700 mb-4">Ajouter une matière</h2>

                @if($errors->any())
                    <div class="mb-3 p-2 bg-red-50 border border-red-200 rounded text-xs text-red-700">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.subjects.store') }}" class="space-y-3">
                    @csrf
                    <div class="flex gap-2">
                        <div class="flex-1">
                            <label class="block text-xs text-gray-600 mb-1">Nom</label>
                            <input type="text" name="name" value="{{ old('name') }}" required
                                   placeholder="ex : Java"
                                   class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-600 mb-1">Couleur</label>
                            <input type="color" name="color" value="{{ old('color', '#6b7280') }}"
                                   class="w-10 h-9 rounded cursor-pointer border border-gray-300 p-0.5">
                        </div>
                    </div>
                    <button type="submit"
                            class="w-full bg-gray-900 text-white py-2 rounded text-sm hover:bg-gray-700">
                        Ajouter
                    </button>
                </form>

                <div class="mt-5 pt-4 border-t">
                    <p class="text-xs text-gray-400 mb-3">Matières suggérées :</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([
                            ['Java','#f97316'],['SQL','#3b82f6'],['Python','#10b981'],
                            ['JavaScript','#eab308'],['PHP','#8b5cf6'],['Réseaux','#06b6d4'],
                            ['Algorithmique','#ef4444'],['Mathématiques','#ec4899'],['Bases de données','#14b8a6'],
                        ] as [$name, $color])
                            <button type="button"
                                    onclick="document.querySelector('input[name=name]').value='{{ $name }}';document.querySelector('input[name=color]').value='{{ $color }}';"
                                    class="px-2 py-0.5 rounded-full text-white text-xs"
                                    style="background-color: {{ $color }}">
                                {{ $name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection
