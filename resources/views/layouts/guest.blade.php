<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'ExamUp' }}</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased" style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 50%, #0891b2 100%)">
    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-12">

        {{-- Logo + Brand --}}
        <a href="/" class="block mb-8">
            <img src="{{ asset('images/logo/logo_examUp_trimmed.png') }}"
                 alt="ExamUp"
                 style="height:80px;width:auto;object-fit:contain">
        </a>

        {{-- Card --}}
        <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8">
            {{ $slot }}
        </div>

        <p class="mt-6 text-center text-xs text-blue-200">
            &copy; {{ date('Y') }} ExamUp. Tous droits réservés.
        </p>
    </div>
</body>
</html>
