@extends('layouts.teacher')

@section('title', 'Créer une classe')

@section('content')
    <div class="max-w-md">
        <div class="bg-white rounded shadow-sm p-6">
            @if($errors->any())
                <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-sm text-red-700">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('teacher.classrooms.store') }}" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nom de la classe</label>
                    <input type="text" name="name" value="{{ old('name') }}"
                           placeholder="ex : Terminale B, L3 Info Gr.2…"
                           class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-400"
                           required autofocus>
                </div>

                <div class="flex gap-3">
                    <button type="submit"
                            class="bg-gray-900 text-white px-5 py-2 rounded text-sm hover:bg-gray-700">
                        Créer la classe
                    </button>
                    <a href="{{ route('teacher.classrooms.index') }}"
                       class="px-5 py-2 rounded text-sm border text-gray-600 hover:bg-gray-50">
                        Annuler
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
