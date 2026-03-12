<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Pour passer en mode <strong>enseignant</strong>, entre le code fourni.
    </div>

    @if ($errors->any())
        <div class="mb-4 text-sm text-red-600">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('become-teacher.update') }}">
        @csrf

        <div>
            <x-input-label for="code" :value="__('Code enseignant')" />
            <x-text-input id="code" class="block mt-1 w-full" type="password" name="code" required autofocus />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Valider
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>