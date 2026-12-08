@php($compte = auth('client')->user())
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}Queen Park</title>
    <link rel="icon" href="{{ asset('images/q-menu.png') }}">
    @include('layouts.partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-qp-50/50 text-gray-800 antialiased">
    <header class="bg-marque-800 text-white">
        <div class="mx-auto flex max-w-4xl items-center gap-3 px-4 py-4">
            <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-10 w-auto">
            <div class="flex-1">
                <p class="font-bold tracking-wide">Queen Park</p>
                <p class="text-xs text-marque-200">Espace client</p>
            </div>
            @include('layouts.partials.choix-theme', ['classeBouton' => 'inline-flex size-10 items-center justify-center rounded-lg text-lg text-marque-100 transition hover:bg-white/10'])
            @if ($compte)
                @unless ($compte->doit_changer)
                    <a href="{{ route('client.mot-de-passe') }}" wire:navigate class="hidden rounded-lg px-3 py-2 text-sm text-marque-100 hover:bg-white/10 sm:inline-flex">
                        <i class="bi bi-key me-1.5"></i> Mot de passe
                    </a>
                @endunless
                <form method="POST" action="{{ route('client.deconnexion') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm text-marque-100 hover:bg-white/10">
                        <i class="bi bi-box-arrow-right me-1.5"></i> Déconnexion
                    </button>
                </form>
            @endif
        </div>
    </header>
    <main class="mx-auto max-w-4xl px-4 py-8">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
