@extends('layouts.student')

@section('title', 'Tableau de bord')

@section('content')
    {{-- Alertes dynamiques --}}
    @if(!empty($alerts))
        <div class="mb-6 space-y-2">
            @foreach($alerts as $alert)
                @php
                    $styles = match($alert['level']) {
                        'urgent'    => 'bg-red-50 border-red-400 text-red-800',
                        'important' => 'bg-orange-50 border-orange-400 text-orange-800',
                        default     => 'bg-blue-50 border-blue-400 text-blue-800',
                    };
                    $icon = match($alert['level']) {
                        'urgent'    => '🔴',
                        'important' => '🟠',
                        default     => '🔵',
                    };
                @endphp
                <div x-data="{ visible: true }" x-show="visible" x-transition.opacity
                     class="flex items-start gap-3 px-4 py-3 rounded border-l-4 {{ $styles }}">
                    <span class="flex-shrink-0 mt-0.5">{{ $icon }}</span>
                    <div class="flex-1 min-w-0">
                        <span class="font-semibold text-sm">{{ $alert['title'] }}</span>
                        <span class="text-sm ml-1">— {{ $alert['message'] }}</span>
                    </div>
                    @if(!empty($alert['link']))
                        <a href="{{ $alert['link'] }}"
                           class="flex-shrink-0 text-xs underline hover:no-underline">
                            Voir
                        </a>
                    @endif
                    <button @click="visible = false"
                            class="flex-shrink-0 opacity-50 hover:opacity-100 transition"
                            aria-label="Fermer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Compteurs --}}
    <div class="grid grid-cols-2 gap-4 mb-8">
        <div class="bg-white rounded shadow-sm p-5">
            <div class="text-2xl font-bold text-gray-800">{{ $totalDone }}</div>
            <div class="text-sm text-gray-500 mt-1">Examens passés</div>
        </div>
        <div class="bg-white rounded shadow-sm p-5">
            <div class="text-2xl font-bold text-gray-800">{{ $totalAssigned }}</div>
            <div class="text-sm text-gray-500 mt-1">Examens assignés</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Matières --}}
        <div class="lg:col-span-2">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Mes matières</h2>

            @if(empty($subjectData))
                <div class="bg-white rounded shadow-sm p-8 text-center text-gray-500 text-sm">
                    <p>Aucune matière n'est encore associée à votre classe.</p>
                    <a href="{{ route('student.assignments.index') }}"
                       class="mt-4 inline-block text-gray-700 underline text-sm">Voir mes examens</a>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($subjectData as $data)
                        @php $subject = $data['subject']; @endphp
                        <a href="{{ route('student.subjects.show', $subject) }}"
                           class="block bg-white rounded shadow-sm p-4 hover:shadow-md transition-shadow">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="w-3 h-3 rounded-full flex-shrink-0"
                                          style="background-color: {{ $subject->color }}"></span>
                                    <div>
                                        <p class="font-semibold text-gray-800 text-sm">{{ $subject->name }}</p>
                                        @if($data['teacher'])
                                            <p class="text-xs text-gray-500 mt-0.5">{{ $data['teacher']->name }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if($data['average'] !== null)
                                        <p class="text-lg font-bold {{ $data['average'] >= 10 ? 'text-green-600' : 'text-red-500' }}">
                                            {{ $data['average'] }}/20
                                        </p>
                                        <p class="text-xs text-gray-400">Moyenne</p>
                                    @else
                                        <p class="text-xs text-gray-400 italic">Aucun résultat</p>
                                    @endif
                                </div>
                            </div>

                            @if($data['attempts']->isNotEmpty())
                                <div class="mt-3 pt-3 border-t flex gap-2 flex-wrap">
                                    @foreach($data['attempts']->take(3) as $attempt)
                                        @php
                                            $total = $attempt->assignment->exam->questions->sum('points');
                                            $grade = $total > 0 ? round(($attempt->score / $total) * 20, 1) : 0;
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs
                                            {{ $grade >= 10 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600' }}">
                                            {{ $attempt->assignment->exam->title }}
                                            <span class="font-semibold">{{ $grade }}/20</span>
                                        </span>
                                    @endforeach
                                    @if($data['attempts']->count() > 3)
                                        <span class="text-xs text-gray-400 self-center">+{{ $data['attempts']->count() - 3 }} autres</span>
                                    @endif
                                </div>
                            @endif
                        </a>
                    @endforeach
                </div>

                <div class="mt-4">
                    <a href="{{ route('student.assignments.index') }}"
                       class="text-sm text-gray-600 hover:underline">Tous mes examens →</a>
                </div>
            @endif
        </div>

        {{-- Planning --}}
        <div class="lg:col-span-1">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Prochains examens</h2>

            @if($upcomingAssignments->isEmpty())
                <div class="bg-white rounded shadow-sm p-5 text-center text-gray-400 text-sm">
                    Aucun examen à venir.
                </div>
            @else
                <div class="space-y-2">
                    @foreach($upcomingAssignments as $assignment)
                        @php
                            $dateStr = match($assignment->mode) {
                                'deadline'   => $assignment->available_from
                                                    ? $assignment->available_from->format('d/m/Y')
                                                    : ($assignment->deadline_at ? 'avant le ' . $assignment->deadline_at->format('d/m') : '—'),
                                'supervised' => $assignment->starts_at?->format('d/m/Y à H\hi') ?? '—',
                                default      => '—',
                            };
                            $timeStr = match($assignment->mode) {
                                'supervised' => $assignment->starts_at?->format('H\hi') ?? '',
                                default      => '',
                            };
                        @endphp
                        <div class="bg-white rounded shadow-sm p-3 border-l-4 border-l-blue-400">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-800 truncate">
                                        {{ $assignment->exam->title }}
                                    </p>
                                    @if($assignment->exam->subject)
                                        <p class="text-xs mt-0.5" style="color: {{ $assignment->exam->subject->color }}">
                                            {{ $assignment->exam->subject->name }}
                                        </p>
                                    @endif
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        {{ $assignment->classroom->name }}
                                    </p>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <p class="text-xs font-medium text-blue-600">{{ $dateStr }}</p>
                                    <p class="text-xs text-gray-400">{{ $assignment->effectiveDuration() }} min</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    {{-- Conseils d'apprentissage --}}
    @if($pendingTips->isNotEmpty())
        <div class="mt-8">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
                Conseils de vos professeurs
                <span class="ml-1 font-normal normal-case">({{ $pendingTips->count() }} en attente)</span>
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($pendingTips as $tip)
                    @php
                        $priorityConfig = [
                            'high'   => ['border' => 'border-l-red-400',    'badge' => 'bg-red-50 text-red-600'],
                            'medium' => ['border' => 'border-l-yellow-400', 'badge' => 'bg-yellow-50 text-yellow-700'],
                            'low'    => ['border' => 'border-l-gray-300',   'badge' => 'bg-gray-100 text-gray-500'],
                        ][$tip->priority] ?? ['border' => 'border-l-gray-300', 'badge' => 'bg-gray-100 text-gray-500'];
                    @endphp
                    <div class="bg-white rounded shadow-sm p-4 border-l-4 {{ $priorityConfig['border'] }}">
                        <div class="flex items-start justify-between gap-2 mb-1">
                            <p class="text-sm font-medium text-gray-800 leading-snug">{{ $tip->title }}</p>
                            <span class="text-xs px-1.5 py-0.5 rounded flex-shrink-0 {{ $priorityConfig['badge'] }}">
                                {{ $tip->priorityLabel() }}
                            </span>
                        </div>
                        @if($tip->description)
                            <p class="text-xs text-gray-500 mt-1 line-clamp-2">{{ $tip->description }}</p>
                        @endif
                        @if($tip->subject)
                            <p class="text-xs mt-1.5" style="color: {{ $tip->subject->color }}">
                                {{ $tip->subject->name }}
                            </p>
                        @endif
                        @if($tip->subject)
                            <a href="{{ route('student.subjects.show', $tip->subject) }}"
                               class="text-xs text-gray-400 hover:underline mt-2 inline-block">
                                Voir dans la matière →
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
