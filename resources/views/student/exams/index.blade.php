@extends('layouts.student')

@section('title', 'Mes examens')

@section('content')

@php
    $totalAll = $inProgress->count() + $available->count() + $upcoming->count() + $done->count() + $expired->count();
@endphp

@if($totalAll === 0)
    <div class="bg-white rounded shadow-sm p-10 text-center text-gray-400">
        Aucun examen disponible. Demandez à votre professeur de vous ajouter à une classe.
    </div>
@else

    {{-- En cours --}}
    @if($inProgress->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xs font-semibold text-orange-600 uppercase tracking-wide mb-3">En cours ({{ $inProgress->count() }})</h2>
            <div class="space-y-2">
                @foreach($inProgress as $item)
                    @include('student.exams._row', ['item' => $item, 'status' => 'inProgress'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Disponibles --}}
    @if($available->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xs font-semibold text-green-700 uppercase tracking-wide mb-3">Disponibles ({{ $available->count() }})</h2>
            <div class="space-y-2">
                @foreach($available as $item)
                    @include('student.exams._row', ['item' => $item, 'status' => 'available'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- À venir --}}
    @if($upcoming->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xs font-semibold text-blue-600 uppercase tracking-wide mb-3">À venir ({{ $upcoming->count() }})</h2>
            <div class="space-y-2">
                @foreach($upcoming as $item)
                    @include('student.exams._row', ['item' => $item, 'status' => 'upcoming'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Terminés --}}
    @if($done->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Terminés ({{ $done->count() }})</h2>
            <div class="space-y-2">
                @foreach($done as $item)
                    @include('student.exams._row', ['item' => $item, 'status' => 'done'])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Expirés --}}
    @if($expired->isNotEmpty())
        <div class="mb-8">
            <h2 class="text-xs font-semibold text-red-400 uppercase tracking-wide mb-3">Expirés ({{ $expired->count() }})</h2>
            <div class="space-y-2">
                @foreach($expired as $item)
                    @include('student.exams._row', ['item' => $item, 'status' => 'expired'])
                @endforeach
            </div>
        </div>
    @endif

@endif
@endsection
