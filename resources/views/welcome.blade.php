<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ExamUp — La plateforme d'examens en ligne</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans antialiased text-gray-900">

    {{-- Navigation --}}
    <header class="border-b border-gray-100 sticky top-0 bg-white/95 backdrop-blur z-50">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <a href="/">
                <img src="{{ asset('images/logo/logo_examUp_trimmed.png') }}"
                     alt="ExamUp"
                     style="height:40px;width:auto;object-fit:contain">
            </a>
            <a href="{{ route('login') }}"
               class="btn-primary">
                Se connecter
            </a>
        </div>
    </header>

    {{-- Hero --}}
    <section class="relative overflow-hidden">
        {{-- Gradient background --}}
        <div class="absolute inset-0 -z-10" style="background: linear-gradient(160deg, #eff6ff 0%, #e0f2fe 60%, #f0fdfa 100%)"></div>
        {{-- Decorative shapes --}}
        <div class="absolute top-20 right-10 w-72 h-72 rounded-full opacity-10 -z-10"
             style="background: linear-gradient(135deg, #1d4ed8, #0891b2)"></div>
        <div class="absolute bottom-0 left-20 w-48 h-48 rounded-full opacity-10 -z-10"
             style="background: linear-gradient(135deg, #0891b2, #14b8a6)"></div>

        <div class="max-w-6xl mx-auto px-6 py-28 text-center">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-semibold mb-8 border"
                 style="background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                Plateforme EdTech de nouvelle génération
            </div>

            <h1 class="text-5xl font-extrabold tracking-tight text-gray-900 leading-tight mb-6">
                La plateforme d'examens<br>
                <span style="background: linear-gradient(135deg, #1d4ed8, #0891b2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    pour l'enseignement moderne
                </span>
            </h1>

            <p class="text-lg text-gray-500 max-w-2xl mx-auto mb-10 leading-relaxed">
                Créez, distribuez et corrigez vos examens en ligne — QCM, questions rédigées, exercices de code — dans un environnement sécurisé et surveillé.
            </p>

            <div class="flex items-center justify-center gap-4">
                <a href="{{ route('login') }}" class="btn-primary px-8 py-3 text-base">
                    Commencer maintenant
                </a>
                <a href="#features"
                   class="inline-flex items-center gap-2 px-6 py-3 rounded-lg text-sm font-medium text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors">
                    Découvrir les fonctionnalités
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </a>
            </div>

            {{-- Stat badges --}}
            <div class="flex items-center justify-center gap-8 mt-16 pt-8 border-t border-gray-200/60">
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">100%</div>
                    <div class="text-xs text-gray-500 mt-0.5">Sécurisé</div>
                </div>
                <div class="w-px h-8 bg-gray-200"></div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">3 rôles</div>
                    <div class="text-xs text-gray-500 mt-0.5">Admin, Enseignant, Étudiant</div>
                </div>
                <div class="w-px h-8 bg-gray-200"></div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">3 types</div>
                    <div class="text-xs text-gray-500 mt-0.5">QCM, Texte, Code</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="py-24 bg-white">
        <div class="max-w-6xl mx-auto px-6">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-bold text-gray-900 mb-3">Tout ce dont vous avez besoin</h2>
                <p class="text-gray-500 max-w-xl mx-auto">Une solution complète pour les enseignants et les étudiants, du brouillon à la correction.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <div class="rounded-2xl border border-gray-100 p-7 hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: linear-gradient(135deg, #dbeafe, #e0f2fe)">
                        <svg class="w-5 h-5" fill="none" stroke="#1d4ed8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">Création d'examens</h3>
                    <p class="text-sm text-gray-500 leading-relaxed">
                        QCM, questions ouvertes, exercices de code. Organisez vos questions avec une banque réutilisable et attribuez des points précis.
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 p-7 hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: linear-gradient(135deg, #dbeafe, #e0f2fe)">
                        <svg class="w-5 h-5" fill="none" stroke="#0891b2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">Surveillance intégrée</h3>
                    <p class="text-sm text-gray-500 leading-relaxed">
                        Détection des changements d'onglet, sorties plein écran et tentatives de copie. Chronomètre ancré côté serveur.
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 p-7 hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: linear-gradient(135deg, #dbeafe, #e0f2fe)">
                        <svg class="w-5 h-5" fill="none" stroke="#1d4ed8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">Correction assistée</h3>
                    <p class="text-sm text-gray-500 leading-relaxed">
                        Les QCM sont corrigés automatiquement. Annotez et notez les réponses libres et les codes directement dans l'interface.
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 p-7 hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: linear-gradient(135deg, #dbeafe, #e0f2fe)">
                        <svg class="w-5 h-5" fill="none" stroke="#0891b2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">Gestion des classes</h3>
                    <p class="text-sm text-gray-500 leading-relaxed">
                        Organisez vos étudiants en classes, assignez des examens avec date limite ou créneau surveillé selon vos besoins.
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 p-7 hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: linear-gradient(135deg, #dbeafe, #e0f2fe)">
                        <svg class="w-5 h-5" fill="none" stroke="#1d4ed8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">Statistiques détaillées</h3>
                    <p class="text-sm text-gray-500 leading-relaxed">
                        Visualisez les moyennes, taux de réussite par question et progression individuelle de chaque étudiant.
                    </p>
                </div>

                <div class="rounded-2xl border border-gray-100 p-7 hover:shadow-md transition-shadow">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center mb-5"
                         style="background: linear-gradient(135deg, #dbeafe, #e0f2fe)">
                        <svg class="w-5 h-5" fill="none" stroke="#0891b2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900 mb-2">Conseils personnalisés</h3>
                    <p class="text-sm text-gray-500 leading-relaxed">
                        Les enseignants partagent des conseils d'apprentissage ciblés. Les étudiants reçoivent des recommandations adaptées à leurs résultats.
                    </p>
                </div>

            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="py-20" style="background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 60%, #0891b2 100%)">
        <div class="max-w-3xl mx-auto px-6 text-center">
            <img src="{{ asset('images/logo/logo_examUp_trimmed.png') }}"
                 alt="ExamUp"
                 class="mx-auto mb-6" style="height:90px;width:auto;object-fit:contain">
            <h2 class="text-3xl font-bold text-white mb-4">Prêt à moderniser vos examens ?</h2>
            <p class="text-blue-200 mb-8">Rejoignez ExamUp et bénéficiez d'une plateforme complète, sécurisée et intuitive.</p>
            <a href="{{ route('login') }}"
               class="inline-flex items-center gap-2 bg-white text-blue-800 font-semibold px-8 py-3 rounded-xl hover:bg-blue-50 transition-colors shadow-lg">
                Accéder à la plateforme
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="bg-white border-t border-gray-100">
        <div class="max-w-6xl mx-auto px-6 py-8 flex items-center justify-between">
            <img src="{{ asset('images/logo/logo_examUp_trimmed.png') }}"
                 alt="ExamUp"
                 style="height:28px;width:auto;object-fit:contain">
            <span class="text-xs text-gray-400">&copy; {{ date('Y') }} ExamUp. Tous droits réservés.</span>
        </div>
    </footer>

</body>
</html>
