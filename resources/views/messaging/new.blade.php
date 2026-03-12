@extends($layout)

@section('title', 'Nouveau message')

@section('content')
<div class="max-w-2xl mx-auto">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('messages.index') }}"
           class="w-8 h-8 rounded-lg bg-white border border-gray-200 flex items-center justify-center text-gray-500 hover:bg-gray-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h1 class="text-sm font-semibold text-gray-800">Nouveau message privé</h1>
    </div>

    @if(empty($contacts) || collect($contacts)->every(fn ($g) => $g['users']->isEmpty()))
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-10 text-center">
            <svg class="w-10 h-10 mx-auto text-gray-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <p class="text-sm text-gray-500">Aucun contact disponible pour l'instant.</p>
            <p class="text-xs text-gray-400 mt-1">Les contacts apparaissent en fonction de vos classes et matières.</p>
        </div>
    @else
        <div class="space-y-5">
            @foreach($contacts as $group)
                @if($group['users']->isNotEmpty())
                    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 border-b border-gray-50">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-gray-400">
                                {{ $group['label'] }}
                            </h2>
                        </div>
                        <div class="divide-y divide-gray-50">
                            @foreach($group['users'] as $contact)
                                <form action="{{ route('messages.store') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $contact->id }}">
                                    <button type="submit"
                                            class="w-full flex items-center gap-3 px-5 py-3 hover:bg-gray-50 transition-colors text-left">
                                        {{-- Avatar --}}
                                        @if($contact->avatarUrl())
                                            <img src="{{ $contact->avatarUrl() }}"
                                                 alt="{{ $contact->name }}"
                                                 class="w-9 h-9 rounded-full object-cover flex-shrink-0 ring-2 ring-gray-100">
                                        @else
                                            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                                                 style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                                                {{ $contact->initials() }}
                                            </div>
                                        @endif
                                        {{-- Info --}}
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm font-medium text-gray-800">{{ $contact->name }}</p>
                                            <p class="text-xs text-gray-400">{{ $contact->email }}</p>
                                        </div>
                                        {{-- Arrow --}}
                                        <svg class="w-4 h-4 text-gray-300 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection
