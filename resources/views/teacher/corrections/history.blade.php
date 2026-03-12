@extends('layouts.teacher')

@section('title', 'Historique des corrections')

@section('content')

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-base font-semibold text-gray-800">Examens corrigés</h2>
            <p class="text-xs text-gray-500 mt-0.5">Toutes les copies de ces examens ont été corrigées et publiées</p>
        </div>
        <a href="{{ route('teacher.corrections.index') }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-brand-700 hover:underline">
            &larr; Corrections en attente
        </a>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('teacher.corrections.history') }}"
          class="bg-white rounded-xl border border-gray-100 shadow-sm px-5 py-4 mb-5 flex items-center gap-4 flex-wrap">
        <select name="classroom"
                class="text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-gray-400 bg-gray-50">
            <option value="">Toutes les classes</option>
            @foreach($classrooms as $c)
                <option value="{{ $c->id }}" {{ request('classroom') == $c->id ? 'selected' : '' }}>
                    {{ $c->name }}
                </option>
            @endforeach
        </select>

        <select name="subject"
                class="text-sm border border-gray-200 rounded-lg px-3 py-1.5 focus:outline-none focus:border-gray-400 bg-gray-50">
            <option value="">Toutes les matières</option>
            @foreach($subjects as $s)
                <option value="{{ $s->id }}" {{ request('subject') == $s->id ? 'selected' : '' }}>
                    {{ $s->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn-primary text-xs px-4 py-2">Filtrer</button>
        @if(request('classroom') || request('subject'))
            <a href="{{ route('teacher.corrections.history') }}" class="text-xs text-gray-500 hover:text-gray-700">Effacer</a>
        @endif
    </form>

    @if($history->isEmpty())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-10 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm text-gray-500">Aucun examen entièrement corrigé pour l'instant.</p>
        </div>
    @else
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide">Examen</th>
                        <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide hidden sm:table-cell">Classe</th>
                        <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide hidden md:table-cell">Copies</th>
                        <th class="text-left px-5 py-3 font-medium text-gray-500 text-xs uppercase tracking-wide hidden lg:table-cell">Moyenne</th>
                        <th class="px-5 py-3 text-right font-medium text-gray-500 text-xs uppercase tracking-wide">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($history as $assignment)
                        @php
                            $totalAttempts = $assignment->attempts->count();
                            $avgScore = $totalAttempts > 0 ? round($assignment->attempts->avg('score'), 1) : null;
                            $totalPoints = $assignment->exam->totalPoints();
                            $avgGrade = ($totalPoints > 0 && $avgScore !== null) ? round($avgScore / $totalPoints * 20, 1) : null;
                        @endphp
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-5 py-3">
                                <div class="font-medium text-gray-800">{{ $assignment->exam->title }}</div>
                                @if($assignment->exam->subject)
                                    <div class="text-xs text-gray-400 mt-0.5">{{ $assignment->exam->subject->name }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-600 hidden sm:table-cell">{{ $assignment->classroom->name }}</td>
                            <td class="px-5 py-3 text-gray-600 hidden md:table-cell">{{ $totalAttempts }} copie(s)</td>
                            <td class="px-5 py-3 hidden lg:table-cell">
                                @if($avgGrade !== null)
                                    <span class="font-medium {{ $avgGrade >= 10 ? 'text-green-600' : 'text-red-500' }}">
                                        {{ $avgGrade }}/20
                                    </span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('teacher.corrections.batch', $assignment) }}"
                                   class="text-xs text-gray-600 hover:text-gray-800 hover:underline mr-3">
                                    Copies
                                </a>
                                <a href="{{ route('teacher.grading.index', $assignment->exam) }}"
                                   class="text-xs text-brand-700 hover:underline">
                                    Statistiques
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $history->links() }}</div>
    @endif

@endsection
