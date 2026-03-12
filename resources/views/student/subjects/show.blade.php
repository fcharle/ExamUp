@extends('layouts.student')

@section('title', $subject->name)

@section('content')
    <div class="mb-4">
        <a href="{{ route('student.subjects.index') }}" class="text-sm text-gray-400 hover:text-gray-600">← Mes matières</a>
    </div>

    {{-- En-tête matière --}}
    <div class="bg-white rounded shadow-sm p-5 mb-6 flex items-center justify-between"
         style="border-left: 4px solid {{ $subject->color }}">
        <div class="flex items-center gap-3">
            <span class="w-3 h-3 rounded-full flex-shrink-0"
                  style="background-color: {{ $subject->color }}"></span>
            <div>
                <h1 class="text-lg font-semibold text-gray-800">{{ $subject->name }}</h1>
                @if($teacher)
                    <div class="flex items-center gap-2 mt-0.5">
                        @if($teacher->avatarUrl())
                            <img src="{{ $teacher->avatarUrl() }}" alt="{{ $teacher->name }}"
                                 class="w-5 h-5 rounded-full object-cover">
                        @else
                            <div class="w-5 h-5 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 text-xs font-bold select-none">
                                {{ $teacher->initials() }}
                            </div>
                        @endif
                        <p class="text-sm text-gray-500">{{ $teacher->name }}</p>
                    </div>
                @endif
            </div>
        </div>

        @if($average !== null)
            <div class="text-right">
                <p class="text-2xl font-bold {{ $average >= 10 ? 'text-green-600' : 'text-red-500' }}">
                    {{ $average }}/20
                </p>
                <p class="text-xs text-gray-400">Moyenne générale</p>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Examens --}}
        <div class="lg:col-span-2">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Mes examens</h2>

            @if($attempts->isEmpty())
                <div class="bg-white rounded shadow-sm p-8 text-center text-gray-500 text-sm">
                    Aucun examen rendu dans cette matière pour le moment.
                </div>
            @else
                <div class="bg-white rounded shadow-sm overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b">
                            <tr>
                                <th class="text-left px-5 py-3 font-medium text-gray-600">Examen</th>
                                <th class="text-left px-5 py-3 font-medium text-gray-600">Classe</th>
                                <th class="text-left px-5 py-3 font-medium text-gray-600">Date</th>
                                <th class="text-left px-5 py-3 font-medium text-gray-600">Note</th>
                                <th class="text-left px-5 py-3 font-medium text-gray-600">Statut</th>
                                <th class="px-5 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($attempts as $attempt)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3 font-medium text-gray-800">
                                        {{ $attempt->assignment->exam->title }}
                                    </td>
                                    <td class="px-5 py-3 text-gray-500">
                                        {{ $attempt->assignment->classroom->name }}
                                    </td>
                                    <td class="px-5 py-3 text-gray-500">
                                        {{ $attempt->finished_at->format('d/m/Y') }}
                                    </td>
                                    <td class="px-5 py-3">
                                        @if($attempt->score !== null)
                                            <span class="font-semibold {{ $attempt->grade >= 10 ? 'text-green-600' : 'text-red-500' }}">
                                                {{ $attempt->grade }}/20
                                            </span>
                                            <span class="text-xs text-gray-400 ml-1">
                                                ({{ $attempt->score }}/{{ $attempt->totalPoints }} pts)
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs italic">—</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        @if($attempt->hasPending)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-yellow-50 text-yellow-700">
                                                En attente de correction
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-green-50 text-green-700">
                                                Corrigé
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('student.attempts.review', $attempt) }}"
                                           class="text-blue-600 hover:underline text-xs">
                                            Voir la correction
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Conseils d'apprentissage --}}
        <div class="lg:col-span-1">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Conseils du professeur</h2>

            @if($tips->isEmpty())
                <div class="bg-white rounded shadow-sm p-5 text-center text-gray-400 text-sm">
                    Aucun conseil pour cette matière.
                </div>
            @else
                <div class="space-y-3">
                    @foreach($tips as $tip)
                        @php
                            $priorityConfig = [
                                'high'   => ['border' => 'border-l-red-400',    'badge' => 'bg-red-50 text-red-600'],
                                'medium' => ['border' => 'border-l-yellow-400', 'badge' => 'bg-yellow-50 text-yellow-700'],
                                'low'    => ['border' => 'border-l-gray-300',   'badge' => 'bg-gray-100 text-gray-500'],
                            ][$tip->priority] ?? ['border' => 'border-l-gray-300', 'badge' => 'bg-gray-100 text-gray-500'];

                            $statusConfig = [
                                'unread'      => ['label' => 'Non lu',   'class' => 'bg-gray-100 text-gray-500'],
                                'read'        => ['label' => 'Lu',       'class' => 'bg-blue-50 text-blue-600'],
                                'in_progress' => ['label' => 'En cours', 'class' => 'bg-orange-50 text-orange-600'],
                                'done'        => ['label' => 'Terminé',  'class' => 'bg-green-50 text-green-700'],
                            ][$tip->student_status];
                        @endphp

                        <div class="bg-white rounded shadow-sm p-4 border-l-4 {{ $priorityConfig['border'] }}">
                            <div class="flex items-start justify-between gap-2 mb-1">
                                <p class="text-sm font-medium text-gray-800 leading-snug">{{ $tip->title }}</p>
                                <span class="text-xs px-1.5 py-0.5 rounded flex-shrink-0 {{ $priorityConfig['badge'] }}">
                                    {{ $tip->priorityLabel() }}
                                </span>
                            </div>
                            @if($tip->description)
                                <p class="text-xs text-gray-500 mt-1 leading-relaxed">{{ $tip->description }}</p>
                            @endif
                            @if($tip->subject && $tip->subject_id !== $subject->id)
                                <p class="text-xs mt-1" style="color: {{ $tip->subject->color }}">
                                    {{ $tip->subject->name }}
                                </p>
                            @endif

                            {{-- Mise à jour du statut --}}
                            <div class="mt-3 flex items-center justify-between">
                                <span class="text-xs px-1.5 py-0.5 rounded {{ $statusConfig['class'] }}">
                                    {{ $statusConfig['label'] }}
                                </span>
                                @if($tip->student_status !== 'done')
                                    <form method="POST"
                                          action="{{ route('student.tips.status', $tip) }}">
                                        @csrf @method('PATCH')
                                        @if($tip->student_status === 'unread')
                                            <input type="hidden" name="student_status" value="in_progress">
                                            <button type="submit"
                                                    class="text-xs text-orange-500 hover:underline">
                                                Commencer
                                            </button>
                                        @elseif($tip->student_status === 'in_progress')
                                            <input type="hidden" name="student_status" value="done">
                                            <button type="submit"
                                                    class="text-xs text-green-600 hover:underline">
                                                Marquer terminé
                                            </button>
                                        @elseif($tip->student_status === 'read')
                                            <input type="hidden" name="student_status" value="in_progress">
                                            <button type="submit"
                                                    class="text-xs text-orange-500 hover:underline">
                                                Commencer
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
@endsection
