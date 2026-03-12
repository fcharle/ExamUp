@extends('layouts.teacher')

@section('title', 'Renommer la classe')

@section('content')
    <div class="max-w-md">
        <div class="bg-white rounded shadow-sm p-6">
            <form method="POST" action="{{ route('teacher.classrooms.update', $classroom) }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nom de la classe</label>
                    <input type="text" name="name" value="{{ old('name', $classroom->name) }}"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                           required autofocus>
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                        Enregistrer
                    </button>
                    <a href="{{ route('teacher.classrooms.show', $classroom) }}"
                       class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
