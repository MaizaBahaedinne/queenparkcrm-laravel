@php
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $numero = $l->numero ?? $l->id;
    $titre = $document === 'contrat' ? 'Contrat limousine n° '.$numero : 'Reçu limousine n° '.$numero;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $titre }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @vite(['resources/css/app.css'])
    <style>
        body { background: #eef1f4; }
        .feuille { font-family: 'Times New Roman', Times, serif; color: #111827; background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto 24px;
                   padding: 16mm 18mm; box-shadow: 0 6px 24px rgba(0,0,0,.12); font-size: 14px; line-height: 1.6; }
        .feuille h3 { font-weight: 700; text-decoration: underline; margin: 16px 0 4px; font-size: 14px; }
        .feuille table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .feuille th, .feuille td { border: 1px solid #d1d5db; padding: 5px 8px; }
        .feuille th { background: #f3f4f6; text-align: left; }
        .feuille .droite { text-align: right; font-variant-numeric: tabular-nums; }
        .feuille .signature { border: 1px dashed #9ca3af; border-radius: 6px; height: 90px; margin-top: 4px; }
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
        <a href="{{ route('limousine.fiche', $l) }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour à la limousine</a>
    @endif
    <div class="flex gap-2">
        @if ($espaceClient ?? false)
        @elseif ($document === 'contrat')
            <a href="{{ route('limousine.recu', $l) }}" class="qp-bouton-clair"><i class="bi bi-receipt"></i> Reçu de paiement</a>
        @else
            <a href="{{ route('limousine.contrat', $l) }}" class="qp-bouton-clair"><i class="bi bi-file-earmark-text"></i> Contrat</a>
        @endif
        <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
    </div>
    @if ($l->estAnnulee())
        <p class="w-full rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-800"><i class="bi bi-x-octagon"></i> Cette réservation est annulée.</p>
    @endif
</div>

<div class="feuille">
    <x-filigrane />
    <div style="display:flex; justify-content:space-between; align-items:flex-start">
        <div style="display:flex; align-items:center; gap:14px">
            <img src="{{ asset('images/logo.png') }}" alt="Queen Park" style="height:64px">
            <div style="font-size:12.5px; line-height:1.4">
                <b style="font-size:15px">{{ $societe['nom'] }}</b><br>
                {{ $societe['adresse'] }}<br>
                Tél : {{ implode(' / ', $societe['telephones']) }}<br>
                {{ $societe['email'] }}
            </div>
        </div>
        <div style="text-align:right; font-size:12.5px">
            @if ($document === 'recu')
                <b style="font-size:18px; letter-spacing:1px">REÇU DE PAIEMENT</b><br>
                <b>RCP-{{ sprintf('%05d', $numero) }}-{{ now()->format('Ymd') }}</b><br>
                Émis le {{ now()->format('d/m/Y à H:i') }}<br>
                {{ $reste <= 0 ? '✔ Payé' : 'Paiement en cours' }}
            @else
                Limousine N° {{ $numero }}<br>
                Édité le {{ now()->format('d/m/Y à H:i') }}
            @endif
        </div>
    </div>

    @if ($document === 'contrat')
        <p style="text-align:center; font-size:22px; font-weight:700; text-decoration:underline; text-underline-offset:4px; margin:18px 0 0">Contrat de location de Limousine</p>
        <p style="text-align:center; font-size:18px; font-weight:700; text-transform:uppercase; color:#4b1f5c; margin-bottom:16px">{{ $trajet->voiture }}</p>

        <p style="text-align:justify">
            Entre <b>{{ $societe['nom'] }}</b>, {{ $societe['adresse'] }}, désignée ci-après « le bailleur »,<br>
            <b>et</b><br>
            <b>{{ $nomClient ?: '................................' }}</b>, titulaire de la carte d'identité nationale N° <b>{{ $client['cin'] ?: '................' }}</b>
            délivrée le <b>{{ $client['date_delivrance'] ? \Illuminate\Support\Carbon::parse($client['date_delivrance'])->format('d/m/Y') : '..../..../......' }}</b>
            et demeurant à <b>{{ $client['adresse'] ?: '..................................' }}</b>, téléphone <b>{{ $client['telephone'] ?: '................' }}</b>,
            désigné(e) ci-après « le locataire »@if ($client['noms_maries']), pour le mariage de <b>{{ $client['noms_maries'] }}</b>@endif.
        </p>

        <h3>ARTICLE 1 – DÉSIGNATION</h3>
        <p>La présente location concerne le véhicule suivant : <b>{{ $trajet->voiture }}</b>, avec chauffeur.</p>

        <h3>ARTICLE 2 – TRAJET ET DESTINATIONS</h3>
        <ul style="list-style:disc; padding-left:22px">
            @foreach ($trajet->etapes as $i => $e)
                <li>Étape {{ $i + 1 }} : {{ $e['nom'] }}</li>
            @endforeach
            <li><b>Arrivée :</b> {{ $trajet->arrivee ?: 'Queen Park' }}</li>
            @if ($trajet->aRetour)<li><b>Retour :</b> oui ({{ $trajet->retour['nom'] ?: 'lieu à préciser' }}){{ $trajet->heureTransfert ? ', départ du transfert à '.$trajet->heureTransfert : '' }}</li>@endif
        </ul>

        <h3>ARTICLE 3 – DATE ET HEURE</h3>
        <p>Le service est prévu le <b>{{ $l->date_reservation->format('d/m/Y') }}</b>, départ à <b>{{ substr((string) $l->heure_debut, 0, 5) }}</b>.</p>

        <h3>ARTICLE 4 – PRIX ET MODALITÉS</h3>
        <p>Le prix total est de <b>{{ $m($l->prix_total) }} DT</b>.<br>
            Une avance de <b>{{ $m($encaisse) }} DT</b> a été versée.<br>
            Le reste de <b>{{ $m($reste) }} DT</b> doit être réglé avant le début du service.</p>

        <h3>ARTICLE 5 – CONDITIONS GÉNÉRALES</h3>
        <p style="text-align:justify">
            – Le locataire est responsable de tout dommage causé à l'intérieur du véhicule par lui-même ou ses invités.<br>
            – Le chauffeur est seul habilité à conduire le véhicule.<br>
            – Il est strictement interdit de fumer, de consommer des boissons alcoolisées ou d'introduire des animaux dans la limousine.<br>
            – En raison des dimensions du véhicule et de l'état des routes, la capacité maximale est fixée à 5 personnes (chauffeur inclus).<br>
            – En cas d'annulation, l'avance versée n'est pas remboursable.
        </p>

        <p style="text-align:right; margin:18px 0 8px"><b>Fait à {{ $societe['ville_signature'] }}, le {{ now()->format('d/m/Y') }}</b></p>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; text-align:center">
            <div><b>Signature du bailleur</b><div class="signature"></div></div>
            <div><b>Signature du locataire</b><br><small>précédée de la mention « Lu et approuvé »</small><div class="signature"></div></div>
        </div>
    @else
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin:22px 0; padding:14px 0; border-top:2px dashed #e5e7eb; border-bottom:2px dashed #e5e7eb">
            <div>
                <p style="font-size:11px; font-weight:700; letter-spacing:1px; color:#6b7280">DOCUMENT DE RÉFÉRENCE</p>
                <p>Réservation : <b>Limousine n° {{ $numero }}</b></p>
                <p>Date du service : <b>{{ $l->date_reservation->format('d/m/Y') }}</b> à {{ substr((string) $l->heure_debut, 0, 5) }}</p>
            </div>
            <div>
                <p style="font-size:11px; font-weight:700; letter-spacing:1px; color:#6b7280">REÇU DE</p>
                <p style="font-size:17px; font-weight:700">{{ $nomClient ?: '—' }}</p>
                <p>Mariés : <b>{{ $client['noms_maries'] ?: 'Non renseigné' }}</b></p>
                @if ($client['telephone'])<p>Tél : {{ $client['telephone'] }}</p>@endif
            </div>
        </div>

        <p style="font-size:11px; font-weight:700; letter-spacing:1px; color:#6b7280; margin-bottom:6px">HISTORIQUE DES PAIEMENTS</p>
        <table>
            <thead><tr><th>#</th><th>Date</th><th>Reçu par</th><th class="droite">Montant</th><th class="droite">Total payé</th><th class="droite">Reste dû</th></tr></thead>
            <tbody>
                @forelse ($lignes as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p['date']?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $p['par'] }}</td>
                        <td class="droite">+{{ $m($p['montant']) }}</td>
                        <td class="droite">{{ $m($p['cumul']) }}</td>
                        <td class="droite">{{ $m($p['reste']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; color:#6b7280">Aucun paiement.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table style="width:60%; margin:22px 0 0 auto">
            <tr><th>Montant total</th><td class="droite"><b>{{ $m($l->prix_total) }} TND</b></td></tr>
            <tr><th>Total payé</th><td class="droite" style="color:#15803d"><b>{{ $m($encaisse) }} TND</b></td></tr>
            <tr><th>Reste dû</th><td class="droite" style="color:#c2410c"><b>{{ $m($reste) }} TND</b></td></tr>
        </table>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; text-align:center; margin-top:30px">
            <div><b>Signature du client</b><div class="signature"></div></div>
            <div><b>Queen Park</b><br><small>cachet et signature</small><div class="signature"></div></div>
        </div>
    @endif

    <p style="text-align:center; color:#6b7280; margin-top:14px; font-size:11px">QueenPark System · imprimé le {{ now()->format('d/m/Y à H:i') }}</p>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
