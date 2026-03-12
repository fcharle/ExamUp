<div
    x-data="notificationBell()"
    x-init="init()"
    class="relative"
>
    {{-- Bouton cloche --}}
    <button
        @click="toggle()"
        class="relative p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-full transition"
        aria-label="Notifications"
    >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>

        {{-- Badge rouge --}}
        <span
            x-show="unreadCount > 0"
            x-text="unreadCount > 9 ? '9+' : unreadCount"
            class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center leading-none"
        ></span>
    </button>

    {{-- Panneau déroulant --}}
    <div
        x-show="open"
        @click.outside="close()"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 mt-2 w-96 bg-white border border-gray-200 rounded-lg shadow-lg z-50 overflow-hidden"
        style="display: none;"
    >
        {{-- En-tête --}}
        <div class="flex items-center justify-between px-4 py-3 border-b bg-gray-50">
            <span class="text-sm font-semibold text-gray-800">Notifications</span>
            <button
                x-show="unreadCount > 0"
                @click="markAllRead()"
                class="text-xs text-blue-600 hover:underline"
            >
                Tout marquer comme lu
            </button>
        </div>

        {{-- Liste --}}
        <div class="max-h-96 overflow-y-auto divide-y divide-gray-100">

            <template x-if="loading">
                <div class="px-4 py-8 text-center text-gray-400 text-sm">Chargement…</div>
            </template>

            <template x-if="!loading && notifications.length === 0">
                <div class="px-4 py-8 text-center text-gray-400 text-sm">Aucune notification</div>
            </template>

            <template x-for="notif in notifications" :key="notif.id">
                <div
                    class="px-4 py-3 hover:bg-gray-50 transition cursor-pointer"
                    :class="{ 'bg-blue-50': !notif.read }"
                    @click="openNotif(notif)"
                >
                    <div class="flex items-start gap-2">
                        {{-- Indicateur niveau --}}
                        <span class="flex-shrink-0 mt-0.5 text-xs"
                              x-text="notif.level === 'urgent' ? '🔴' : (notif.level === 'important' ? '🟠' : '🔵')">
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate" x-text="notif.title"></p>
                            <p class="text-xs text-gray-500 mt-0.5 line-clamp-2" x-text="notif.body"></p>
                            <p class="text-xs text-gray-400 mt-1" x-text="notif.created_at"></p>
                        </div>
                        {{-- Point non-lu --}}
                        <span x-show="!notif.read" class="flex-shrink-0 w-2 h-2 bg-blue-500 rounded-full mt-1.5"></span>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
function notificationBell() {
    return {
        open: false,
        loading: false,
        notifications: [],
        unreadCount: 0,

        init() {
            this.fetchCount();
            // Rafraîchir toutes les 60 secondes
            setInterval(() => this.fetchCount(), 60000);
        },

        fetchCount() {
            fetch('{{ route('notifications.count') }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(d => { this.unreadCount = d.count; });
        },

        toggle() {
            if (this.open) {
                this.close();
            } else {
                this.openPanel();
            }
        },

        openPanel() {
            this.open = true;
            this.loading = true;
            fetch('{{ route('notifications.index') }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(d => {
                this.notifications = d.notifications;
                this.unreadCount   = d.unread_count;
                this.loading = false;
            });
        },

        close() {
            this.open = false;
        },

        markAllRead() {
            fetch('{{ route('notifications.markAllRead') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                }
            })
            .then(() => {
                this.notifications.forEach(n => n.read = true);
                this.unreadCount = 0;
            });
        },

        openNotif(notif) {
            if (!notif.read) {
                fetch(`/notifications/${notif.id}/read`, {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                });
                notif.read = true;
                this.unreadCount = Math.max(0, this.unreadCount - 1);
            }
            if (notif.link) {
                window.location.href = notif.link;
            }
        },
    };
}
</script>
@endpush
@endonce
