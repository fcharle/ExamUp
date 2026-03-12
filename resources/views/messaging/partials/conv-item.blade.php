@php
    $isActive    = isset($conversation) && $conversation->id === $conv->id;
    $unread      = $conv->unreadCountFor($currentUser);
    $last        = $conv->lastMessage;
    $dispName    = $conv->displayName($currentUser);
    $otherU      = $conv->otherUser($currentUser);
    $groupColors = [
        'class'         => 'bg-blue-100 text-blue-600',
        'class_subject' => 'bg-purple-100 text-purple-600',
        'teachers'      => 'bg-amber-100 text-amber-600',
    ];
@endphp

<a href="{{ route('messages.show', $conv) }}"
   class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 transition-colors cursor-pointer
          {{ $isActive ? 'bg-brand-50 border-l-2 border-brand-600' : '' }}">

    {{-- Avatar --}}
    @if($conv->type === 'private' && $otherU)
        @if($otherU->avatarUrl())
            <img src="{{ $otherU->avatarUrl() }}"
                 alt="{{ $otherU->name }}"
                 class="w-9 h-9 rounded-full object-cover flex-shrink-0 ring-2 ring-gray-100">
        @else
            <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                 style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                {{ $otherU->initials() }}
            </div>
        @endif
    @else
        @php $gc = $groupColors[$conv->group_type ?? ''] ?? 'bg-gray-100 text-gray-500'; @endphp
        <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 {{ $gc }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
        </div>
    @endif

    {{-- Info --}}
    <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between gap-1">
            <p class="text-sm font-medium text-gray-800 truncate {{ $unread > 0 ? 'font-semibold' : '' }}">
                {{ $dispName }}
            </p>
            @if($last)
                <span class="text-[10px] text-gray-400 flex-shrink-0">
                    {{ $last->created_at->diffForHumans(null, true, true) }}
                </span>
            @endif
        </div>
        <div class="flex items-center justify-between gap-1 mt-0.5">
            @if($last)
                <p class="text-xs text-gray-400 truncate {{ $unread > 0 ? 'text-gray-600 font-medium' : '' }}">
                    @if($last->user_id === $currentUser->id)
                        <span class="text-gray-300">Vous : </span>
                    @elseif($conv->type === 'group')
                        <span class="text-gray-400">{{ $last->sender->name ?? '' }} : </span>
                    @endif
                    {{ $last->body }}
                </p>
            @else
                <p class="text-xs text-gray-300 italic">Aucun message</p>
            @endif
            @if($unread > 0)
                <span class="flex-shrink-0 w-4.5 h-4.5 min-w-[1.125rem] px-1 rounded-full text-[10px] font-bold text-white flex items-center justify-center"
                      style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                    {{ $unread > 99 ? '99+' : $unread }}
                </span>
            @endif
        </div>
    </div>
</a>
