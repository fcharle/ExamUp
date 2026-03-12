@extends('layouts.teacher')

@section('title', 'Dashboard')

@section('content')
    {{-- Compteurs --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded shadow-sm p-4">
            <div class="text-xs text-gray-500 mb-1">Total examens</div>
            <div class="text-2xl font-bold text-gray-800">{{ $examsCount }}</div>
        </div>
        <div class="bg-white rounded shadow-sm p-4">
            <div class="text-xs text-gray-500 mb-1">Publiés</div>
            <div class="text-2xl font-bold text-green-600">{{ $publishedCount }}</div>
        </div>
        <div class="bg-white rounded shadow-sm p-4">
            <div class="text-xs text-gray-500 mb-1">Brouillons</div>
            <div class="text-2xl font-bold text-gray-400">{{ $draftsCount }}</div>
        </div>
    </div>

    {{-- Corrections en attente --}}
    @if($pendingItems->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xs font-semibold text-orange-600 uppercase tracking-wide mb-3">
                Copies à corriger ({{ $pendingItems->sum('count') }} réponse(s))
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($pendingItems as $item)
                    <a href="{{ $item['gradingUrl'] }}"
                       class="bg-white rounded shadow-sm p-4 border-l-4 border-l-orange-400 hover:shadow-md transition-shadow flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">{{ $item['exam']->title }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ $item['classroom']->name }}
                                @if($item['exam']->subject)
                                    &bull;
                                    <span style="color: {{ $item['exam']->subject->color }}">
                                        {{ $item['exam']->subject->name }}
                                    </span>
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0 text-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-orange-100 text-orange-700 text-sm font-bold">
                                {{ $item['count'] }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Matières / classes --}}
    @if(empty($subjectMap))
        <div class="bg-white rounded shadow-sm p-8 text-center text-gray-500 text-sm">
            <p class="mb-3">Aucune matière ne vous est encore assignée.</p>
            <p class="text-xs text-gray-400">Contactez l'administrateur pour vous attribuer des matières dans vos classes.</p>
        </div>
    @else
        <div class="space-y-8">
            @foreach($subjectMap as $subject)
                <div class="bg-white rounded shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b flex items-center gap-3"
                         style="border-left: 4px solid {{ $subject['color'] }}">
                        <span class="w-3 h-3 rounded-full flex-shrink-0"
                              style="background-color: {{ $subject['color'] }}"></span>
                        <h2 class="text-base font-semibold text-gray-800">{{ $subject['name'] }}</h2>
                    </div>

                    @foreach($subject['classrooms'] as $classroom)
                        <div class="px-6 py-4 {{ !$loop->last ? 'border-b' : '' }}">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <span class="font-medium text-gray-700">{{ $classroom['name'] }}</span>
                                    @if($classroom['school_year'])
                                        <span class="text-xs text-gray-400 ml-2">{{ $classroom['school_year'] }}</span>
                                    @endif
                                </div>
                                @if($classroom['classAverage'] !== null)
                                    <div class="text-right">
                                        <span class="text-xs text-gray-500">Moyenne classe</span>
                                        <span class="ml-2 text-sm font-semibold
                                            {{ $classroom['classAverage'] >= 10 ? 'text-green-600' : 'text-red-500' }}">
                                            {{ $classroom['classAverage'] }}/20
                                        </span>
                                    </div>
                                @endif
                            </div>

                            @if($classroom['studentRows']->isEmpty())
                                <p class="text-xs text-gray-400 italic">Aucun devoir rendu pour le moment.</p>
                            @else
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="text-left text-xs text-gray-500 border-b">
                                            <th class="pb-1.5 font-medium">Étudiant</th>
                                            <th class="pb-1.5 font-medium text-right">Moyenne</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-50">
                                        @foreach($classroom['studentRows'] as $row)
                                            <tr>
                                                <td class="py-1.5 text-gray-700">{{ $row['student']->name }}</td>
                                                <td class="py-1.5 text-right font-medium
                                                    {{ $row['average'] >= 10 ? 'text-green-600' : 'text-red-500' }}">
                                                    {{ $row['average'] }}/20
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    @endif
@endsection
