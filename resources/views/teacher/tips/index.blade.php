@extends('layouts.teacher')

@section('title', 'Conseils d\'apprentissage')

@section('content')
    <div class="flex items-center justify-between mb-6">
        <p class="text-sm text-gray-500">{{ $tips->total() }} conseil(s)</p>
        <a href="{{ route('teacher.tips.create') }}"
           class="bg-gray-900 text-white text-sm px-4 py-2 rounded hover:bg-gray-700">
            + Nouveau conseil
        </a>
    </div>

    {{-- Filtres --}}
    <form method="GET" class="bg-white rounded shadow-sm p-4 mb-5 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Étudiant</label>
            <select name="student_id" class="border rounded px-3 py-1.5 text-sm">
                <option value="">Tous</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" {{ request('student_id') == $student->id ? 'selected' : '' }}>
                        {{ $student->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Matière</label>
            <select name="subject_id" class="border rounded px-3 py-1.5 text-sm">
                <option value="">Toutes</option>
                @foreach($subjects as $subject)
                    <option value="{{ $subject->id }}" {{ request('subject_id') == $subject->id ? 'selected' : '' }}>
                        {{ $subject->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Priorité</label>
            <select name="priority" class="border rounded px-3 py-1.5 text-sm">
                <option value="">Toutes</option>
                <option value="high"   {{ request('priority') === 'high'   ? 'selected' : '' }}>Haute</option>
                <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Moyenne</option>
                <option value="low"    {{ request('priority') === 'low'    ? 'selected' : '' }}>Faible</option>
            </select>
        </div>
        <button type="submit" class="bg-gray-100 border text-gray-700 text-sm px-4 py-1.5 rounded hover:bg-gray-200">
            Filtrer
        </button>
        @if(request()->hasAny(['student_id', 'subject_id', 'priority']))
            <a href="{{ route('teacher.tips.index') }}" class="text-sm text-gray-400 hover:underline">
                Réinitialiser
            </a>
        @endif
    </form>

    @if($tips->isEmpty())
        <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400 text-sm">
            Aucun conseil pour le moment. Créez-en un pour guider vos étudiants.
        </div>
    @else
        <div class="space-y-3">
            @foreach($tips as $tip)
                @php
                    $priorityConfig = [
                        'high'   => ['label' => 'Haute',   'bg' => 'bg-red-100',    'text' => 'text-red-700',    'border' => 'border-l-red-400'],
                        'medium' => ['label' => 'Moyenne', 'bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'border' => 'border-l-yellow-400'],
                        'low'    => ['label' => 'Faible',  'bg' => 'bg-gray-100',   'text' => 'text-gray-600',   'border' => 'border-l-gray-300'],
                    ][$tip->priority] ?? ['label' => '', 'bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'border' => 'border-l-gray-300'];

                    $statusConfig = [
                        'unread'      => ['label' => 'Non lu',    'class' => 'bg-gray-100 text-gray-500'],
                        'read'        => ['label' => 'Lu',        'class' => 'bg-blue-50 text-blue-600'],
                        'in_progress' => ['label' => 'En cours',  'class' => 'bg-orange-50 text-orange-600'],
                        'done'        => ['label' => 'Terminé',   'class' => 'bg-green-50 text-green-700'],
                    ][$tip->student_status] ?? ['label' => '', 'class' => ''];
                @endphp

                <div class="bg-white rounded shadow-sm p-4 flex items-start justify-between gap-4 border-l-4 {{ $priorityConfig['border'] }}">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <span class="font-medium text-gray-800 text-sm">{{ $tip->title }}</span>
                            <span class="text-xs px-1.5 py-0.5 rounded {{ $priorityConfig['bg'] }} {{ $priorityConfig['text'] }}">
                                {{ $priorityConfig['label'] }}
                            </span>
                            <span class="text-xs px-1.5 py-0.5 rounded {{ $statusConfig['class'] }}">
                                {{ $statusConfig['label'] }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-400 flex-wrap">
                            <span class="font-medium text-gray-600">{{ $tip->student->name }}</span>
                            @if($tip->subject)
                                <span>&bull;</span>
                                <span style="color: {{ $tip->subject->color }}">{{ $tip->subject->name }}</span>
                            @endif
                            <span>&bull;</span>
                            <span>{{ $tip->created_at->format('d/m/Y') }}</span>
                        </div>
                        @if($tip->description)
                            <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $tip->description }}</p>
                        @endif
                    </div>
                    <div class="flex gap-3 text-sm flex-shrink-0">
                        <a href="{{ route('teacher.tips.edit', $tip) }}" class="text-gray-500 hover:underline">Modifier</a>
                        <form method="POST" action="{{ route('teacher.tips.destroy', $tip) }}"
                              onsubmit="return confirm('Supprimer ce conseil ?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-400 hover:underline">Supprimer</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-5">{{ $tips->links() }}</div>
    @endif
@endsection
