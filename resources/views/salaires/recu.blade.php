@php $m = fn ($v) => number_format((float) $v, 3, ',', ' '); @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Reçu d'avance · {{ $e->nom }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @vite(['resources/css/app.css'])
    <style>
        body { background: #eef1f4; }
        .ticket { font-family: 'Courier New', Courier, monospace; color: #000; background: #fff; max-width: 360px; margin: 0 auto 24px; padding: 20px;
                  border: 2px dashed #000; font-size: 14px; line-height: 1.5; }
        .ticket .entete { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 16px; }
        .ticket .montant { border: 2px solid #000; text-align: center; padding: 14px; margin: 18px 0; font-size: 18px; font-weight: bold; }
        .ticket .note { font-size: 11px; color: #444; text-align: center; border-top: 1px dotted #000; padding-top: 10px; margin-top: 20px; }
        @media print {
            @page { margin: 6mm; }
            body { background: #fff; }
            .barre { display: none !important; }
            .ticket { margin: 0 auto; }
        }
    </style>
</head>
<body>

<div class="barre mx-auto flex max-w-[360px] items-center justify-between gap-2 py-4">
    <a href="{{ route('salaires') }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Salaires</a>
    <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
</div>

<div class="ticket">
    <div class="entete">
        <div style="font-size:22px; font-weight:bold">QUEEN PARK</div>
        <div style="font-size:11px">{{ $societe['adresse'] }}</div>
        <div style="font-weight:bold; margin-top:6px">REÇU D'AVANCE SUR SALAIRE</div>
    </div>

    <p><strong>Employé(e) :</strong> {{ $e->nom }}</p>
    <div class="montant">AVANCE : {{ $m($e->avance) }} TND</div>
    <p><strong>Salaire du mois :</strong> {{ $m($e->salaire) }} TND</p>
    <p><strong>Reste du salaire :</strong> {{ $m($reste) }} TND</p>

    <div style="margin-top:36px; text-align:right">
        <p>Signature de l'employé</p>
        <p>____________________</p>
    </div>

    <div class="note">{{ $e->derniere_avance_note ?: 'Document généré par le système Queen Park.' }}<br>Imprimé le {{ now()->format('d/m/Y à H:i') }}</div>
</div>

<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
