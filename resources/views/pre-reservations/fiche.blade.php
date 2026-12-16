@php
    use App\Support\{Format, Telephone};
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $salle = $r->type_service === 'salle';
    $heures = match ($r->type_service) {
        'photographe' => 'Journée',
        'limousine' => 'Départ à '.Format::heure($r->heure_debut),
        'prestation' => 'Entrée à '.Format::heure($r->heure_debut),
        default => 'De '.Format::heure($r->heure_debut).' à '.Format::heure($r->heure_fin),
    };
    $lieu = $details['lieu_evenement'] ?? null;
    $trajet = array_filter([$details['depart'] ?? null, $details['arrivee'] ?? null]);
    $expiree = $r->delaiDepasse() || $r->estAnnulee();
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Pré-réservation N° {{ $r->numero ?? $r->id }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @vite(['resources/css/app.css'])
    <style>
        /* Petite fiche A7 (74 × 105 mm) : à garder à l'accueil ou à donner au client. */
        body { background: #eef1f4; }
        .fiche { font-family: Arial, Helvetica, sans-serif; color: #111827; background: #fff; width: 74mm; height: 105mm; margin: 0 auto 24px;
                 padding: 4mm; box-sizing: border-box; overflow: hidden; font-size: 7.6pt; line-height: 1.3; box-shadow: 0 6px 24px rgba(0,0,0,.12); }
        .fiche table { width: 100%; border-collapse: collapse; }
        .fiche th { text-align: left; font-weight: 400; color: #4b5563; width: 30%; padding: .6mm 1.5mm .6mm 0; vertical-align: top; white-space: nowrap; }
        .fiche td { padding: .6mm 0; font-weight: 700; vertical-align: top; overflow-wrap: anywhere; }
        .fiche tr + tr th, .fiche tr + tr td { border-top: .2mm dotted #d1d5db; }
        .fiche .titre { background: #4b1f5c; color: #fff; text-align: center; border-radius: 1.2mm; padding: 1mm; font-size: 10pt; font-weight: 700; letter-spacing: .3px; }
        .fiche .limite { border: .5mm solid #b91c1c; border-radius: 1.2mm; padding: 1.2mm 1.8mm; margin-top: 2mm; color: #7f1d1d; font-size: 7pt; }
        .fiche .limite b { font-size: 8.5pt; }
        @media screen { .fiche { zoom: 2; } }
        @media screen and (max-width: 640px) { .fiche { zoom: 1.4; } }
        @if (($papier ?? 'A7') === 'A4')
            /* Papier A4 (PC d'impression) : la fiche en taille réelle en haut à gauche, contour pointillé pour la découper. */
            @page { size: A4 portrait; margin: 0; }
            html, body { background: #fff; margin: 0; }
            .fiche { zoom: 1 !important; margin: 8mm 0 0 8mm; box-shadow: none; outline: .3mm dashed #9ca3af; outline-offset: 0; }
        @endif
        @media print {
            @page { size: {{ ($papier ?? 'A7') === 'A4' ? 'A4 portrait' : '74mm 105mm' }}; margin: 0; }
            html, body { background: #fff; margin: 0; }
            .barre { display: none !important; }
            .fiche { margin: {{ ($papier ?? 'A7') === 'A4' ? '8mm 0 0 8mm' : '0' }}; box-shadow: none; }
        }
    </style>
</head>
<body>

@unless ($pourPoste ?? false)
<div class="barre mx-auto flex max-w-[148mm] flex-wrap items-center justify-end gap-2 px-2 py-4">
    <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer (A7)</button>
</div>
@endunless

<div class="fiche">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:2mm; margin-bottom:1.5mm">
        <img src="{{ asset('images/logo.png') }}" alt="Queen Park" style="height:9mm">
        <div style="text-align:right; font-size:6.8pt; line-height:1.25">
            <b style="font-size:9pt">N° {{ $r->numero ?? $r->id }}</b><br>
            {{ $societe['telephones'][0] ?? '' }}
        </div>
    </div>

    <p class="titre">PRÉ-RÉSERVATION</p>
    @if ($test ?? false)
        <p style="text-align:center; color:#b91c1c; font-weight:700; margin-top:1mm; font-size:9pt; letter-spacing:.5px">IMPRESSION DE TEST</p>
    @endif
    @if ($expiree)
        <p style="text-align:center; color:#b91c1c; font-weight:700; margin-top:1mm">{{ $r->estAnnulee() ? 'ANNULÉE' : 'DATE LIMITE DÉPASSÉE' }}</p>
    @endif

    <table style="margin-top:1.5mm">
        <tr><th>Service</th><td>{{ $r->libelleService() }}</td></tr>
        @if ($salle && $r->typeEvenement())<tr><th>Événement</th><td>{{ $r->typeEvenement() }}</td></tr>@endif
        <tr><th>Date</th><td><span style="text-transform:capitalize">{{ Format::date($r->date_reservation, 'D j M Y') }}</span></td></tr>
        <tr><th>Horaire</th><td>{{ $heures }}</td></tr>
        @if ($trajet)<tr><th>Trajet</th><td>{{ implode(' → ', $trajet) }}</td></tr>@endif
        @if ($lieu)<tr><th>Lieu</th><td>{{ $lieu }}</td></tr>@endif
        @if ($r->noms_maries)<tr><th>Mariés</th><td>{{ $r->noms_maries }}</td></tr>@endif
        <tr><th>Client</th><td>{{ $r->nom_complet ?: '—' }}</td></tr>
        @foreach (['telephone', 'telephone2'] as $champ)
            @php [$num, $aQui] = Telephone::decouper($r->{$champ}); @endphp
            @if ($num !== '')<tr><th>Tél.</th><td>{{ $num }}@if ($aQui !== '') <span style="font-weight:400">({{ $aQui }})</span>@endif</td></tr>@endif
        @endforeach
        @if ($salle && $r->optionsSalle())<tr><th>Options</th><td>{{ implode(', ', $r->optionsSalle()) }}</td></tr>@endif
        <tr><th>Prix</th><td style="font-size:9pt">{{ $m($r->prix_total) }} {{ config('queenpark.devise') }}</td></tr>
    </table>

    <div class="limite">
        <b>À payer avant le {{ $r->date_limite?->format('d/m/Y') ?? '-' }}</b><br>
        Sinon la pré-réservation est annulée et la date libérée.
    </div>

    <p style="text-align:center; color:#6b7280; margin-top:1.5mm; font-size:6pt">
        {{ $r->ajoute_par ? $r->ajoute_par.' · ' : '' }}{{ $r->date_creation?->format('d/m/Y H:i') ?? '' }}
    </p>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
