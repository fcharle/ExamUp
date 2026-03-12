@extends('layouts.teacher')

@section('title', 'Corrections en attente')

@section('content')

    <div class="flex items-center justify-between mb-6">
        <div>
            <h2 class="text-base font-semibold text-gray-800">Copies à corriger</h2>
            <p class="text-xs text-gray-500 mt-0.5">Organisées par classe et par examen</p>
        </div>
        <a href="{{ route('teacher.corrections.history') }}"
           class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700 border border-gray-200 rounded-lg px-3 py-1.5 hover:bg-gray-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Historique
        </a>
    </div>

    @if(session('batch_done'))
        <div class="mb-5 bg-green-50 border border-green-200 rounded-xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-green-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm text-green-800 font-medium">{{ session('batch_done') }}</p>
        </div>
    @endif

    @if($grouped->isEmpty())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-12 text-center">
            <div class="w-14 h-14 mx-auto mb-4 rounded-full bg-green-50 flex items-center justify-center">
                <svg class="w-7 h-7 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <p class="text-base font-semibold text-gray-700 mb-1">Tout est à jour !</p>
            <p class="text-sm text-gray-400">Aucune copie en attente de correction.</p>
            <a href="{{ route('teacher.corrections.history') }}"
               class="mt-4 inline-block text-sm text-brand-700 hover:underline">Voir l'historique des corrections</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach($grouped as $classroomId => $assignments)
                @php $classroom = $assignments->first()->classroom; @endphp

                <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">

                    {{-- Classroom header --}}
                    <div class="px-5 py-4 border-b border-gray-50 flex items-center gap-3"
                         style="background: linear-gradient(135deg, #eff6ff, #e0f2fe)">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                             style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-gray-800">{{ $classroom->name }}</h3>
                            <p class="text-xs text-gray-500">{{ $assignments->sum('total_pending') }} copie(s) en attente</p>
                        </div>
                    </div>

                    {{-- Exams in this classroom --}}
                    <div class="divide-y divide-gray-50">
                        @foreach($assignments as $assignment)
                            @php
                                $pct = $assignment->total_finished > 0
                                    ? round($assignment->total_graded / $assignment->total_finished * 100)
                                    : 0;
                                $statusColor = $assignment->total_graded === 0
                                    ? 'bg-red-50 text-red-700'
                                    : ($assignment->total_graded < $assignment->total_finished ? 'bg-yellow-50 text-yellow-700' : 'bg-green-50 text-green-700');
                                $statusLabel = $assignment->total_graded === 0
                                    ? 'À corriger'
                                    : ($assignment->total_graded < $assignment->total_finished ? 'En cours' : 'Terminé');
                            @endphp

                            <div class="px-5 py-4 flex items-center gap-4">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <p class="text-sm font-medium text-gray-800 truncate">{{ $assignment->exam->title }}</p>
                                        @if($assignment->exam->subject)
                                            <span class="text-[10px] px-2 py-0.5 rounded-full font-medium"
                                                  style="background:{{ $assignment->exam->subject->color }}22; color:{{ $assignment->exam->subject->color }}">
                                                {{ $assignment->exam->subject->name }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-4 text-xs text-gray-500">
                                        <span>{{ $assignment->total_finished }} copie(s) rendue(s)</span>
                                        <span class="text-green-600">{{ $assignment->total_graded }} corrigée(s)</span>
                                        <span class="text-orange-500 font-medium">{{ $assignment->total_pending }} restante(s)</span>
                                    </div>
                                    {{-- Progress bar --}}
                                    <div class="mt-2 h-1.5 bg-gray-100 rounded-full overflow-hidden w-48">
                                        <div class="h-full rounded-full transition-all"
                                             style="width:{{ $pct }}%; background: linear-gradient(90deg, #1d4ed8, #0891b2)">
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 flex-shrink-0">
                                    <span class="text-xs px-2 py-1 rounded-full font-medium {{ $statusColor }}">
                                        {{ $statusLabel }}
                                    </span>
                                    <a href="{{ route('teacher.corrections.batch', $assignment) }}"
                                       class="text-sm font-medium text-brand-700 hover:text-brand-800 hover:underline">
                                        Voir les copies
                                    </a>
                                    <a href="{{ route('teacher.corrections.next', $assignment) }}"
                                       class="btn-primary text-xs px-3 py-1.5">
                                        Corriger →
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
