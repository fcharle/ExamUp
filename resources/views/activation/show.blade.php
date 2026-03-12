<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Activer votre compte — ExamUp</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

<div class="w-full max-w-md">
    <div class="bg-white rounded shadow-sm p-8">
        <h1 class="text-xl font-bold text-gray-800 mb-1">Bienvenue sur ExamUp</h1>
        <p class="text-sm text-gray-500 mb-6">
            Bonjour <strong>{{ $user->name }}</strong>, définissez votre mot de passe pour activer votre compte.
        </p>

        <form method="POST" action="{{ route('activate.submit', $token) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Mot de passe</label>
                <input type="password" name="password" required autofocus
                       class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
                @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Confirmer le mot de passe</label>
                <input type="password" name="password_confirmation" required
                       class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-gray-400">
            </div>

            <button type="submit"
                    class="w-full bg-gray-900 text-white py-2 rounded text-sm hover:bg-gray-700">
                Activer mon compte
            </button>
        </form>
    </div>
</div>

</body>
</html>
