@extends('layouts.student')

@section('title', 'Mes matières')

@section('content')
<div class="space-y-8">

    @if($classrooms->isEmpty())
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-10 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <p class="text-sm text-gray-500">Vous n'êtes inscrit dans aucune classe pour le moment.</p>
        </div>
    @else
        @foreach($classrooms as $classroom)
            @if($classroom->subjects->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h2 class="font-semibold text-gray-800">{{ $classroom->name }}</h2>
                        @if($classroom->school_year)
                            <p class="text-xs text-gray-400 mt-0.5">{{ $classroom->school_year }}</p>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 p-5">
                        @foreach($classroom->subjects as $subject)
                            @php
                                $teacherId = $subject->pivot->teacher_id ?? null;
                                $teacher   = $teacherId ? \App\Models\User::find($teacherId) : null;
                            @endphp
                            <a href="{{ route('student.subjects.show', $subject) }}"
                               class="flex items-center gap-3 p-4 rounded-lg border border-gray-100 hover:border-brand-200 hover:bg-brand-50 transition-colors group">
                                <div class="w-10 h-10 rounded-lg bg-brand-100 text-brand-700 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                              d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-800 group-hover:text-brand-700 truncate">
                                        {{ $subject->name }}
                                    </p>
                                    @if($teacher)
                                        <p class="text-xs text-gray-400 truncate">{{ $teacher->name }}</p>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    @endif

</div>
@endsection
