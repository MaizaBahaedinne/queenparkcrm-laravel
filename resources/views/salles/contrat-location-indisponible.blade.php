<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Contrat pas encore disponible · Queen Park</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-qp-50/40 p-6">
    <div class="qp-carte mx-auto mt-16 max-w-lg p-8 text-center">
        <i class="bi bi-hourglass-split text-4xl text-amber-500"></i>
        <h1 class="mt-3 text-lg font-bold text-qp-900">Le contrat est disponible à partir de {{ number_format($minimum, 0, ',', ' ') }} TND d'avance.</h1>
        <p class="mt-2 text-sm text-gray-600">Avance actuelle : {{ number_format((float) $contrat->avance, 3, ',', ' ') }} TND.</p>
        <a href="{{ route('contrats.fiche', $contrat) }}" class="qp-bouton mt-5"><i class="bi bi-arrow-left"></i> Retour au contrat</a>
    </div>
</body>
</html>
