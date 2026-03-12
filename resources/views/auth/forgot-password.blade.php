<x-guest-layout>
    <h1 class="text-xl font-semibold text-gray-900 mb-2">Mot de passe oublié</h1>
    <p class="text-sm text-gray-500 mb-6">Saisissez votre adresse e-mail et nous vous enverrons un lien de réinitialisation.</p>

    @if(session('status'))
        <div class="mb-5 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   required autofocus
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="w-full bg-gray-900 text-white py-2.5 rounded-lg text-sm font-medium hover:bg-gray-700 transition-colors">
            Envoyer le lien
        </button>

        <p class="text-center text-sm text-gray-500">
            <a href="{{ route('login') }}" class="text-gray-900 font-medium hover:underline">Retour à la connexion</a>
        </p>
    </form>
</x-guest-layout>
