@php($utilisateur = auth()->user())
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @include('layouts.partials.pwa')
    @include('layouts.partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="qp-ecran min-h-screen bg-qp-50/40 text-gray-800 antialiased">
    {{-- Espace des partenaires (troupe, limousine, photographe, artiste) : pas de menu, seulement leur planning --}}
    <div class="mx-auto w-full max-w-5xl px-4 pt-5 pb-10 sm:px-6">
        <nav class="mb-5 flex items-center justify-between gap-3 border-b border-qp-100 pb-4">
            <div class="flex items-center gap-2.5 text-lg font-bold text-marque-800">
                <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-9 w-auto rounded-md bg-marque-800 p-1">
                <span>{{ $title ?? 'Espace partenaire' }}</span>
            </div>
            <div class="flex items-center gap-2 sm:gap-3">
                <span class="hidden items-center gap-2 text-sm font-semibold text-gray-500 md:flex">
                    <i class="bi bi-person-circle text-xl text-marque-700"></i> {{ $utilisateur->email ?: $utilisateur->nom }}
                </span>
                @include('layouts.partials.changer-interface', ['style' => 'barre', 'classeBouton' => 'inline-flex size-9 items-center justify-center rounded-lg text-lg text-marque-700 transition hover:bg-marque-50'])
                @include('layouts.partials.installer-app', ['classeBouton' => 'inline-flex size-9 items-center justify-center rounded-lg text-lg text-marque-700 transition hover:bg-marque-50'])
                @include('layouts.partials.choix-theme', ['classeBouton' => 'inline-flex size-9 items-center justify-center rounded-lg text-lg text-marque-700 transition hover:bg-marque-50'])
                <form method="POST" action="{{ route('deconnexion') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-700">
                        <i class="bi bi-power"></i> Déconnecter
                    </button>
                </form>
            </div>
        </nav>
        <main>
            {{ $slot }}
        </main>
    </div>
    @include('layouts.partials.verrou-session')
    @livewireScripts
</body>
</html>
