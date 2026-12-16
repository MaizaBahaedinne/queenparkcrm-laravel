{{-- 🔒 Page demandée pendant que la session est verrouillée : rien d'autre que l'écran de verrouillage. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Session verrouillée · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @include('layouts.partials.theme')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="qp-ecran min-h-screen bg-marque-900 antialiased">
    @include('layouts.partials.verrou-session', ['verrouilleServeur' => true, 'reste' => $reste])
    @livewireScripts
</body>
</html>
