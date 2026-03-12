@props(['endpoint'])

<div
    x-data="searchBar('{{ $endpoint }}')"
    class="relative w-64"
    @keydown.escape="close()"
    @click.away="close()"
>
    {{-- Input --}}
    <div class="relative">
        <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none"
             fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
        </svg>
        <input
            type="text"
            placeholder="Rechercher…"
            x-model="query"
            @input.debounce.300ms="search()"
            @focus="query.length >= 2 && results.length && open()"
            class="w-full pl-8 pr-3 py-1.5 text-sm rounded-lg border border-gray-200 bg-gray-50
                   focus:outline-none focus:border-gray-400 focus:bg-white transition-colors"
        >
        {{-- Spinner --}}
        <svg x-show="loading" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 animate-spin"
             fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
    </div>

    {{-- Dropdown résultats --}}
    <div
        x-show="open && query.length >= 2"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute top-full mt-1 left-0 right-0 bg-white rounded-xl shadow-lg border border-gray-100 z-50 overflow-hidden"
        style="display:none; min-width: 280px"
    >
        {{-- Résultats --}}
        <template x-if="results.length > 0">
            <ul class="py-1 max-h-72 overflow-y-auto">
                <template x-for="(result, i) in results" :key="i">
                    <li>
                        <template x-if="result.url">
                            <a :href="result.url"
                               class="flex items-start gap-3 px-3 py-2.5 hover:bg-gray-50 transition-colors">
                                <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wide flex-shrink-0"
                                      :class="{
                                          'bg-blue-100 text-blue-700': result.type === 'Examen',
                                          'bg-purple-100 text-purple-700': result.type === 'Classe',
                                          'bg-green-100 text-green-700': result.type === 'Matière',
                                          'bg-orange-100 text-orange-700': result.type === 'Étudiant',
                                          'bg-indigo-100 text-indigo-700': result.type === 'Professeur',
                                      }"
                                      x-text="result.type">
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-800 truncate" x-text="result.label"></p>
                                    <p x-show="result.sub" class="text-xs text-gray-400 truncate" x-text="result.sub"></p>
                                </div>
                            </a>
                        </template>
                        <template x-if="!result.url">
                            <div class="flex items-start gap-3 px-3 py-2.5">
                                <span class="mt-0.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wide flex-shrink-0 bg-orange-100 text-orange-700"
                                      x-text="result.type">
                                </span>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-800 truncate" x-text="result.label"></p>
                                    <p x-show="result.sub" class="text-xs text-gray-400 truncate" x-text="result.sub"></p>
                                </div>
                            </div>
                        </template>
                    </li>
                </template>
            </ul>
        </template>

        {{-- Aucun résultat --}}
        <template x-if="!loading && results.length === 0 && searched">
            <div class="px-3 py-4 text-center text-sm text-gray-400">
                Aucun résultat pour « <span x-text="query"></span> »
            </div>
        </template>
    </div>
</div>

@once
@push('scripts')
<script>
function searchBar(endpoint) {
    return {
        query: '',
        results: [],
        loading: false,
        open: false,
        searched: false,

        async search() {
            if (this.query.length < 2) {
                this.results = [];
                this.open = false;
                this.searched = false;
                return;
            }
            this.loading = true;
            this.open = true;
            try {
                const res = await fetch(endpoint + '?q=' + encodeURIComponent(this.query));
                const data = await res.json();
                this.results = data.results;
            } catch (e) {
                this.results = [];
            } finally {
                this.loading = false;
                this.searched = true;
            }
        },

        close() {
            this.open = false;
        },
    };
}
</script>
@endpush
@endonce
