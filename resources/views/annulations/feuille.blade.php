@php
    use App\Support\Format;
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $nomsAr = ['limousine' => 'الليموزين', 'troupe' => 'الفرقة الموسيقية', 'prestation' => 'العرض الفني', 'photographe' => 'المصوّر'];
    $date = $c->date_reservation?->format('d/m/Y');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Annulation {{ $reference }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    @vite(['resources/css/app.css'])
    <style>
        body { background: #eef1f4; }
        .feuille { font-family: 'Times New Roman', Times, serif; color: #111827; background: #fff; width: 210mm; min-height: 297mm; margin: 0 auto 24px;
                   padding: 16mm 18mm; box-shadow: 0 6px 24px rgba(0,0,0,.12); font-size: 14px; line-height: 1.55; }
        .feuille .bloc { border: 1px solid #d1d5db; border-radius: 6px; padding: 10px 14px; margin-bottom: 14px; }
        .feuille .bloc h2 { font-weight: 700; font-size: 13px; text-transform: uppercase; color: #374151; margin-bottom: 6px; }
        .feuille table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        .feuille th, .feuille td { border: 1px solid #d1d5db; padding: 5px 8px; }
        .feuille th { background: #f3f4f6; text-align: left; }
        .feuille .ar { direction: rtl; text-align: right; font-family: 'Traditional Arabic', Arial, sans-serif; font-size: 15px; }
        .feuille .signature { border: 1px dashed #9ca3af; border-radius: 6px; height: 95px; margin-top: 4px; }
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
    <a href="{{ $retour }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour au contrat</a>
    <div class="flex gap-2">
        <a href="{{ route('annulations') }}" class="qp-bouton-clair"><i class="bi bi-x-octagon"></i> Annulations</a>
        <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer</button>
    </div>
    @if ($gardes->isNotEmpty())
        <p class="w-full rounded-lg bg-sky-50 px-4 py-2 text-sm text-sky-900">
            <i class="bi bi-info-circle"></i> <b>Services gardés</b> (contrats séparés) : {{ $gardes->map->libelleService()->join(', ') }}.
            Leur date, lieu et heure se changent sur leur propre page.
        </p>
    @endif
</div>

<div class="feuille">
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
            <b>Réf. : {{ $reference }}</b><br>
            {{ Format::service($c->type_service) }} N° {{ $c->numero ?? $c->id }}<br>
            Annulé le {{ $dateAnnulation->format('d/m/Y à H:i') }}
        </div>
    </div>

    <p style="text-align:center; font-size:22px; font-weight:700; text-decoration:underline; text-underline-offset:4px; margin:18px 0 4px">Attestation d'annulation de réservation</p>
    <p style="text-align:center; color:#b91c1c; font-weight:700; letter-spacing:1px; margin-bottom:18px">ARRHES NON REMBOURSABLES</p>

    <div class="bloc">
        <h2>Le client</h2>
        Je soussigné(e) <b>{{ $nomClient ?: '................................' }}</b>,
        titulaire de la CIN N° <b>{{ $client['cin'] ?: '................' }}</b>,
        téléphone <b>{{ $client['telephone'] ?: '................' }}</b>,
        demeurant à <b>{{ trim($client['adresse'].' '.$client['wilaya']) ?: '..................................' }}</b>.
    </div>

    <div class="bloc">
        <h2>La réservation annulée</h2>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:2px 16px">
            <div>Événement : <b>{{ $typeEvenement }}</b></div>
            <div>Mariés : <b>{{ $client['noms_maries'] ?: '-' }}</b></div>
            @if ($estSalle)
                <div>Salle : <b>{{ $c->salle?->nom ?? '-' }}</b></div>
            @else
                <div>Service : <b>{{ $lignes->first()['libelle'] }}</b></div>
                @if ($lieu)<div>Lieu : <b>{{ $lieu }}</b></div>@endif
            @endif
            <div>Date prévue : <b>{{ $date }}</b> à {{ substr((string) $c->heure_debut, 0, 5) }}</div>
            <div style="grid-column: span 2; margin-top:4px">Motif : <b>{{ $c->motif_annulation ?: 'Non précisé' }}</b></div>
        </div>
    </div>

    <table style="margin-bottom:8px">
        <thead><tr><th>Service annulé</th><th style="text-align:right">Prix convenu</th><th style="text-align:right">Montant versé</th></tr></thead>
        <tbody>
            @foreach ($lignes as $l)
                <tr><td>{{ $l['libelle'] }}</td><td style="text-align:right">{{ $m($l['prix']) }} TND</td><td style="text-align:right">{{ $m($l['verse']) }} TND</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr><th>Total</th><th style="text-align:right">{{ $m($totalPrix) }} TND</th><th style="text-align:right">{{ $m($totalVerse) }} TND</th></tr></tfoot>
    </table>

    <p style="margin-bottom:4px">
        Par la présente, je déclare <b>annuler de ma propre volonté</b>
        {{ $estSalle ? 'la réservation décrite ci-dessus' : 'le service décrit ci-dessus'.($parent && ! $parent->estAnnulee() ? ' (la réservation de la salle reste valable)' : '') }},
        et je reconnais que :
    </p>
    <ol style="padding-left:20px; margin-bottom:8px; list-style:decimal">
        <li>{{ $estSalle ? "Conformément à l'article 9 du contrat de location (« Aucun remboursement ne sera effectué »)" : 'Conformément aux conditions du contrat (« Aucun remboursement ne sera effectué »)' }},
            <b>les arrhes et toutes les sommes déjà versées, soit {{ $m($totalVerse) }} TND, restent définitivement acquises à Queen Park et ne me seront pas remboursées</b>, ni en totalité ni en partie.</li>
        @if ($estSalle)
            <li>La date du <b>{{ $date }}</b> est libérée : Queen Park peut la louer librement à un autre client.</li>
        @else
            <li>Ce service est libéré pour le <b>{{ $date }}</b> : Queen Park peut le réserver librement pour un autre client.</li>
        @endif
        @if ($estSalle && $lignes->count() > 1)
            <li>Les services listés ci-dessus sont annulés en même temps que la salle.</li>
        @endif
        @if ($gardes->isNotEmpty())
            <li>Les services suivants <b>ne sont pas annulés</b> et restent réservés (contrat séparé, date/lieu à confirmer) : <b>{{ $gardes->map->libelleService()->join(', ') }}</b>.</li>
        @endif
        <li>Toute nouvelle réservation fera l'objet d'un nouveau contrat.</li>
        <li>J'ai lu et compris ce document et je renonce à toute réclamation ultérieure concernant le remboursement des sommes versées.</li>
    </ol>

    <div class="ar" style="border:2px solid #b91c1c; background:#fef2f2; border-radius:6px; padding:10px 14px; margin:14px 0">
        أنا الممضي أسفله <b><bdi>{{ $nomClient }}</bdi></b>، أصرّح بأنّي ألغيت
        {!! $estSalle ? 'حجز يوم' : 'خدمة <b>'.e($nomsAr[$c->type_service] ?? $c->type_service).'</b> ليوم' !!}
        <b><bdi dir="ltr">{{ $date }}</bdi></b>
        بإرادتي، وأقرّ بأنّ <b>العربون وكل المبالغ المدفوعة (<bdi dir="ltr">{{ $m($totalVerse) }}</bdi> د.ت) لا تُسترجع</b>،
        وأنّ الشركة حرّة في {{ $estSalle ? 'كراء هذا التاريخ' : 'حجز هذه الخدمة' }} لحريف آخر، ولا يحقّ لي المطالبة بأي استرجاع لاحقاً.
    </div>

    <p style="text-align:right; margin:12px 0 8px"><b>Fait à {{ $societe['ville_signature'] }}, le {{ now()->format('d/m/Y') }}</b> — en deux exemplaires.</p>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; text-align:center">
        <div><b>Signature du client</b><br><small>précédée de la mention « Lu et approuvé »</small><div class="signature"></div></div>
        <div><b>Queen Park</b><br><small>cachet et signature — annulation enregistrée par {{ $c->annule_par ?: '-' }}</small><div class="signature"></div></div>
    </div>

    <p style="text-align:center; color:#6b7280; margin-top:12px; font-size:11px">QueenPark System · {{ $reference }} · imprimé le {{ now()->format('d/m/Y à H:i') }}</p>
</div>

@if ($imprimer)
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
