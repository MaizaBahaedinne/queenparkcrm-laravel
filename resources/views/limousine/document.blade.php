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
    @vite(['resources/css/app.css', 'resources/js/qr-document.js'])
    @include('documents.style-portrait')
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
        @elseif (! $l->estExpress())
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
    @php
        $delivrance = $client['date_delivrance'] ? \Illuminate\Support\Carbon::parse($client['date_delivrance'])->format('d/m/Y') : '..../..../......';
        $ref = $document === 'recu' ? 'RCP-'.sprintf('%05d', $numero).'-'.now()->format('Ymd') : 'Limousine N° '.$numero;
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
        <div class="doc-titre">
            <h1>Contrat de location de Limousine</h1>
            <span class="sous">{{ $trajet->voiture }}</span>
        </div>

        <div class="cartes">
            <div class="carte">
                <div class="role">Le bailleur</div>
                <div class="nom">{{ $societe['nom'] }}</div>
                {{ $societe['adresse'] }}<br>
                <span class="discret">désignée ci-après « le bailleur »</span>
            </div>
            <div class="carte">
                <div class="role">Le locataire</div>
                <div class="nom">{{ $nomClient ?: '................................' }}</div>
                Titulaire de la carte d'identité nationale N° <b>{{ $client['cin'] ?: '................' }}</b> délivrée le <b>{{ $delivrance }}</b>,
                demeurant à <b>{{ $client['adresse'] ?: '..................................' }}</b>, téléphone <b>{{ $client['telephone'] ?: '................' }}</b><br>
                <span class="discret">désigné(e) ci-après « le locataire »@if ($client['noms_maries']), pour le mariage de <b>{{ $client['noms_maries'] }}</b>@endif</span>
            </div>
        </div>

        <h3><span class="num">1</span> Article 1 – Désignation</h3>
        <p class="texte">La présente location concerne le véhicule suivant : <b>{{ $trajet->voiture }}</b>, avec chauffeur.</p>

        <h3><span class="num">2</span> Article 2 – Trajet et destinations</h3>
        <ul class="liste">
            @foreach ($trajet->etapes as $i => $e)
                <li>Étape {{ $i + 1 }} : {{ $e['nom'] }}</li>
            @endforeach
            <li><b>Arrivée :</b> {{ $trajet->arrivee ?: 'Queen Park' }}</li>
            @if ($trajet->aRetour)<li><b>Retour :</b> oui ({{ $trajet->retour['nom'] ?: 'lieu à préciser' }}){{ $trajet->heureTransfert ? ', départ du transfert à '.$trajet->heureTransfert : '' }}</li>@endif
        </ul>

        <h3><span class="num">3</span> Article 3 – Date et heure</h3>
        <p class="texte">Le service est prévu le <b>{{ $l->date_reservation->format('d/m/Y') }}</b>, départ à <b>{{ substr((string) $l->heure_debut, 0, 5) }}</b>.</p>

        <h3><span class="num">4</span> Article 4 – Prix et modalités</h3>
        <div class="prix">
            <div class="total"><div class="lbl">Prix total</div><div class="val">{{ $m($l->prix_total) }} DT</div></div>
            <div><div class="lbl">Avance versée</div><div class="val">{{ $m($encaisse) }} DT</div></div>
            <div><div class="lbl">Reste</div><div class="val">{{ $m($reste) }} DT</div></div>
        </div>
        <p class="texte" style="margin-top:1.4mm">Le prix total est de <b>{{ $m($l->prix_total) }} DT</b>. Une avance de <b>{{ $m($encaisse) }} DT</b> a été versée.
            Le reste de <b>{{ $m($reste) }} DT</b> doit être réglé avant le début du service.</p>

        <h3><span class="num">5</span> Article 5 – Conditions générales</h3>
        <ul class="liste">
            <li>Le locataire est responsable de tout dommage causé à l'intérieur du véhicule par lui-même ou ses invités.</li>
            <li>Le chauffeur est seul habilité à conduire le véhicule.</li>
            <li>Il est strictement interdit de fumer, de consommer des boissons alcoolisées ou d'introduire des animaux dans la limousine.</li>
            <li>En raison des dimensions du véhicule et de l'état des routes, la capacité maximale est fixée à 5 personnes (chauffeur inclus).</li>
        </ul>
        <p class="alerte" style="margin-top:1.4mm"><b>En cas d'annulation, l'avance versée n'est pas remboursable.</b></p>

        @include('documents.espace-client')

        <div class="signatures">
            <div class="fait">Fait à {{ $societe['ville_signature'] }}, le <b>{{ now()->format('d/m/Y') }}</b></div>
            <div class="sig"><b>Signature du bailleur</b>Cachet et signature</div>
            <div class="sig"><b>Signature du locataire</b>précédée de la mention « Lu et approuvé »</div>
        </div>
    @else
        <div class="cartes">
            <div class="carte">
                <div class="role">Document de référence</div>
                <div class="nom">Limousine n° {{ $numero }}</div>
                {{ $trajet->voiture }}<br>
                Date du service : <b>{{ $l->date_reservation->format('d/m/Y') }}</b> à {{ substr((string) $l->heure_debut, 0, 5) }}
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
