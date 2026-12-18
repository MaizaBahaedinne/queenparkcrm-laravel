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
    @include('documents.style-portrait')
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
    <div class="doc-entete">
        <img src="{{ asset('images/logo.png') }}" alt="Queen Park">
        <div class="societe">
            <b>{{ $societe['nom'] }}</b>
            {{ $societe['adresse'] }}<br>
            Tél. {{ implode(' / ', $societe['telephones']) }} · {{ $societe['email'] }}
            @if (! empty($societe['matricule_fiscal']))<br>MF : {{ $societe['matricule_fiscal'] }}@endif
        </div>
        <div class="ref">
            <span class="type">{{ $noms[$document] }}</span>
            <b>{{ $reference }}</b><br>
            @if ($document === 'facture' && ($facture ?? null))
                Émise le {{ $facture->emise_le->format('d/m/Y') }}
            @else
                {{ $document === 'devis' ? 'Établi' : 'Émis' }} le {{ now()->format('d/m/Y') }}
            @endif
            <br>
            @if ($document === 'recu')
                <span class="statut {{ $resteSalle <= 0 ? 'ok' : 'du' }}">{{ $resteSalle <= 0 ? 'Salle soldée' : 'Paiement en cours' }}</span>
            @elseif ($document === 'facture')
                <span class="statut {{ $resteTotal <= 0 ? 'ok' : 'du' }}">{{ $resteTotal <= 0 ? 'Acquittée' : 'Reste à payer' }}</span>
            @else
                <span class="statut neutre">Valable 15 jours</span>
            @endif
        </div>
    </div>

    <div class="cartes">
        <div class="carte">
            <div class="role">L'événement</div>
            <div class="nom">{{ $r->typeEvenement() ?: 'Événement' }} · Salle {{ $r->salle?->nom ?? '—' }}</div>
            Le <b>{{ ucfirst(\App\Support\Format::date($r->date_reservation, 'l j F Y')) }}</b>, de {{ \App\Support\Format::heure($r->heure_debut) }} à {{ \App\Support\Format::heure($r->heure_fin) }}
            @if ($r->noms_maries)<br>Mariés : <b>{{ $r->noms_maries }}</b>@endif
            @if (! $r->estPreContrat())<br><span class="discret">Contrat lié : {{ $references['contrat'] }}</span>@endif
        </div>
        <div class="carte">
            <div class="role">{{ $document === 'recu' ? 'Reçu de' : 'Client' }}</div>
            <div class="nom">{{ $r->nom_complet ?: '—' }}</div>
            @if ($r->cin)CIN : <b>{{ $r->cin }}</b><br>@endif
            @if ($r->telephone)Tél. {{ $r->telephone }}<br>@endif
            @if ($r->adresse || $r->wilaya){{ collect([$r->adresse, $r->wilaya])->filter()->join(', ') }}@endif
        </div>
    </div>

    @if ($document === 'recu')
        <h3><i class="bi bi-clock-history"></i> Historique des paiements de la salle</h3>
        <table>
            <thead><tr><th>#</th><th>Date</th><th>Reçu par</th><th>Nature</th><th class="droite">Montant</th><th class="droite">Total payé</th><th class="droite">Reste dû</th></tr></thead>
            <tbody>
                @forelse ($paiements as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ \App\Support\Format::date($p['date'], 'd/m/Y H:i') }}</td>
                        <td>{{ $p['par_nom'] }}</td>
                        <td>{{ $p['nature'] }}</td>
                        <td class="droite plus">+{{ $m($p['montant']) }}</td>
                        <td class="droite">{{ $m($p['cumul']) }}</td>
                        <td class="droite moins">{{ $m($p['reste']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center; color:var(--gris)">Aucun paiement.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="totaux">
            <div class="fort"><span>Prix de la salle</span><span>{{ $m($r->prix_total) }} TND</span></div>
            <div class="paye"><span>Total payé</span><span>{{ $m($encaisse) }} TND</span></div>
            <div class="du"><span>Reste dû</span><span>{{ $m($resteSalle) }} TND</span></div>
        </div>
    @else
        <h3><i class="bi bi-list-check"></i> {{ $document === 'devis' ? 'Détail du devis' : 'Détail de la facture' }}</h3>
        <table>
            <thead><tr><th style="width:5%">#</th><th>Désignation</th><th class="droite" style="width:15%">Montant HT</th><th class="droite" style="width:13%">TVA {{ $tauxAffiche }} %</th><th class="droite" style="width:16%">Montant TTC</th></tr></thead>
            <tbody>
                @foreach ($lignes as $i => $l)
                    @php $d = \App\Support\Tva::decomposer((float) $l['montant'], $tauxTva ?? null); @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td><b>{{ $l['libelle'] }}</b>@if ($l['detail'])<br><span class="detail">{{ $l['detail'] }}</span>@endif</td>
                        <td class="droite">{{ $m($d['ht']) }}</td>
                        <td class="droite">{{ $m($d['tva']) }}</td>
                        <td class="droite"><b>{{ $m($d['ttc']) }}</b></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totaux">
            <div><span>Total HT</span><span>{{ $m($tva['ht']) }} TND</span></div>
            <div><span>TVA {{ $tauxAffiche }} %</span><span>{{ $m($tva['tva']) }} TND</span></div>
            <div class="fort"><span>Total TTC</span><span>{{ $m($total) }} TND</span></div>
            @if ($document === 'facture' || $paye > 0)
                <div class="paye"><span>Déjà payé</span><span>{{ $m($paye) }} TND</span></div>
                <div class="du"><span>Reste à payer</span><span>{{ $m($resteTotal) }} TND</span></div>
            @endif
        </div>

        @if ($document === 'devis')
            <p class="mention">
                Ce devis est valable <b>15 jours</b> à compter de sa date d'émission. La réservation de la salle est confirmée par la signature du contrat de location
                et le versement d'une avance d'au moins <b>{{ number_format((float) config('queenpark.salles.avance_min_contrat'), 0, ',', ' ') }} TND</b>.
            </p>
        @else
            <p class="mention">
                Arrêtée la présente facture à la somme de <b>{{ $m($total) }} TND</b> toutes taxes comprises,
                dont {{ $m($tva['tva']) }} TND de TVA au taux de {{ $tauxAffiche }} % (hors taxe : {{ $m($tva['ht']) }} TND).
            </p>
        @endif
    @endif

    <div class="signatures">
        <div class="sig"><b>{{ $document === 'devis' ? 'Bon pour accord du client' : 'Le client' }}</b>{{ $document === 'devis' ? 'Date et signature' : 'Signature' }}</div>
        <div class="sig"><b>{{ $societe['nom'] }}</b>Cachet et signature</div>
    </div>
    <div class="pied"><span>{{ $societe['nom'] }} · {{ $societe['adresse'] }}</span><span>{{ $reference }} · imprimé le {{ now()->format('d/m/Y à H:i') }}</span></div>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
