@php
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $l = $s;
    $numero = $l->numero ?? $l->id;
    $titre = ($document === 'contrat' ? 'Contrat ' : 'Reçu ').mb_strtolower($conf['label']).' n° '.$numero;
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
        <a href="{{ route('services.fiche', $l) }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour à la réservation</a>
    @endif
    <div class="flex gap-2">
        @if ($espaceClient ?? false)
        @elseif ($document === 'contrat')
            <a href="{{ route('services.recu', $l) }}" class="qp-bouton-clair"><i class="bi bi-receipt"></i> Reçu de paiement</a>
        @else
            <a href="{{ route('services.contrat', $l) }}" class="qp-bouton-clair"><i class="bi bi-file-earmark-text"></i> Contrat</a>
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
                {{ $conf['titre'] }} N° {{ $numero }}<br>
                Édité le {{ now()->format('d/m/Y à H:i') }}
            @endif
        </div>
    </div>

    @if ($document === 'contrat')
        @php
            $type = $l->type_service;
            $nomTroupe = config('queenpark.services_lies.troupe.nom_troupe');
            $heure = fn ($h) => $h ? substr((string) $h, 0, 5) : null;
            $date = $l->date_reservation->format('d/m/Y');
            $lieu = $details->lieuAffiche($l->contratSalle);
            [$titreContrat, $prestataire, $leClient] = match ($type) {
                'troupe' => ['Contrat de prestation avec '.$nomTroupe, mb_strtoupper($nomTroupe), ['le bailleur', 'le locataire']],
                'prestation' => ['Contrat de prestation artistique', mb_strtoupper($societe['nom']), ['le prestataire', 'le client']],
                default => ['Contrat de prestation photographique', mb_strtoupper($societe['nom']), ['le prestataire', 'le client']],
            };
        @endphp
        <p style="text-align:center; font-size:21px; font-weight:700; text-transform:uppercase; text-decoration:underline; text-underline-offset:4px; margin:18px 0 16px">{{ $titreContrat }}</p>

        <p style="text-align:justify">
            Entre <b>{{ $prestataire }}</b>@if ($type === 'troupe') de la {{ $societe['nom'] }}@endif, {{ $societe['adresse'] }}, désigné ci-après « {{ $leClient[0] }} »,<br>
            <b>et</b><br>
            <b>{{ $nomClient ?: '................................' }}</b>, titulaire de la carte d'identité nationale N° <b>{{ $client['cin'] ?: '................' }}</b>
            délivrée le <b>{{ $client['date_delivrance'] ? \Illuminate\Support\Carbon::parse($client['date_delivrance'])->format('d/m/Y') : '..../..../......' }}</b>
            et demeurant à <b>{{ $client['adresse'] ?: '..................................' }}</b>, désigné(e) ci-après « {{ $leClient[1] }} ».
        </p>

        <h3>ARTICLE 1 – OBJET</h3>
        @if ($type === 'troupe')
            <p>Animation de la cérémonie : <b>{{ $typeEvenement }}</b>@if ($client['noms_maries']) de <b>{{ $client['noms_maries'] }}</b>@endif, qui se déroulera le
                <b>{{ $date }}</b>, de <b>{{ $heure($l->heure_debut) }}</b> à <b>{{ $heure($l->heure_fin) }}</b>,
                lieu : <b>{{ $lieu }}</b>.<br>
                <small><i>N.B. : tout dépassement de l'horaire mentionné entraînera des frais supplémentaires pour le client.</i></small></p>
        @elseif ($type === 'prestation')
            <p>Prestation artistique lors de la cérémonie : <b>{{ $typeEvenement }}</b>@if ($client['noms_maries']) de <b>{{ $client['noms_maries'] }}</b>@endif, qui se déroulera le
                <b>{{ $date }}</b>@if ($heure($l->heure_debut)), à partir de <b>{{ $heure($l->heure_debut) }}</b>@endif,
                lieu : <b>{{ $lieu }}</b>.<br>
                <small><i>N.B. : tout dépassement de la durée convenue entraînera des frais supplémentaires pour le client.</i></small></p>
        @else
            <p>Couverture photographique de la cérémonie : <b>{{ $typeEvenement }}</b>@if ($client['noms_maries']) de <b>{{ $client['noms_maries'] }}</b>@endif, qui se déroulera le
                <b>{{ $date }}</b>, lieu : <b>{{ $lieu }}</b>.</p>
        @endif

        @if ($type === 'troupe')
            <h3>ARTICLE 2 – PACK</h3>
            <p>La troupe sera composée de <b>{{ $details->musiciens ?? '…' }} musiciens</b>
                @if ($details->chanteurs) avec <b>{{ implode(', ', $details->chanteurs) }}</b>@else (instrumental)@endif.<br>
                <b>{{ mb_strtoupper($nomTroupe) }}</b> s'engage à ce que les musiciens soient sur le lieu cité ci-dessus à l'horaire prévu.</p>
        @elseif ($type === 'prestation')
            <h3>ARTICLE 2 – ARTISTE</h3>
            <p>La prestation sera assurée par <b>{{ $details->artiste ?: '................................' }}</b>.<br>
                <b>{{ $societe['nom'] }}</b> s'engage à ce que l'artiste soit sur le lieu cité ci-dessus à l'horaire prévu.</p>
        @else
            <h3>ARTICLE 2 – PACK</h3>
            <p>Pack choisi : <b>{{ $details->pack ?: '................................' }}</b>.<br>
                <b>{{ $societe['nom'] }}</b> s'engage à ce que le photographe soit présent sur le lieu cité ci-dessus le jour de la cérémonie
                et à remettre au client les photos prévues dans ce pack.</p>
        @endif

        <h3>ARTICLE 3 – PRIX</h3>
        <p>Le client s'engage à payer la somme de <b>{{ $m($l->prix_total) }} DT</b>, payée comme suit :<br>
            – avance : <b>{{ $m($encaisse) }} DT</b><br>
            – reste : <b>{{ $m($reste) }} DT</b><br>
            <small><i>N.B. : le reste est payé au plus tard 72 heures avant la cérémonie.</i></small></p>

        <h3>ARTICLE 4</h3>
        <p>Les deux parties s'engagent à respecter le présent contrat. En cas d'annulation, l'avance versée n'est pas remboursable.</p>

        <p style="text-align:right; margin:18px 0 8px"><b>Fait à {{ $societe['ville_signature'] }}, le {{ now()->format('d/m/Y') }}</b></p>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; text-align:center">
            <div><b>Signature du {{ mb_substr($leClient[0], 3) }}</b><div class="signature"></div></div>
            <div><b>Signature du {{ mb_substr($leClient[1], 3) }}</b><br><small>précédée de la mention « Lu et approuvé »</small><div class="signature"></div></div>
        </div>
    @else
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin:22px 0; padding:14px 0; border-top:2px dashed #e5e7eb; border-bottom:2px dashed #e5e7eb">
            <div>
                <p style="font-size:11px; font-weight:700; letter-spacing:1px; color:#6b7280">DOCUMENT DE RÉFÉRENCE</p>
                <p>Réservation : <b>{{ $conf['titre'] }} n° {{ $numero }}</b> ({{ $details->resume() }})</p>
                <p>Date du service : <b>{{ $l->date_reservation->format('d/m/Y') }}</b></p>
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
