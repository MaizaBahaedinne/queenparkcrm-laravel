@php
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $vide = fn ($v, $pts = '................') => trim((string) $v) !== '' ? $v : $pts;
    $numero = $r->numero ?: $r->id;
    $salle = $r->salle?->nom ?? '';
    $locataire = trim($r->nom_client.' '.$r->prenom_client);
    $tels = implode(' / ', array_filter([$r->telephone, $r->telephone2], fn ($t) => (string) $t !== ''));
    $dateLongue = ucfirst($r->date_reservation->locale('fr')->translatedFormat('l j F Y'));
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Contrat {{ $reference }} · Queen Park</title>
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root { --or: #b08d3c; --or-clair: #e9dcb8; --or-fond: #fbf8f1; --encre: #1c1c1e; --gris: #6b6b70; }
        html { line-height: normal; }
        body { margin: 0; line-height: normal; background: #e7e4dd; font-family: 'Montserrat', 'Segoe UI', sans-serif; color: var(--encre); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .barre { max-width: 297mm; margin: 14px auto 0; padding: 0 4px; }

        /* ── Feuille A4 paysage ── */
        .feuille { width: 297mm; height: 209mm; margin: 12px auto 24px; background: #fff; box-shadow: 0 10px 30px rgba(0,0,0,.18); padding: 19mm 11mm 6mm; position: relative; overflow: hidden; }
        .cadre { height: 100%; border: 1.5px solid var(--or); outline: 0.5px solid var(--or); outline-offset: -3.5px; padding: 5mm 7mm; display: grid; grid-template-columns: 1fr 1fr; position: relative; }
        .coin { position: absolute; width: 14px; height: 14px; border: 2px solid var(--or); }
        .coin.hg { top: -2px; left: -2px; border-right: 0; border-bottom: 0; } .coin.hd { top: -2px; right: -2px; border-left: 0; border-bottom: 0; }
        .coin.bg { bottom: -2px; left: -2px; border-right: 0; border-top: 0; } .coin.bd { bottom: -2px; right: -2px; border-left: 0; border-top: 0; }
        .partie { display: flex; flex-direction: column; min-height: 0; position: relative; z-index: 1; }
        .partie > * { flex-shrink: 0; }
        /* 👑 filigrane Queen Park, au centre exact de la feuille, derrière le texte */
        .filigrane { position: absolute; left: 50%; top: 50%; height: 140mm; width: auto; max-width: none; transform: translate(-50%, -50%); opacity: .24; z-index: 0; pointer-events: none; }
        .partie.g { padding-right: 7mm; border-right: 1px dashed var(--or); }
        .partie.d { padding-left: 7mm; }

        .num-partie { font: 700 17px 'Cormorant Garamond', serif; letter-spacing: 1.5px; text-transform: uppercase; margin: 0 0 3mm; padding-bottom: 2mm; border-bottom: 1px solid var(--or-clair); }
        .num-partie small { display: block; font: 600 9px 'Montserrat'; letter-spacing: 2.5px; color: var(--or); margin-bottom: .6mm; }
        .entete { display: flex; align-items: center; gap: 4mm; padding-bottom: 2.6mm; border-bottom: 1px solid var(--or-clair); }
        .entete img { height: 16mm; width: auto; }
        .entete .titre { font: 700 24px/1.05 'Cormorant Garamond', serif; letter-spacing: .3px; }
        .entete .salle { font: 600 12px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--or); margin-top: 1mm; }
        .entete .ref { margin-left: auto; text-align: right; font-size: 9.6px; color: var(--gris); line-height: 1.5; }
        .entete .ref b { color: var(--encre); font-size: 10.5px; }

        h3 { font: 700 15px 'Cormorant Garamond', serif; letter-spacing: 1.2px; text-transform: uppercase; margin: 2.6mm 0 1.4mm; display: flex; align-items: center; gap: 2mm; }
        h3::after { content: ''; flex: 1; height: 1px; background: var(--or-clair); }
        h3 i { color: var(--or); font-size: 13px; }

        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; }
        .carte { background: rgba(251, 248, 241, .72); border: 1px solid var(--or-clair); border-radius: 2.5mm; padding: 2mm 3mm; font-size: 11px; line-height: 1.45; }
        .carte .role { font: 600 8.6px 'Montserrat'; letter-spacing: 1.8px; text-transform: uppercase; color: var(--or); }
        .carte .nom { font: 700 16px 'Cormorant Garamond', serif; margin: .2mm 0 .4mm; }

        .evt { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.8mm; }
        .evt .case { border: 1px solid var(--or-clair); border-radius: 2mm; padding: 1.4mm 2.4mm; }
        .evt .lbl { font-size: 8.6px; letter-spacing: 1.2px; text-transform: uppercase; color: var(--gris); }
        .evt .val { font-weight: 600; font-size: 12px; margin-top: .2mm; }
        .evt .large { grid-column: span 3; }
        .service-salle { margin-top: .5mm; font-size: 11px; font-weight: 700; color: #8a6a22; }
        .maries { font: 700 19px/1.1 'Cormorant Garamond', serif !important; color: var(--or) !important; }
        .options { display: flex; flex-wrap: wrap; gap: 1.2mm; margin-top: .8mm; }
        .options span { font-size: 10px; border: 1px solid var(--or-clair); background: #fff; border-radius: 10px; padding: .3mm 2.4mm; }

        .prix { display: grid; grid-template-columns: repeat(3, 1fr); border: 1px solid var(--or); border-radius: 2.5mm; overflow: hidden; margin-top: .8mm; background: rgba(251, 248, 241, .72); }
        .prix > div { padding: 1.8mm 3mm; text-align: center; }
        .prix > div + div { border-left: 1px solid var(--or-clair); }
        .prix .lbl { font-size: 8.6px; letter-spacing: 1.5px; text-transform: uppercase; color: var(--gris); }
        .prix .val { font: 700 18px 'Cormorant Garamond', serif; margin-top: .2mm; }
        .prix .total { background: linear-gradient(135deg, #f6ecd2, #e6d3a3); } .prix .total .lbl { color: #7a5f22; } .prix .total .val { color: #5c4514; font-size: 19px; }
        .echeance { font-size: 10.4px; margin-top: 1.4mm; color: #4b4b50; }
        .echeance b { color: #9a2b2b; }

        .adresse-invit { margin-top: auto; border-top: 1px solid var(--or-clair); padding-top: 1.8mm; font-size: 11.5px; text-align: center; direction: rtl; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; }
        .adresse-invit small { display: block; color: var(--gris); font-size: 8.6px; direction: ltr; font-family: 'Montserrat'; letter-spacing: 1px; text-transform: uppercase; }

        ol.conditions { margin: 0; padding: 0; list-style: none; counter-reset: art; font-size: 11.6px; line-height: 1.42; }
        ol.conditions li { counter-increment: art; position: relative; padding-left: 7mm; margin-bottom: 1.5mm; text-align: justify; }
        ol.conditions li::before { content: counter(art); position: absolute; left: 0; top: .2mm; width: 4.6mm; height: 4.6mm; border-radius: 50%; border: 1px solid var(--or); color: var(--or); font: 700 9px/4.4mm 'Montserrat'; text-align: center; }
        ol.conditions b { font-weight: 700; }
        .alerte { border-left: 2.5px solid #9a2b2b; background: #fbf3f1; padding: 1.8mm 3mm; font-size: 11.6px; line-height: 1.42; border-radius: 0 2mm 2mm 0; margin: 1mm 0 2.5mm; }
        .alerte b { color: #9a2b2b; }

        .signatures { margin-top: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 4mm; }
        .fait { grid-column: span 2; text-align: right; font-size: 11px; margin-bottom: .3mm; }
        .sig { border: 1px solid var(--or-clair); border-radius: 2.5mm; height: 22mm; padding: 1.6mm 2.6mm; font-size: 9.6px; color: var(--gris); }
        .sig b { display: block; color: var(--encre); font: 700 14px 'Cormorant Garamond', serif; letter-spacing: .5px; }
        @media print {
            /* Marge de page = 0 : le navigateur n'imprime pas sa date / son lien. La marge de sécurité est DANS la feuille. */
            @page { size: A4 landscape; margin: 0; }
            html, body { background: #fff; margin: 0; padding: 0; width: 297mm; height: 210mm; overflow: hidden; }
            .barre { display: none !important; }
            .feuille { margin: 0; box-shadow: none; break-inside: avoid; page-break-after: avoid; }
        }
    </style>
</head>
<body>

<div class="barre flex flex-wrap items-center justify-between gap-2">
    @if ($espaceClient ?? false)
        <a href="{{ route('client.documents') }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour à mon espace</a>
    @else
        <a href="{{ route('contrats.fiche', $r) }}" class="qp-bouton-clair"><i class="bi bi-arrow-left"></i> Retour au contrat</a>
    @endif
    <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer (A4 paysage)</button>
    @if ($r->estAnnulee())
        <p class="w-full rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-800"><i class="bi bi-x-octagon"></i> Ce contrat est annulé.</p>
    @endif
</div>

<div class="feuille">
<div class="cadre">
    <span class="coin hg"></span><span class="coin hd"></span><span class="coin bg"></span><span class="coin bd"></span>
    <img class="filigrane" src="{{ asset('images/qp_filigrane_vertical.png') }}" alt="">

    {{-- ═══════════ PARTIE 1 : les parties, l'événement, le prix ═══════════ --}}
    <section class="partie g">
        <div class="entete">
            <img src="{{ asset('images/logo.png') }}" alt="Queen Park">
            <div>
                <div class="titre">Contrat de location<br>de salle des fêtes</div>
                <div class="salle">{{ $salle }}</div>
            </div>
            <div class="ref">
                Réf. <b>{{ $reference }}</b><br>
                Contrat N° {{ $numero }}<br>
                Édité le {{ now()->format('d/m/Y') }}
            </div>
        </div>

        <h3><i class="bi bi-people"></i> Les parties</h3>
        <div class="parties">
            <div class="carte">
                <div class="role">Le bailleur</div>
                <div class="nom">{{ $societe['nom'] }}</div>
                {{ $societe['adresse'] }}<br>
                Tél. {{ implode(' / ', $societe['telephones']) }}<br>
                {{ $societe['email'] }}
            </div>
            <div class="carte">
                <div class="role">Le locataire</div>
                <div class="nom">{{ $vide($locataire, '................................') }}</div>
                CIN N° <b>{{ $vide($r->cin) }}</b> du {{ $r->date_delivrance ? \Illuminate\Support\Carbon::parse($r->date_delivrance)->format('d/m/Y') : '..../..../......' }}<br>
                {{ $vide(trim($r->adresse.' '.$r->wilaya), '..................................') }}<br>
                Tél. {{ $vide($tels) }}
            </div>
        </div>

        <h3><i class="bi bi-calendar-heart"></i> L'événement</h3>
        <div class="evt">
            <div class="case large"><div class="lbl">Les mariés</div><div class="val maries">{{ $vide($r->noms_maries, '-') }}</div></div>
            <div class="case"><div class="lbl">Événement</div><div class="val">{{ $typeEvenement }}</div></div>
            <div class="case"><div class="lbl">Date</div><div class="val">{{ $dateLongue }}</div></div>
            <div class="case"><div class="lbl">Horaire</div><div class="val">{{ substr((string) $r->heure_debut, 0, 5) }} → {{ substr((string) $r->heure_fin, 0, 5) }}</div></div>
            <div class="case"><div class="lbl">Invités</div><div class="val">{{ (int) $r->nombre_invites ?: '-' }} personnes</div></div>
            <div class="case" style="grid-column: span 2"><div class="lbl">Espace</div><div class="val">{{ $salle }} · {{ $avecCuisine ? 'cuisine, ' : '' }}WC, vestiaires, parking</div>
                <div class="service-salle"><i class="bi bi-person-check"></i> {{ $serviceSalle }}</div></div>
            @if ($options)
                <div class="case large"><div class="lbl">Options incluses</div>
                    <div class="options">@foreach ($options as $o)<span>{{ $o }}</span>@endforeach</div>
                </div>
            @endif
        </div>

        <h3><i class="bi bi-cash-coin"></i> Prix de la location</h3>
        <div class="prix">
            <div class="total"><div class="lbl">Prix total</div><div class="val">{{ $m($r->prix_total) }} DT</div></div>
            <div><div class="lbl">Avance versée</div><div class="val">{{ $m($r->avance) }} DT</div></div>
            <div><div class="lbl">Reste à payer</div><div class="val">{{ $m($reste) }} DT</div></div>
        </div>
        <div class="echeance">Reste à régler au plus tard le <b>{{ $dateLimite->format('d/m/Y') }}</b> (30 jours avant l'événement) · espèces ou carte bancaire.</div>

        <div class="adresse-invit">
            <small>Adresse à mentionner sur vos invitations</small>
            فضاء <b><bdi>{{ $salle }}</bdi></b> - بوجردقة طريق مرناق - <bdi>Queen Park Tunisie</bdi>
        </div>
    </section>

    {{-- ═══════════ PARTIE 2 : conditions + signatures ═══════════ --}}
    <section class="partie d">
        <div class="num-partie"><small>Partie 2</small>Conditions de location</div>
        <ol class="conditions">
            <li><b>Paiement :</b> avance à la signature ; la <b>totalité du prix</b> est payée au plus tard <b>30 jours avant</b> l'événement, en espèces ou par carte bancaire.</li>
            <li><b>Horaires & état des lieux :</b> le locataire se présente <b>1 h avant</b> le début (état des lieux d'entrée) et reste <b>20 min après</b> la fin (état des lieux de sortie). La responsabilité est transférée à l'heure prévue.</li>
            <li><b>Équipements :</b> le matériel est rendu propre et en bon état (inventaire à l'entrée et à la sortie). Le mobilier ne sort pas de la salle.</li>
            <li><b>Autorisation :</b> le locataire fournit l'autorisation du poste de police de Mornag.</li>
            <li><b>Capacité :</b> la salle est mise à disposition dans la limite de sa capacité ; en cas de dépassement, la responsabilité du bailleur n'est pas engagée.</li>
            <li><b>Usage :</b> uniquement pour l'événement déclaré, sinon le bailleur peut mettre fin à la location. Contrat nominatif : cession et sous-location interdites.</li>
            <li><b>Règlement intérieur :</b> alcool et cigarettes strictement interdits à l'intérieur. Le bailleur n'est pas responsable des dommages aux véhicules et au matériel sur le parking.</li>
            <li><b>Report :</b> ce contrat est annulé et un nouveau est signé (avec renégociation), en tenant compte de l'avance versée. À moins de 2 mois de la date, les arrhes restent dues.</li>
        </ol>
        <div class="alerte"><b>Annulation : aucun remboursement.</b> L'avance et toutes les sommes versées restent acquises au bailleur ; en cas d'annulation pendant la location, le loyer reste dû (sauf faute du bailleur).</div>
        <div class="signatures">
            <div class="fait">Fait à {{ $societe['ville_signature'] }}, le <b>{{ $dateSignature->format('d/m/Y') }}</b>, en deux exemplaires.</div>
            <div class="sig"><b>Le bailleur</b>Queen Park — cachet et signature</div>
            <div class="sig"><b>Le locataire</b>Signature précédée de « Lu et approuvé »</div>
        </div>
    </section>
</div>
</div>

@if ($imprimer)
    <script>
        // Bouton « Imprimer le contrat » : la fenêtre d'impression s'ouvre dès que les polices sont prêtes.
        window.addEventListener('load', () => (document.fonts ? document.fonts.ready : Promise.resolve()).then(() => setTimeout(() => window.print(), 300)));
    </script>
@endif
</body>
</html>
