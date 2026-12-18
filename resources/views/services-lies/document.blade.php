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
    @vite(['resources/css/app.css', 'resources/js/qr-document.js'])
    @include('documents.style-portrait')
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
    @php
        $delivrance = $client['date_delivrance'] ? \Illuminate\Support\Carbon::parse($client['date_delivrance'])->format('d/m/Y') : '..../..../......';
        $ref = $document === 'recu' ? 'RCP-'.sprintf('%05d', $numero).'-'.now()->format('Ymd') : $conf['titre'].' N° '.$numero;
    @endphp
    <div class="doc-entete">
        <img src="{{ asset('images/logo.png') }}" alt="Queen Park">
        <div class="societe">
            <b>{{ $societe['nom'] }}</b>
            {{ $societe['adresse'] }}<br>
            Tél. {{ implode(' / ', $societe['telephones']) }} · {{ $societe['email'] }}
        </div>
        <div class="ref">
            <span class="type">{{ $document === 'recu' ? 'Reçu de paiement' : 'Contrat' }}</span>
            <b>{{ $ref }}</b><br>
            Édité le {{ now()->format('d/m/Y à H:i') }}
            @if ($document === 'recu')<br><span class="statut {{ $reste <= 0 ? 'ok' : 'du' }}">{{ $reste <= 0 ? 'Payé' : 'Paiement en cours' }}</span>@endif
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
        <div class="doc-titre">
            <h1>{{ $titreContrat }}</h1>
            @if ($client['noms_maries'])<span class="sous">{{ $client['noms_maries'] }}</span>@endif
        </div>

        <div class="cartes">
            <div class="carte">
                <div class="role">{{ ucfirst(mb_substr($leClient[0], 3)) }}</div>
                <div class="nom">{{ $prestataire }}</div>
                @if ($type === 'troupe')de la {{ $societe['nom'] }}<br>@endif
                {{ $societe['adresse'] }}<br>
                <span class="discret">désigné ci-après « {{ $leClient[0] }} »</span>
            </div>
            <div class="carte">
                <div class="role">{{ ucfirst(mb_substr($leClient[1], 3)) }}</div>
                <div class="nom">{{ $nomClient ?: '................................' }}</div>
                Titulaire de la carte d'identité nationale N° <b>{{ $client['cin'] ?: '................' }}</b> délivrée le <b>{{ $delivrance }}</b>,
                demeurant à <b>{{ $client['adresse'] ?: '..................................' }}</b><br>
                <span class="discret">désigné(e) ci-après « {{ $leClient[1] }} »</span>
            </div>
        </div>

        <h3><span class="num">1</span> Article 1 – Objet</h3>
        @if ($type === 'troupe')
            <p class="texte">Animation de la cérémonie : <b>{{ $typeEvenement }}</b>@if ($client['noms_maries']) de <b>{{ $client['noms_maries'] }}</b>@endif, qui se déroulera le
                <b>{{ $date }}</b>, de <b>{{ $heure($l->heure_debut) }}</b> à <b>{{ $heure($l->heure_fin) }}</b>, lieu : <b>{{ $lieu }}</b>.
                <span class="nb">N.B. : tout dépassement de l'horaire mentionné entraînera des frais supplémentaires pour le client.</span></p>
        @elseif ($type === 'prestation')
            <p class="texte">Prestation artistique lors de la cérémonie : <b>{{ $typeEvenement }}</b>@if ($client['noms_maries']) de <b>{{ $client['noms_maries'] }}</b>@endif, qui se déroulera le
                <b>{{ $date }}</b>@if ($heure($l->heure_debut)), à partir de <b>{{ $heure($l->heure_debut) }}</b>@endif, lieu : <b>{{ $lieu }}</b>.
                <span class="nb">N.B. : tout dépassement de la durée convenue entraînera des frais supplémentaires pour le client.</span></p>
        @else
            <p class="texte">Couverture photographique de la cérémonie : <b>{{ $typeEvenement }}</b>@if ($client['noms_maries']) de <b>{{ $client['noms_maries'] }}</b>@endif, qui se déroulera le
                <b>{{ $date }}</b>, lieu : <b>{{ $lieu }}</b>.</p>
        @endif

        @if ($type === 'troupe')
            <h3><span class="num">2</span> Article 2 – Pack</h3>
            <p class="texte">La troupe sera composée de <b>{{ $details->musiciens ?? '…' }} musiciens</b>
                @if ($details->chanteurs) avec <b>{{ implode(', ', $details->chanteurs) }}</b>@else (instrumental)@endif.
                <b>{{ mb_strtoupper($nomTroupe) }}</b> s'engage à ce que les musiciens soient sur le lieu cité ci-dessus à l'horaire prévu.</p>
        @elseif ($type === 'prestation')
            <h3><span class="num">2</span> Article 2 – Artiste</h3>
            <p class="texte">La prestation sera assurée par <b>{{ $details->artiste ?: '................................' }}</b>.
                <b>{{ $societe['nom'] }}</b> s'engage à ce que l'artiste soit sur le lieu cité ci-dessus à l'horaire prévu.</p>
        @else
            <h3><span class="num">2</span> Article 2 – Pack</h3>
            <p class="texte">Pack choisi : <b>{{ $details->pack ?: '................................' }}</b>.
                <b>{{ $societe['nom'] }}</b> s'engage à ce que le photographe soit présent sur le lieu cité ci-dessus le jour de la cérémonie
                et à remettre au client les photos prévues dans ce pack.</p>
        @endif

        <h3><span class="num">3</span> Article 3 – Prix</h3>
        <p class="texte" style="margin-bottom:1.6mm">Le client s'engage à payer la somme de <b>{{ $m($l->prix_total) }} DT</b>, payée comme suit :</p>
        <div class="prix">
            <div class="total"><div class="lbl">Prix total</div><div class="val">{{ $m($l->prix_total) }} DT</div></div>
            <div><div class="lbl">Avance</div><div class="val">{{ $m($encaisse) }} DT</div></div>
            <div><div class="lbl">Reste</div><div class="val">{{ $m($reste) }} DT</div></div>
        </div>
        <span class="nb">N.B. : le reste est payé au plus tard 72 heures avant la cérémonie.</span>

        <h3><span class="num">4</span> Article 4</h3>
        <p class="alerte">Les deux parties s'engagent à respecter le présent contrat. <b>En cas d'annulation, l'avance versée n'est pas remboursable.</b></p>

        @include('documents.espace-client')

        <div class="signatures">
            <div class="fait">Fait à {{ $societe['ville_signature'] }}, le <b>{{ now()->format('d/m/Y') }}</b></div>
            <div class="sig"><b>Signature du {{ mb_substr($leClient[0], 3) }}</b>Cachet et signature</div>
            <div class="sig"><b>Signature du {{ mb_substr($leClient[1], 3) }}</b>précédée de la mention « Lu et approuvé »</div>
        </div>
    @else
        <div class="cartes">
            <div class="carte">
                <div class="role">Document de référence</div>
                <div class="nom">{{ $conf['titre'] }} n° {{ $numero }}</div>
                Réservation : {{ $details->resume() }}<br>
                Date du service : <b>{{ $l->date_reservation->format('d/m/Y') }}</b>
            </div>
            <div class="carte">
                <div class="role">Reçu de</div>
                <div class="nom">{{ $nomClient ?: '—' }}</div>
                Mariés : <b>{{ $client['noms_maries'] ?: 'Non renseigné' }}</b>
                @if ($client['telephone'])<br>Tél. {{ $client['telephone'] }}@endif
            </div>
        </div>

        <h3><i class="bi bi-clock-history"></i> Historique des paiements</h3>
        <table>
            <thead><tr><th>#</th><th>Date</th><th>Reçu par</th><th class="droite">Montant</th><th class="droite">Total payé</th><th class="droite">Reste dû</th></tr></thead>
            <tbody>
                @forelse ($lignes as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p['date']?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ $p['par'] }}</td>
                        <td class="droite plus">+{{ $m($p['montant']) }}</td>
                        <td class="droite">{{ $m($p['cumul']) }}</td>
                        <td class="droite moins">{{ $m($p['reste']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center; color:var(--gris)">Aucun paiement.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="totaux">
            <div class="fort"><span>Montant total</span><span>{{ $m($l->prix_total) }} TND</span></div>
            <div class="paye"><span>Total payé</span><span>{{ $m($encaisse) }} TND</span></div>
            <div class="du"><span>Reste dû</span><span>{{ $m($reste) }} TND</span></div>
        </div>

        <div class="signatures">
            <div class="sig"><b>Signature du client</b></div>
            <div class="sig"><b>Queen Park</b>Cachet et signature</div>
        </div>
    @endif

    <div class="pied"><span>{{ $societe['nom'] }} · {{ $societe['adresse'] }}</span><span>{{ $ref }} · imprimé le {{ now()->format('d/m/Y à H:i') }}</span></div>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
