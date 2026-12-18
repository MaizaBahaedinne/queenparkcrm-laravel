@php
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $noms = ['recu' => 'Reçu de paiement', 'devis' => 'Devis', 'facture' => 'Facture'];
    $reference = $references[$document];
    $total = round($lignes->sum('montant'), 3);
    $tva = \App\Support\Tva::decomposer($total, $tauxTva ?? null);
    $tauxAffiche = rtrim(rtrim(number_format((float) ($tauxTva ?? \App\Support\Tva::taux()), 2, ',', ''), '0'), ',');
    $resteTotal = $lignes->sum('reste');
    $paye = round($total - $resteTotal, 3);
    $encaisse = (float) $r->avance;
    $resteSalle = (float) $r->reste;
    $petit = 'font-size:11px; font-weight:700; letter-spacing:1px; color:#6b7280';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $noms[$document] }} {{ $reference }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @vite(['resources/css/app.css'])
    <style>
        body { background: #eef1f4; }
        .feuille { font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #111827; background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto 24px;
                   padding: 16mm 16mm; box-shadow: 0 6px 24px rgba(0,0,0,.12); font-size: 13.5px; line-height: 1.55; }
        .feuille table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .feuille th, .feuille td { border-bottom: 1px solid #e5e7eb; padding: 7px 8px; vertical-align: top; }
        .feuille thead th { background: #f5f0f7; color: #4b1f5c; text-align: left; font-size: 11px; letter-spacing: .5px; text-transform: uppercase; border-bottom: 2px solid #4b1f5c; }
        .feuille .droite { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .feuille .signature { border: 1px dashed #9ca3af; border-radius: 6px; height: 90px; margin-top: 4px; }
        .feuille .recap td, .feuille .recap th { border: 0; padding: 4px 8px; }
        @media print {
            @page { size: A4 portrait; margin: 0; }
            body { background: #fff; }
            .barre { display: none !important; }
            .feuille { margin: 0; box-shadow: none; width: auto; min-height: auto; }
        }
        @media (max-width: 900px) { .feuille { width: auto; margin: 10px; padding: 18px; } }
    </style>
</head>
<body>

<div class="barre mx-auto flex max-w-[210mm] flex-wrap items-center justify-between gap-2 py-4">
    @if ($espaceClient ?? false)
        <a href="{{ route('client.documents') }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour à mon espace</a>
    @else
        <a href="{{ route('contrats.fiche', $r) }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour au contrat</a>
    @endif
    <div class="flex flex-wrap gap-2">
        @foreach (($espaceClient ?? false) ? [] : $noms as $doc => $nom)
            @continue($doc === $document || ($doc === 'facture' && ($r->estPreContrat() || ! \App\Services\Factures\FactureService::de($r))))
            <a href="{{ route('contrats.document', [$r, $doc]) }}" class="qp-bouton-clair">{{ $nom }}</a>
        @endforeach
        <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
    </div>
    @if ($r->estAnnulee())
        <p class="w-full rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-800"><i class="bi bi-x-octagon"></i> Ce contrat est annulé.</p>
    @endif
</div>

<div class="feuille">
    <x-filigrane />
    {{-- En-tête société / document --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:20px">
        <div style="display:flex; align-items:center; gap:14px">
            <img src="{{ asset('images/logo.png') }}" alt="Queen Park" style="height:64px">
            <div style="font-size:12px; line-height:1.45">
                <b style="font-size:15px">{{ $societe['nom'] }}</b><br>
                {{ $societe['adresse'] }}<br>
                Tél : {{ implode(' / ', $societe['telephones']) }}<br>
                {{ $societe['email'] }}
                @if (! empty($societe['matricule_fiscal']))<br>MF : {{ $societe['matricule_fiscal'] }}@endif
            </div>
        </div>
        <div style="text-align:right; font-size:12px">
            <b style="font-size:20px; letter-spacing:1.5px; color:#4b1f5c; text-transform:uppercase">{{ $noms[$document] }}</b><br>
            <b style="font-size:13px">{{ $reference }}</b><br>
            @if ($document === 'facture' && ($facture ?? null))
                Émise le {{ $facture->emise_le->format('d/m/Y') }}<br>
            @else
                {{ $document === 'devis' ? 'Établi' : 'Émis' }} le {{ now()->format('d/m/Y') }}<br>
            @endif
            @if ($document === 'recu')
                <span style="font-weight:700; color:{{ $resteSalle <= 0 ? '#15803d' : '#c2410c' }}">{{ $resteSalle <= 0 ? 'Salle soldée' : 'Paiement en cours' }}</span>
            @elseif ($document === 'facture')
                <span style="font-weight:700; color:{{ $resteTotal <= 0 ? '#15803d' : '#c2410c' }}">{{ $resteTotal <= 0 ? 'Acquittée' : 'Reste à payer' }}</span>
            @else
                Valable 15 jours
            @endif
        </div>
    </div>

    {{-- Référence et client --}}
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin:22px 0; padding:14px 0; border-top:2px dashed #e5e7eb; border-bottom:2px dashed #e5e7eb">
        <div>
            <p style="{{ $petit }}">ÉVÉNEMENT</p>
            <p style="font-size:15px; font-weight:700; margin-top:2px">{{ $r->typeEvenement() ?: 'Événement' }} · Salle {{ $r->salle?->nom ?? '—' }}</p>
            <p>Le <b>{{ ucfirst(\App\Support\Format::date($r->date_reservation, 'l j F Y')) }}</b>, de {{ \App\Support\Format::heure($r->heure_debut) }} à {{ \App\Support\Format::heure($r->heure_fin) }}</p>
            @if ($r->noms_maries)<p>Mariés : <b>{{ $r->noms_maries }}</b></p>@endif
            @if (! $r->estPreContrat())<p style="color:#6b7280; font-size:12px">Contrat lié : {{ $references['contrat'] }}</p>@endif
        </div>
        <div>
            <p style="{{ $petit }}">{{ $document === 'recu' ? 'REÇU DE' : 'CLIENT' }}</p>
            <p style="font-size:15px; font-weight:700; margin-top:2px">{{ $r->nom_complet ?: '—' }}</p>
            @if ($r->cin)<p>CIN : {{ $r->cin }}</p>@endif
            @if ($r->telephone)<p>Tél : {{ $r->telephone }}</p>@endif
            @if ($r->adresse || $r->wilaya)<p>{{ collect([$r->adresse, $r->wilaya])->filter()->join(', ') }}</p>@endif
        </div>
    </div>

    @if ($document === 'recu')
        <p style="{{ $petit }}; margin-bottom:6px">HISTORIQUE DES PAIEMENTS DE LA SALLE</p>
        <table>
            <thead><tr><th>#</th><th>Date</th><th>Reçu par</th><th>Nature</th><th class="droite">Montant</th><th class="droite">Total payé</th><th class="droite">Reste dû</th></tr></thead>
            <tbody>
                @forelse ($paiements as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ \App\Support\Format::date($p['date'], 'd/m/Y H:i') }}</td>
                        <td>{{ $p['par_nom'] }}</td>
                        <td>{{ $p['nature'] }}</td>
                        <td class="droite" style="color:#15803d; font-weight:700">+{{ $m($p['montant']) }}</td>
                        <td class="droite">{{ $m($p['cumul']) }}</td>
                        <td class="droite" style="color:#c2410c">{{ $m($p['reste']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center; color:#6b7280">Aucun paiement.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table class="recap" style="width:55%; margin:20px 0 0 auto">
            <tr><th style="text-align:left">Prix de la salle</th><td class="droite"><b>{{ $m($r->prix_total) }} TND</b></td></tr>
            <tr><th style="text-align:left; color:#15803d">Total payé</th><td class="droite" style="color:#15803d"><b>{{ $m($encaisse) }} TND</b></td></tr>
            <tr><th style="text-align:left; color:#c2410c; border-top:1px solid #d1d5db">Reste dû</th><td class="droite" style="color:#c2410c; border-top:1px solid #d1d5db"><b>{{ $m($resteSalle) }} TND</b></td></tr>
        </table>
    @else
        <table>
            <thead><tr><th style="width:5%">#</th><th>Désignation</th><th class="droite" style="width:15%">Montant HT</th><th class="droite" style="width:13%">TVA {{ $tauxAffiche }} %</th><th class="droite" style="width:16%">Montant TTC</th></tr></thead>
            <tbody>
                @foreach ($lignes as $i => $l)
                    @php $d = \App\Support\Tva::decomposer((float) $l['montant'], $tauxTva ?? null); @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><b>{{ $l['libelle'] }}</b>@if ($l['detail'])<br><span style="color:#6b7280; font-size:12px; white-space:pre-line">{{ $l['detail'] }}</span>@endif</td>
                        <td class="droite">{{ $m($d['ht']) }}</td>
                        <td class="droite">{{ $m($d['tva']) }}</td>
                        <td class="droite"><b>{{ $m($d['ttc']) }}</b></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="recap" style="width:55%; margin:20px 0 0 auto">
            <tr><th style="text-align:left">Total HT</th><td class="droite"><b>{{ $m($tva['ht']) }} TND</b></td></tr>
            <tr><th style="text-align:left">TVA {{ $tauxAffiche }} %</th><td class="droite"><b>{{ $m($tva['tva']) }} TND</b></td></tr>
            <tr><th style="text-align:left; font-size:15px; border-top:1px solid #d1d5db">Total TTC</th><td class="droite" style="font-size:15px; border-top:1px solid #d1d5db"><b>{{ $m($total) }} TND</b></td></tr>
            @if ($document === 'facture' || $paye > 0)
                <tr><th style="text-align:left; color:#15803d">Déjà payé</th><td class="droite" style="color:#15803d"><b>{{ $m($paye) }} TND</b></td></tr>
                <tr><th style="text-align:left; color:#c2410c; border-top:1px solid #d1d5db">Reste à payer</th><td class="droite" style="color:#c2410c; border-top:1px solid #d1d5db"><b>{{ $m($resteTotal) }} TND</b></td></tr>
            @endif
        </table>

        @if ($document === 'devis')
            <p style="margin-top:22px; font-size:12px; color:#4b5563">
                Ce devis est valable 15 jours à compter de sa date d'émission. La réservation de la salle est confirmée par la signature du contrat de location
                et le versement d'une avance d'au moins {{ number_format((float) config('queenpark.salles.avance_min_contrat'), 0, ',', ' ') }} TND.
            </p>
        @else
            <p style="margin-top:22px; font-size:12px; color:#4b5563">
                Arrêtée la présente facture à la somme de <b>{{ $m($total) }} TND</b> toutes taxes comprises,
                dont {{ $m($tva['tva']) }} TND de TVA au taux de {{ $tauxAffiche }} % (hors taxe : {{ $m($tva['ht']) }} TND).
            </p>
        @endif
    @endif

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; text-align:center; margin-top:30px">
        <div><b>{{ $document === 'devis' ? 'Bon pour accord du client' : 'Signature du client' }}</b><div class="signature"></div></div>
        <div><b>{{ $societe['nom'] }}</b><br><small>cachet et signature</small><div class="signature"></div></div>
    </div>

    <p style="text-align:center; color:#6b7280; margin-top:14px; font-size:11px">QueenPark System · imprimé le {{ now()->format('d/m/Y à H:i') }}</p>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
