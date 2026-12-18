{{-- Écran tourné vers le client (deuxième écran) : plein écran, sans menu, aux couleurs Queen Park. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Queen Park' }}</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/qr-document.js'])
    @livewireStyles
</head>
<body class="min-h-screen overflow-hidden bg-[#211527] text-white antialiased">
    {{ $slot }}
    @livewireScripts
</body>
</html>
