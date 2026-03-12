@php
    $assignment = $item['assignment'];
    $attempt    = $item['attempt'];

    $totalPoints = $assignment->exam->questions->sum('points');
    $grade = null;
    if ($attempt && $attempt->finished_at && $attempt->score !== null && $totalPoints > 0) {
        $grade = round(($attempt->score / $totalPoints) * 20, 1);
    }

    $dateLabel = match($assignment->mode) {
        'deadline'   => $assignment->deadline_at
                            ? 'Limite : ' . $assignment->deadline_at->format('d/m/Y à H\hi')
                            : ($assignment->available_from ? 'Dispo le : ' . $assignment->available_from->format('d/m/Y à H\hi') : 'Disponible'),
        'supervised' => $assignment->starts_at
                            ? 'Créneau : ' . $assignment->starts_at->format('d/m à H\hi') . ' → ' . ($assignment->ends_at?->format('H\hi') ?? '—')
                            : '—',
        default => '—',
    };

    $borderColor = match($status) {
        'inProgress' => 'border-l-orange-400',
        'available'  => 'border-l-green-500',
        'upcoming'   => 'border-l-blue-400',
        'done'       => 'border-l-gray-300',
        'expired'    => 'border-l-red-300',
        default      => 'border-l-gray-200',
    };
@endphp

<div class="bg-white rounded shadow-sm p-4 flex items-center justify-between gap-4 border-l-4 {{ $borderColor }}">
    <div class="flex-1 min-w-0">
        <div class="flex items-center gap-2 flex-wrap">
            <span class="font-medium text-gray-800 text-sm">{{ $assignment->exam->title }}</span>
            @if($assignment->exam->subject)
                <span class="text-xs px-1.5 py-0.5 rounded-full"
                      style="background-color: {{ $assignment->exam->subject->color }}22; color: {{ $assignment->exam->subject->color }}">
                    {{ $assignment->exam->subject->name }}
                </span>
            @endif
        </div>
        <div class="text-xs text-gray-400 mt-1">
            {{ $assignment->classroom->name }} &bull;
            {{ $assignment->effectiveDuration() }} min &bull;
            {{ $dateLabel }}
        </div>
    </div>

    <div class="text-sm text-right flex-shrink-0">
        @if($status === 'inProgress')
            <a href="{{ route('student.attempts.take', $attempt) }}"
               class="inline-block bg-orange-500 text-white px-3 py-1.5 rounded text-xs hover:bg-orange-600">
                Reprendre
            </a>
        @elseif($status === 'available')
            <a href="{{ route('student.assignments.show', $assignment) }}"
               class="inline-block bg-gray-900 text-white px-3 py-1.5 rounded text-xs hover:bg-gray-700">
                Commencer
            </a>
        @elseif($status === 'upcoming')
            <span class="text-blue-500 text-xs">{{ $assignment->statusLabel() }}</span>
        @elseif($status === 'done')
            @if($grade !== null)
                <span class="font-semibold text-sm {{ $grade >= 10 ? 'text-green-600' : 'text-red-500' }}">{{ $grade }}/20</span>
                <div class="text-xs text-gray-400 mt-0.5">Corrigé</div>
            @elseif($attempt->score === null)
                <span class="text-gray-400 text-xs">En correction</span>
            @else
                <span class="text-green-600 text-xs font-medium">Soumis</span>
            @endif
            @php
                $reviewAttempt = $attempt;
            @endphp
            <div class="mt-1">
                <a href="{{ route('student.attempts.review', $reviewAttempt) }}"
                   class="text-xs text-gray-400 hover:underline">Voir le détail</a>
            </div>
        @elseif($status === 'expired')
            <span class="text-red-400 text-xs">{{ $assignment->statusLabel() }}</span>
        @endif
    </div>
</div>
