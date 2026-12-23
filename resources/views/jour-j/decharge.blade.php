<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Décharge · {{ $contrat->noms_maries ?: $contrat->nom_client }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @vite(['resources/css/app.css'])
    <style>
        body { background: #eef1f4; }
        .feuille { background: #fff; max-width: 210mm; margin: 0 auto 24px; padding: 14mm 16mm; box-shadow: 0 6px 24px rgba(0,0,0,.12); }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .feuille { box-shadow: none; padding: 0; margin: 0; max-width: none; }
            .photo-recep { width: 130px !important; height: 130px !important; }
        }
    </style>
</head>
<body class="text-gray-800">
    <div class="mx-auto flex max-w-[210mm] items-center justify-between gap-2 px-2 py-4 print:hidden">
        <a href="{{ $retour }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour</a>
        <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
    </div>
    <main class="feuille">
        <header class="mb-6 flex items-center justify-between border-b-2 border-marque-800 pb-3">
            <div>
                <p class="text-xl font-bold text-qp-900">QUEEN PARK</p>
                <p class="text-xs text-gray-500">Évaluation & Décharge de Responsabilité</p>
            </div>
            <img src="{{ asset('images/q-couronne.png') }}" alt="" class="h-12 w-auto">
        </header>
        @include('partials.decharge')
    </main>
</body>
</html>
