@extends('layouts.admin')

@section('title', 'Classes')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-gray-500">{{ $active->count() + $archived->count() }} classe(s)</p>
        <a href="{{ route('admin.classrooms.create') }}"
           class="bg-gray-900 text-white px-4 py-2 rounded text-sm hover:bg-gray-700">
            Créer une classe
        </a>
    </div>

    {{-- Classes actives --}}
    <div class="mb-8">
        <h2 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span>
            Classes actives ({{ $active->count() }})
        </h2>

        @if($active->isEmpty())
            <div class="bg-white rounded shadow-sm p-8 text-center text-gray-500 text-sm">
                Aucune classe active.
            </div>
        @else
            <div class="bg-white rounded shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="text-left px-4 py-3 font-medium text-gray-600">Classe</th>
                            <th class="text-left px-4 py-3 font-medium text-gray-600">Période</th>
                            <th class="text-left px-4 py-3 font-medium text-gray-600">Matières</th>
                            <th class="text-left px-4 py-3 font-medium text-gray-600">Étudiants</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($active as $classroom)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium text-gray-800">
                                    <a href="{{ route('admin.classrooms.show', $classroom) }}"
                                       class="hover:underline text-blue-600">{{ $classroom->name }}</a>
                                    @if($classroom->school_year)
                                        <span class="text-xs text-gray-400 ml-1">{{ $classroom->school_year }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-500 text-xs">
                                    @if($classroom->starts_at || $classroom->ends_at)
                                        {{ $classroom->starts_at?->format('d/m/Y') ?? '—' }} → {{ $classroom->ends_at?->format('d/m/Y') ?? '—' }}
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $classroom->subjects_count }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $classroom->students->count() }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.classrooms.show', $classroom) }}"
                                       class="text-blue-600 hover:underline text-xs mr-3">Gérer</a>
                                    <form method="POST" action="{{ route('admin.classrooms.destroy', $classroom) }}"
                                          class="inline"
                                          onsubmit="return confirm('Supprimer cette classe ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-xs">Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Historique (classes archivées) --}}
    @if($archived->isNotEmpty())
    <div>
        <h2 class="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-gray-400 inline-block"></span>
            Historique — classes terminées ({{ $archived->count() }})
        </h2>

        <div class="bg-white rounded shadow-sm overflow-hidden opacity-80">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium text-gray-600">Classe</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-600">Période</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-600">Matières</th>
                        <th class="text-left px-4 py-3 font-medium text-gray-600">Étudiants</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($archived as $classroom)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-500">
                                <a href="{{ route('admin.classrooms.show', $classroom) }}"
                                   class="hover:underline text-gray-600">{{ $classroom->name }}</a>
                                @if($classroom->school_year)
                                    <span class="text-xs text-gray-400 ml-1">{{ $classroom->school_year }}</span>
                                @endif
                                <span class="ml-2 text-[10px] bg-gray-100 text-gray-500 px-1.5 py-0.5 rounded">Archivée</span>
                            </td>
                            <td class="px-4 py-3 text-gray-400 text-xs">
                                {{ $classroom->starts_at?->format('d/m/Y') ?? '—' }} → {{ $classroom->ends_at?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-gray-400">{{ $classroom->subjects_count }}</td>
                            <td class="px-4 py-3 text-gray-400">{{ $classroom->students->count() }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.classrooms.show', $classroom) }}"
                                   class="text-gray-500 hover:underline text-xs mr-3">Consulter</a>
                                <form method="POST" action="{{ route('admin.classrooms.destroy', $classroom) }}"
                                      class="inline"
                                      onsubmit="return confirm('Supprimer cette classe et tout son historique ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-400 hover:text-red-600 text-xs">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection
