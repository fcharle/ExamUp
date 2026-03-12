@extends($layout)

@section('title', 'Messages')

@section('content')
@php $currentUser = auth()->user(); @endphp

{{-- Full-bleed: cancel the p-6 padding from main --}}
<div class="-mx-6 -my-6 flex bg-white overflow-hidden rounded-none"
     style="height: calc(100vh - 3.5rem)">

    {{-- ─── LEFT PANEL: conversations list ─────────────────────────────── --}}
    <aside class="w-80 flex-shrink-0 bg-white border-r border-gray-100 flex flex-col">

        {{-- Header --}}
        <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between flex-shrink-0">
            <h2 class="text-sm font-semibold text-gray-800">Messages</h2>
            <a href="{{ route('messages.new') }}"
               class="flex items-center gap-1.5 text-xs font-medium text-brand-700 hover:text-brand-900 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Nouveau
            </a>
        </div>

        {{-- Conversation list (scrollable) --}}
        <div class="flex-1 overflow-y-auto">
            @php
                $privateConvs = $conversations->where('type', 'private');
                $groupConvs   = $conversations->where('type', 'group');
            @endphp

            {{-- Private section --}}
            @if($privateConvs->isNotEmpty())
                <div class="pt-3">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 px-5 mb-1">Privé</p>
                    @foreach($privateConvs as $conv)
                        @include('messaging.partials.conv-item')
                    @endforeach
                </div>
            @endif

            {{-- Groups section --}}
            @if($groupConvs->isNotEmpty())
                <div class="pt-3">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400 px-5 mb-1">Groupes</p>
                    @foreach($groupConvs as $conv)
                        @include('messaging.partials.conv-item')
                    @endforeach
                </div>
            @endif

            @if($conversations->isEmpty())
                <div class="p-6 text-center">
                    <p class="text-sm text-gray-400">Aucune conversation.</p>
                    <a href="{{ route('messages.new') }}"
                       class="mt-2 inline-block text-xs text-brand-700 hover:underline">
                        Démarrer une conversation
                    </a>
                </div>
            @endif
        </div>
    </aside>

    {{-- ─── RIGHT PANEL: active conversation ───────────────────────────── --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        @if(isset($conversation))

            {{-- Conversation header --}}
            @php
                $displayName = $conversation->displayName($currentUser);
                $otherUser   = $conversation->otherUser($currentUser);
                $participantCount = $conversation->participants->count();
            @endphp
            <div class="px-5 py-3 border-b border-gray-100 flex items-center gap-3 flex-shrink-0 bg-white">
                {{-- Avatar --}}
                @if($conversation->type === 'private' && $otherUser)
                    @if($otherUser->avatarUrl())
                        <img src="{{ $otherUser->avatarUrl() }}"
                             alt="{{ $otherUser->name }}"
                             class="w-9 h-9 rounded-full object-cover flex-shrink-0 ring-2 ring-gray-100">
                    @else
                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0 select-none"
                             style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                            {{ $otherUser->initials() }}
                        </div>
                    @endif
                @else
                    {{-- Group icon --}}
                    @php
                        $groupColors = [
                            'class'         => 'bg-blue-100 text-blue-600',
                            'class_subject' => 'bg-purple-100 text-purple-600',
                            'teachers'      => 'bg-amber-100 text-amber-600',
                        ];
                        $gc = $groupColors[$conversation->group_type ?? ''] ?? 'bg-gray-100 text-gray-500';
                    @endphp
                    <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0 {{ $gc }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"
                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                @endif

                <div class="min-w-0">
                    <p class="text-sm font-semibold text-gray-800 truncate">{{ $displayName }}</p>
                    @if($conversation->type === 'group')
                        <p class="text-xs text-gray-400">{{ $participantCount }} participant{{ $participantCount > 1 ? 's' : '' }}</p>
                    @elseif($otherUser)
                        <p class="text-xs text-gray-400">{{ $otherUser->role === 'teacher' ? 'Professeur' : ($otherUser->role === 'admin' ? 'Administrateur' : 'Étudiant') }}</p>
                    @endif
                </div>
            </div>

            {{-- Messages area --}}
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-4" id="messages-container">
                @forelse($messages as $msg)
                    @php $isMine = $msg->user_id === $currentUser->id; @endphp
                    <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }} items-end gap-2">

                        {{-- Other user's avatar --}}
                        @if(! $isMine)
                            @if($msg->sender->avatarUrl())
                                <img src="{{ $msg->sender->avatarUrl() }}"
                                     alt="{{ $msg->sender->name }}"
                                     class="w-6 h-6 rounded-full object-cover flex-shrink-0 mb-5">
                            @else
                                <div class="w-6 h-6 rounded-full flex items-center justify-center text-white text-[9px] font-bold flex-shrink-0 mb-5 select-none"
                                     style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                                    {{ $msg->sender->initials() }}
                                </div>
                            @endif
                        @endif

                        <div class="max-w-xs lg:max-w-md xl:max-w-lg">
                            {{-- Sender name for groups --}}
                            @if(! $isMine && $conversation->type === 'group')
                                <p class="text-[10px] text-gray-400 mb-1 px-1">{{ $msg->sender->name }}</p>
                            @endif

                            {{-- Bubble --}}
                            <div class="px-4 py-2.5 rounded-2xl text-sm leading-relaxed
                                        {{ $isMine
                                            ? 'text-white rounded-br-sm'
                                            : 'bg-gray-100 text-gray-800 rounded-bl-sm' }}"
                                 @if($isMine) style="background: linear-gradient(135deg, #1d4ed8, #0891b2)" @endif>
                                {{ $msg->body }}
                            </div>

                            {{-- Timestamp --}}
                            <p class="text-[10px] text-gray-300 mt-1 px-1 {{ $isMine ? 'text-right' : '' }}">
                                {{ $msg->created_at->format('d/m H:i') }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center justify-center h-full py-16 text-center">
                        <svg class="w-8 h-8 text-gray-200 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                        <p class="text-sm text-gray-400">Aucun message. Soyez le premier à écrire !</p>
                    </div>
                @endforelse
            </div>

            {{-- Input area --}}
            <div class="px-4 py-3 border-t border-gray-100 flex-shrink-0 bg-white">
                @if($errors->has('body'))
                    <p class="text-xs text-red-500 mb-2 px-1">{{ $errors->first('body') }}</p>
                @endif
                <form action="{{ route('messages.send', $conversation) }}" method="POST"
                      id="msg-form"
                      class="flex items-end gap-2">
                    @csrf
                    <textarea name="body"
                              id="msg-body"
                              placeholder="Écrivez un message…"
                              rows="1"
                              class="flex-1 px-4 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-xl resize-none focus:outline-none focus:ring-2 focus:ring-brand-300 focus:border-transparent transition-shadow"
                              style="min-height: 42px; max-height: 120px;"></textarea>
                    <button type="submit"
                            class="flex-shrink-0 w-10 h-10 rounded-xl flex items-center justify-center text-white transition-opacity hover:opacity-90"
                            style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                        </svg>
                    </button>
                </form>
            </div>

        @else

            {{-- Empty state: no conversation selected --}}
            <div class="flex-1 flex flex-col items-center justify-center text-center p-10 bg-slate-50">
                <div class="w-16 h-16 rounded-2xl bg-white border border-gray-100 shadow-sm flex items-center justify-center mb-5">
                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <h3 class="text-sm font-semibold text-gray-700 mb-1">Sélectionnez une conversation</h3>
                <p class="text-xs text-gray-400 mb-4">Choisissez dans la liste à gauche ou démarrez un nouveau message privé.</p>
                <a href="{{ route('messages.new') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-medium text-white transition-opacity hover:opacity-90"
                   style="background: linear-gradient(135deg, #1d4ed8, #0891b2)">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nouveau message
                </a>
            </div>

        @endif
    </div>
</div>

@push('scripts')
<script>
    // Scroll to bottom
    const container = document.getElementById('messages-container');
    if (container) container.scrollTop = container.scrollHeight;

    // Enter = envoyer, Shift+Enter = saut de ligne
    const textarea = document.getElementById('msg-body');
    const form     = document.getElementById('msg-form');
    if (textarea && form) {
        textarea.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                if (this.value.trim() !== '') form.submit();
            }
        });
        // Auto-resize
        textarea.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
        // Focus automatique
        textarea.focus();
    }
</script>
@endpush
@endsection
