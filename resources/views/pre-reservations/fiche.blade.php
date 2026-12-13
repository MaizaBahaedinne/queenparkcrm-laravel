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
    <link rel="icon" href="{{ asset('images/q-menu.png') }}">
    @vite(['resources/css/app.css'])
    <style>
        body { background: #eef1f4; }
        .fiche { font-family: Arial, Helvetica, sans-serif; color: #111827; background: #fff; width: 148mm; min-height: 200mm; margin: 0 auto 24px;
                 padding: 10mm 11mm; box-shadow: 0 6px 24px rgba(0,0,0,.12); font-size: 13px; line-height: 1.45; }
        .fiche table { width: 100%; border-collapse: collapse; }
        .fiche th { text-align: left; font-weight: 600; color: #4b5563; width: 38%; padding: 4px 6px 4px 0; vertical-align: top; }
        .fiche td { padding: 4px 0; font-weight: 700; vertical-align: top; }
        .fiche tr + tr th, .fiche tr + tr td { border-top: 1px dotted #d1d5db; }
        .fiche .titre { background: #4b1f5c; color: #fff; text-align: center; border-radius: 6px; padding: 6px; font-size: 18px; font-weight: 700; letter-spacing: .5px; }
        .fiche .limite { border: 2px solid #b91c1c; border-radius: 6px; padding: 8px 10px; margin-top: 10px; color: #7f1d1d; }
        .fiche .signature { border: 1px dashed #9ca3af; border-radius: 6px; height: 60px; margin-top: 4px; }
        @media print {
            @page { size: A5 portrait; margin: 0; }
            body { background: #fff; }
            .barre { display: none !important; }
            .fiche { margin: 0; box-shadow: none; width: auto; min-height: auto; }
        }
        @media (max-width: 640px) { .fiche { width: auto; margin: 8px; padding: 14px; } }
    </style>
</head>
<body>

<div class="barre mx-auto flex max-w-[148mm] flex-wrap items-center justify-end gap-2 px-2 py-4">
    <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
</div>

<div class="fiche">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:10px">
        <div style="display:flex; align-items:center; gap:10px">
            <img src="{{ asset('images/logo.png') }}" alt="Queen Park" style="height:46px">
            <div style="font-size:11px; line-height:1.35">
                <b style="font-size:13px">{{ $societe['nom'] }}</b><br>
                Tél : {{ implode(' / ', $societe['telephones']) }}
            </div>
        </div>
        <div style="text-align:right; font-size:11.5px">
            <b style="font-size:14px">N° {{ $r->numero ?? $r->id }}</b><br>
            {{ Format::service($r->type_service) }}
        </div>
    </div>

    <p class="titre">PRÉ-RÉSERVATION</p>
    @if ($expiree)
        <p style="text-align:center; color:#b91c1c; font-weight:700; margin-top:6px">{{ $r->estAnnulee() ? 'ANNULÉE' : 'DATE LIMITE DÉPASSÉE' }}</p>
    @endif

    <table style="margin-top:10px">
        <tr><th>Service</th><td>{{ $r->libelleService() }}</td></tr>
        @if ($salle && $r->typeEvenement())<tr><th>Événement</th><td>{{ $r->typeEvenement() }}</td></tr>@endif
        <tr><th>Date</th><td><span style="text-transform:capitalize">{{ Format::date($r->date_reservation) }}</span></td></tr>
        <tr><th>Horaire</th><td>{{ $heures }}</td></tr>
        @if ($trajet)<tr><th>Trajet</th><td>{{ implode(' → ', $trajet) }}</td></tr>@endif
        @if ($lieu)<tr><th>Lieu</th><td>{{ $lieu }}</td></tr>@endif
        @if ($r->noms_maries)<tr><th>Mariés / célébrants</th><td>{{ $r->noms_maries }}</td></tr>@endif
        <tr><th>Client</th><td>{{ $r->nom_complet ?: '................................' }}</td></tr>
        @foreach (['telephone' => 'Téléphone', 'telephone2' => 'Téléphone 2'] as $champ => $label)
            @php [$num, $aQui] = Telephone::decouper($r->{$champ}); @endphp
            @if ($num !== '')<tr><th>{{ $label }}</th><td>{{ $num }}@if ($aQui !== '') <span style="font-weight:400">({{ $aQui }})</span>@endif</td></tr>@endif
        @endforeach
        @if ($r->whatsapp)<tr><th>WhatsApp</th><td>{{ $r->whatsapp }}</td></tr>@endif
        @if ($salle && $r->optionsSalle())<tr><th>Options</th><td>{{ implode(', ', $r->optionsSalle()) }}</td></tr>@endif
        <tr><th>Prix total convenu</th><td style="font-size:15px">{{ $m($r->prix_total) }} {{ config('queenpark.devise') }}</td></tr>
    </table>

    <div class="limite">
        <b>Date limite de paiement : {{ $r->date_limite?->format('d/m/Y') ?? '-' }}</b><br>
        <small>Sans paiement de l'avance avant cette date, la pré-réservation est annulée automatiquement et la date est libérée.</small>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; text-align:center; margin-top:12px; font-size:12px">
        <div><b>Client</b><div class="signature"></div></div>
        <div><b>Queen Park</b><div class="signature"></div></div>
    </div>

    <p style="text-align:center; color:#6b7280; margin-top:10px; font-size:10.5px">
        Enregistrée {{ $r->ajoute_par ? 'par '.$r->ajoute_par.' ' : '' }}le {{ $r->date_creation?->format('d/m/Y à H:i') ?? '-' }} · imprimée le {{ now()->format('d/m/Y à H:i') }}
    </p>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
