@extends('layouts.teacher')

@section('title', $assignment->exam->title . ' — ' . $assignment->classroom->name)

@section('content')

    <div class="mb-5 flex items-center gap-3">
        <a href="{{ route('teacher.corrections.index') }}" class="text-sm text-gray-500 hover:underline">&larr; Corrections en attente</a>
    </div>

    {{-- Header --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 mb-5">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-gray-800">{{ $assignment->exam->title }}</h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    {{ $assignment->classroom->name }}
                    @if($assignment->exam->subject)
                        &bull; {{ $assignment->exam->subject->name }}
                    @endif
                </p>
            </div>
            <div class="text-right flex-shrink-0">
                <p class="text-xl font-bold text-gray-800">{{ $graded->count() }}/{{ $submitted->count() }}</p>
                <p class="text-xs text-gray-500">copies corrigées</p>
            </div>
        </div>

        {{-- Progress bar --}}
        @php
            $pct = $submitted->count() > 0 ? round($graded->count() / $submitted->count() * 100) : 0;
        @endphp
        <div class="mt-4 h-2 bg-gray-100 rounded-full overflow-hidden">
            <div class="h-full rounded-full transition-all"
                 style="width:{{ $pct }}%; background: linear-gradient(90deg, #1d4ed8, #0891b2)"></div>
        </div>
        <div class="mt-1.5 flex justify-between text-[11px] text-gray-400">
            <span>Progression : {{ $pct }}%</span>
            @if($pending->count() > 0)
                <span class="text-orange-500">{{ $pending->count() }} copie(s) en attente</span>
            @else
                <span class="text-green-600 font-medium">Toutes les copies sont corrigées</span>
            @endif
        </div>

        @if($pending->count() > 0)
            <div class="mt-4">
                <a href="{{ route('teacher.corrections.next', $assignment) }}"
                   class="btn-primary text-sm px-5 py-2 inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                    {{ $graded->count() > 0 ? 'Continuer la correction' : 'Commencer la correction' }}
                </a>
            </div>
        @endif
    </div>

    {{-- Students table --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-50 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-700">Liste des élèves</h3>
            <span class="text-xs text-gray-400">{{ $students->count() }} élève(s) dans la classe</span>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide">Élève</th>
                    <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide">Statut</th>
                    <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide hidden sm:table-cell">Score</th>
                    <th class="px-5 py-3 text-right font-medium text-gray-500 text-xs uppercase tracking-wide">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($students->sortBy('name') as $student)
                    @php
                        $attempt = $submitted->get($student->id);
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                @if($student->avatarUrl())
                                    <img src="{{ $student->avatarUrl() }}" alt="{{ $student->name }}"
                                         class="w-7 h-7 rounded-full object-cover flex-shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-[10px] font-bold flex-shrink-0"
                                         style="background: linear-gradient(135deg, #7c3aed, #a855f7)">
                                        {{ $student->initials() }}
                                    </div>
                                @endif
                                <span class="font-medium text-gray-800">{{ $student->name }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-3">
                            @if(!$attempt)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">
                                    Pas rendu
                                </span>
                            @elseif($attempt->isScoreVisible())
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-green-50 text-green-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>
                                    Corrigé
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-orange-50 text-orange-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-orange-400 inline-block"></span>
                                    À corriger
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3 hidden sm:table-cell text-gray-600">
                            @if($attempt && $attempt->isScoreVisible())
                                <span class="font-medium">{{ $attempt->score }} / {{ $assignment->exam->totalPoints() }}</span>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            @if($attempt)
                                <a href="{{ route('teacher.grading.show', [$assignment->exam, $attempt]) }}?from={{ $assignment->id }}"
                                   class="text-xs {{ $attempt->isScoreVisible() ? 'text-gray-500 hover:text-gray-700' : 'text-brand-700 hover:text-brand-800 font-medium' }} hover:underline">
                                    {{ $attempt->isScoreVisible() ? 'Voir la copie' : 'Corriger' }}
                                </a>
                            @else
                                <span class="text-xs text-gray-300">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

@endsection
