@php
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $vide = fn ($v, $pts = '................') => trim((string) $v) !== '' ? $v : $pts;
    $numero = $r->numero ?: $r->id;
    $salle = $r->salle?->nom ?? '';
    $locataire = trim($r->nom_client.' '.$r->prenom_client);
    $tels = implode(' / ', array_filter([$r->telephone, $r->telephone2], fn ($t) => (string) $t !== ''));
    $dateLongue = ucfirst($r->date_reservation->locale('fr')->translatedFormat('l j F Y'));
    $debut = substr((string) $r->heure_debut, 0, 5);
    $fin = substr((string) $r->heure_fin, 0, 5);
    $accueil = $debut !== '' ? \Illuminate\Support\Carbon::createFromFormat('H:i', $debut)->subHour()->format('H:i') : null;
    $maries = array_values(array_filter(array_map('trim', preg_split('/\s*(?:&|\bet\b|-)\s*/u', (string) $r->noms_maries, 2) ?: [])));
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
    @vite(['resources/css/app.css', 'resources/js/qr-document.js'])
    <style>
        /* Couleurs et police de l'application : violet Queen Park, champagne, perle, ivoire · Poppins */
        :root { --violet: #4B1F5C; --aubergine: #211527; --champagne: #C3A477; --champagne-clair: #e6d8c0; --ivoire: #EDE5DC; --perle: #F8F5F0; --texte: #2a2230; --gris: #6f6675; --rouge: #9f1239; }
        html { line-height: normal; }
        body { margin: 0; line-height: normal; background: #e9e4ec; font-family: 'Poppins', 'Segoe UI', sans-serif; color: var(--texte); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .barre { max-width: 297mm; margin: 14px auto 0; padding: 0 4px; }

        /* ── Feuille A4 paysage ── */
        .feuille { width: 297mm; height: 209mm; margin: 12px auto 24px; background: #fff; box-shadow: 0 10px 30px rgba(33, 21, 39, .18); padding: 9mm 11mm 7mm; position: relative; overflow: hidden; }
        .feuille::before { content: ''; position: absolute; inset: 0 0 auto; height: 3mm; background: var(--violet); }
        .feuille::after { content: ''; position: absolute; inset: 3mm 0 auto; height: .8mm; background: var(--champagne); }
        .cadre { height: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: 0; position: relative; }
        .partie { display: flex; flex-direction: column; min-height: 0; position: relative; z-index: 1; }
        .partie > * { flex-shrink: 0; }
        /* 👑 filigrane, au centre de la feuille, derrière le texte */
        .filigrane { position: absolute; left: 50%; top: 52%; height: 135mm; width: auto; max-width: none; transform: translate(-50%, -50%); opacity: .16; z-index: 0; pointer-events: none; }
        .partie.g { padding-right: 7mm; border-right: 1px solid var(--ivoire); }
        .partie.d { padding-left: 7mm; }

        .entete { display: flex; align-items: center; gap: 4mm; padding: 3mm 0 3mm; }
        .entete img { height: 15mm; width: auto; }
        .entete .titre { font-weight: 700; font-size: 17px; line-height: 1.15; color: var(--violet); letter-spacing: -.2px; }
        .entete .salle { display: inline-block; margin-top: 1.4mm; background: var(--violet); color: #fff; font-weight: 600; font-size: 9px; letter-spacing: 1.8px; text-transform: uppercase; border-radius: 10mm; padding: .7mm 3mm; }
        .entete .ref { margin-left: auto; text-align: right; font-size: 9px; color: var(--gris); line-height: 1.55; background: var(--perle); border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 1.6mm 3mm; }
        .entete .ref b { color: var(--violet); font-size: 10.5px; font-weight: 700; }

        .num-partie { padding: 3mm 0 2.6mm; margin-bottom: 2mm; border-bottom: 1px solid var(--ivoire); font-weight: 700; font-size: 17px; color: var(--violet); }
        .num-partie small { display: block; font-weight: 600; font-size: 8.4px; letter-spacing: 2.2px; text-transform: uppercase; color: var(--champagne); margin-bottom: .4mm; }

        h3 { font-weight: 600; font-size: 9.4px; letter-spacing: 1.8px; text-transform: uppercase; color: var(--violet); margin: 3mm 0 1.5mm; display: flex; align-items: center; gap: 2mm; }
        h3 i { display: inline-flex; align-items: center; justify-content: center; width: 5mm; height: 5mm; border-radius: 50%; background: var(--perle); border: 1px solid var(--champagne-clair); color: var(--violet); font-size: 9.5px; }
        h3::after { content: ''; flex: 1; height: 1px; background: var(--ivoire); }

        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; }
        .carte { background: rgba(248, 245, 240, .9); border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 2mm 3mm; font-size: 10px; line-height: 1.5; color: #3b3340; }
        .carte .role { font-weight: 600; font-size: 8px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--champagne); }
        .carte .nom { font-weight: 600; font-size: 12.5px; color: var(--aubergine); margin: .2mm 0 .4mm; }

        .evt { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1.8mm; }
        .evt .case { background: rgba(255, 255, 255, .85); border: 1px solid var(--ivoire); border-radius: 2mm; padding: 1.3mm 2.4mm; }
        .evt .lbl { font-size: 7.8px; font-weight: 500; letter-spacing: 1.2px; text-transform: uppercase; color: var(--gris); }
        .evt .val { font-weight: 600; font-size: 10.8px; margin-top: .2mm; color: var(--aubergine); }
        .evt .large { grid-column: span 3; }
        .service-salle { margin-top: .5mm; font-size: 9.8px; font-weight: 600; color: var(--violet); }
        .evt .case.maries-case { background: var(--perle); border-color: var(--champagne-clair); }
        .maries { font-weight: 700 !important; font-size: 15px !important; color: var(--violet) !important; }
        .options { display: flex; flex-wrap: wrap; gap: 1.2mm; margin-top: .8mm; }
        .options span { font-size: 9px; font-weight: 500; color: var(--violet); background: #f8f4fa; border: 1px solid #dfcce7; border-radius: 10px; padding: .3mm 2.4mm; }

        .prix { display: grid; grid-template-columns: 1.15fr 1fr 1fr; border: 1px solid var(--ivoire); border-radius: 2.5mm; overflow: hidden; margin-top: .8mm; background: rgba(255, 255, 255, .9); }
        .prix > div { padding: 1.8mm 3mm; text-align: center; }
        .prix > div + div { border-left: 1px solid var(--ivoire); }
        .prix .lbl { font-size: 7.8px; font-weight: 500; letter-spacing: 1.4px; text-transform: uppercase; color: var(--gris); }
        .prix .val { font-weight: 700; font-size: 14px; margin-top: .2mm; color: var(--aubergine); }
        .prix .total { background: var(--violet); } .prix .total .lbl { color: var(--champagne-clair); } .prix .total .val { color: #fff; font-size: 15px; }
        .echeance { font-size: 9.4px; margin-top: 1.4mm; color: var(--gris); }
        .echeance b { color: var(--rouge); }

        .espace { margin-top: auto; display: flex; gap: 3mm; align-items: center; background: var(--aubergine); color: #fff; border-radius: 2.5mm; padding: 2mm 3.4mm; margin-bottom: 2mm; }
        .espace .qr { flex-shrink: 0; width: 19mm; height: 19mm; background: #fff; border-radius: 1.6mm; padding: .8mm; }
        .espace .qr svg { width: 100%; height: 100%; display: block; }
        .espace .scan { font-size: 8.4px; color: #d9cfe0; margin-top: .4mm; }
        .espace .icone { flex-shrink: 0; width: 8mm; height: 8mm; border-radius: 50%; background: rgba(195, 164, 119, .18); color: var(--champagne); display: flex; align-items: center; justify-content: center; font-size: 14px; }
        .espace .titre-espace { font-weight: 600; font-size: 7.8px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--champagne); }
        .espace .url { font-weight: 600; font-size: 10.4px; }
        .espace .codes { margin-left: auto; display: grid; gap: .6mm; text-align: right; font-size: 9px; color: #d9cfe0; }
        .espace .codes > div { white-space: nowrap; }
        .espace .codes b { font-weight: 700; font-size: 11.5px; letter-spacing: 1.5px; color: #fff; background: rgba(255, 255, 255, .1); border-radius: 1.4mm; padding: .2mm 1.8mm; margin-left: 1.2mm; }
        .espace + .adresse-invit { margin-top: 0; }
        .adresse-invit { margin-top: auto; background: var(--perle); border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 1.6mm 3mm; font-size: 11px; text-align: center; direction: rtl; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color: var(--aubergine); }
        .adresse-invit small { display: block; color: var(--champagne); font-weight: 600; font-size: 7.8px; direction: ltr; font-family: 'Poppins', sans-serif; letter-spacing: 1.4px; text-transform: uppercase; }

        ol.conditions { margin: 0; padding: 0; list-style: none; counter-reset: art; font-size: 10.4px; line-height: 1.5; color: #3b3340; }
        ol.conditions li { counter-increment: art; position: relative; padding-left: 7mm; margin-bottom: 1.5mm; text-align: justify; }
        ol.conditions li::before { content: counter(art); position: absolute; left: 0; top: .3mm; width: 4.6mm; height: 4.6mm; border-radius: 50%; background: var(--violet); color: #fff; font: 600 8.4px/4.6mm 'Poppins', sans-serif; text-align: center; }
        ol.conditions b { font-weight: 600; color: var(--aubergine); }
        .alerte { border-left: 2.5px solid var(--rouge); background: #fff1f2; padding: 1.8mm 3mm; font-size: 10.4px; line-height: 1.5; border-radius: 0 2mm 2mm 0; margin: 1mm 0 2.5mm; color: #3b3340; }
        .alerte b { color: var(--rouge); font-weight: 600; }

        .signatures { margin-top: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 4mm; }
        .fait { grid-column: span 2; text-align: right; font-size: 10px; color: var(--gris); margin-bottom: .3mm; }
        .fait b { color: var(--aubergine); }
        .sig { border: 1px dashed var(--champagne); border-radius: 2.5mm; height: 22mm; padding: 1.6mm 2.6mm; font-size: 8.6px; color: var(--gris); background: rgba(248, 245, 240, .6); }
        .sig b { display: block; color: var(--violet); font-weight: 600; font-size: 11px; }
        .pied { position: absolute; left: 11mm; right: 11mm; bottom: 2.6mm; display: flex; justify-content: space-between; font-size: 7.6px; color: #a59cab; letter-spacing: .3px; }
        /* ── Verso : extérieur du livret plié (dos à gauche | couverture à droite) ── */
        .verso { padding: 0; }
        .verso::before, .verso::after { display: none; }
        .verso .cadre { grid-template-columns: 1fr 1fr; }
        .dos { padding: 11mm 9mm 9mm 11mm; display: flex; flex-direction: column; gap: 3mm; background: var(--perle); position: relative; }
        .dos .titre-dos { font-weight: 700; font-size: 17px; color: var(--violet); display: flex; align-items: baseline; gap: 2mm; }
        .dos .titre-dos small { font-weight: 600; font-size: 8.4px; letter-spacing: 2.2px; text-transform: uppercase; color: var(--champagne); }
        .bloc { background: #fff; border: 1px solid var(--ivoire); border-radius: 2.5mm; padding: 2.4mm 3.2mm; display: flex; gap: 3mm; align-items: flex-start; }
        .bloc > i { flex-shrink: 0; width: 7.5mm; height: 7.5mm; border-radius: 50%; background: #f8f4fa; color: var(--violet); display: flex; align-items: center; justify-content: center; font-size: 13px; }
        .bloc .lbl { font-weight: 600; font-size: 7.8px; letter-spacing: 1.6px; text-transform: uppercase; color: var(--champagne); }
        .bloc .grand { font-weight: 600; font-size: 12.5px; color: var(--aubergine); line-height: 1.3; }
        .bloc .petit { font-size: 9.6px; color: var(--gris); line-height: 1.45; }
        .bloc .petit b { color: var(--aubergine); font-weight: 600; }
        .deux { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; }
        .paye { display: inline-block; white-space: nowrap; margin-top: .6mm; font-size: 9px; font-weight: 600; border-radius: 10mm; padding: .3mm 2.4mm; }
        .paye.ok { background: #ecfdf5; color: #047857; } .paye.du { background: #fff1f2; color: var(--rouge); }
        .bloc-espace { background: var(--aubergine); border: 0; color: #fff; align-items: center; }
        .bloc-espace .qr-grand { flex-shrink: 0; width: 30mm; height: 30mm; background: #fff; border-radius: 2mm; padding: 1.2mm; }
        .bloc-espace .qr-grand svg { width: 100%; height: 100%; display: block; }
        .bloc-espace .grand { color: #fff; }
        .bloc-espace .petit { color: #d9cfe0; }
        .bloc-espace .petit b { color: #fff; letter-spacing: 1.2px; }
        .dos .adresse-invit { margin-top: auto; background: #fff; }
        .rappels { list-style: none; margin: .6mm 0 0; padding: 0; font-size: 9.6px; color: var(--gris); line-height: 1.5; }
        .rappels li { display: flex; gap: 1.6mm; margin-top: .6mm; }
        .rappels li i { color: var(--champagne); }
        .rappels b { color: var(--aubergine); font-weight: 600; }
        .contact { font-size: 9px; color: var(--gris); text-align: center; line-height: 1.6; }
        .contact b { color: var(--violet); }

        .couverture { position: relative; overflow: hidden; background: radial-gradient(120% 90% at 50% 30%, #5b2e6d 0%, #4B1F5C 35%, #211527 100%); color: #fff;
            display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 16mm 14mm; }
        .couverture .liseré { position: absolute; inset: 6mm; border: .4mm solid rgba(195, 164, 119, .55); border-radius: 1.5mm; pointer-events: none; }
        .couverture .liseré::after { content: ''; position: absolute; inset: 1.4mm; border: .2mm solid rgba(195, 164, 119, .3); border-radius: 1mm; }
        .couverture .fond-q { position: absolute; right: -22mm; bottom: -30mm; height: 150mm; width: auto; max-width: none; opacity: .07; pointer-events: none; }
        .couverture .logo { height: 24mm; width: auto; }
        .couverture .marque { margin-top: 2.4mm; font-weight: 600; font-size: 10px; letter-spacing: 6px; text-transform: uppercase; color: var(--champagne); }
        .couverture .devise { margin-top: .8mm; font-size: 7.6px; letter-spacing: 2.4px; text-transform: uppercase; color: rgba(237, 229, 220, .6); }
        .couverture .filet { display: flex; align-items: center; gap: 3mm; margin: 9mm 0 6mm; color: var(--champagne); font-size: 9px; }
        .couverture .filet::before, .couverture .filet::after { content: ''; width: 22mm; height: .3mm; background: linear-gradient(90deg, transparent, var(--champagne)); }
        .couverture .filet::after { background: linear-gradient(90deg, var(--champagne), transparent); }
        .couverture .type { font-weight: 500; font-size: 9.6px; letter-spacing: 4px; text-transform: uppercase; color: var(--ivoire); }
        .couverture .noms { margin-top: 3mm; font-weight: 300; font-size: 30px; line-height: 1.15; color: #fff; }
        .couverture .noms .et { display: block; font-weight: 300; font-size: 20px; color: var(--champagne); margin: .6mm 0; }
        .couverture .date { margin-top: 6mm; font-weight: 500; font-size: 13px; color: var(--ivoire); }
        .couverture .heure { margin-top: 1mm; font-size: 10px; color: rgba(237, 229, 220, .75); letter-spacing: 1px; }
        .couverture .salle-c { margin-top: 5mm; border: .3mm solid var(--champagne); color: var(--champagne); font-weight: 600; font-size: 9.4px; letter-spacing: 3px; text-transform: uppercase; border-radius: 10mm; padding: 1.2mm 5mm; }
        .couverture .bas { position: absolute; left: 0; right: 0; bottom: 11mm; font-size: 8px; letter-spacing: 1.6px; text-transform: uppercase; color: rgba(237, 229, 220, .55); }
        .couverture .bas b { color: var(--champagne); font-weight: 600; letter-spacing: 1px; }
        .pli { position: absolute; top: 0; bottom: 0; left: 50%; border-left: .2mm dashed rgba(195, 164, 119, .5); z-index: 2; }

        @media print {
            /* Marge de page = 0 : le navigateur n'imprime pas sa date / son lien. La marge de sécurité est DANS la feuille. */
            @page { size: A4 landscape; margin: 0; }
            html, body { background: #fff; margin: 0; padding: 0; width: 297mm; }
            .barre { display: none !important; }
            .feuille { margin: 0; box-shadow: none; break-inside: avoid; break-after: page; }
            .feuille:last-of-type { break-after: auto; }
            .pli { display: none; }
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
    <button type="button" onclick="window.print()" class="qp-bouton"><i class="bi bi-printer"></i> Imprimer (A4 paysage, recto verso)</button>
    <p class="w-full text-xs text-gray-500"><i class="bi bi-info-circle"></i> Page 1 : le contrat · page 2 : la couverture. Imprimez en recto verso « retourner sur le bord court », puis pliez la feuille en deux (contrat à l'intérieur).</p>
    @if ($r->estAnnulee())
        <p class="w-full rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-800"><i class="bi bi-x-octagon"></i> Ce contrat est annulé.</p>
    @endif
</div>

<div class="feuille">
<div class="cadre">
    <img class="filigrane" src="{{ asset('images/qp_filigrane_vertical.png') }}" alt="">

    {{-- ═══════════ PARTIE 1 : les parties, l'événement, le prix ═══════════ --}}
    <section class="partie g">
        <div class="entete">
            <img src="{{ asset('images/logo.png') }}" alt="Queen Park">
            <div>
                <div class="titre">Contrat de location<br>de salle des fêtes</div>
                @if ($salle !== '')<div class="salle">{{ $salle }}</div>@endif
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
            <div class="case large maries-case"><div class="lbl">Les mariés</div><div class="val maries">{{ $vide($r->noms_maries, '-') }}</div></div>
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

        @if ($acces->isNotEmpty())
            <div class="espace">
                <span class="icone"><i class="bi bi-person-lock"></i></span>
                <div>
                    <div class="titre-espace">Votre espace client</div>
                    <div class="url">{{ preg_replace('#^https?://|/$#', '', $urlEspace) }}</div>
                    <div class="scan"><i class="bi bi-qr-code-scan"></i> Accès direct : QR code au dos</div>
                </div>
                <div class="codes">
                    @foreach ($acces as $a)
                        <div>Tél. {{ $a['compte']->telephoneLisible() }} · code <b>{{ $a['compte']->codeLisible() }}</b></div>
                    @endforeach
                </div>
            </div>
        @endif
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
<div class="pied"><span>{{ $societe['nom'] }} · {{ $societe['adresse'] }}</span><span>Contrat {{ $reference }}</span></div>
</div>

{{-- ═══════════ VERSO : dos (l'essentiel) | couverture ═══════════ --}}
<div class="feuille verso">
<div class="cadre">
    <section class="dos">
        <div class="titre-dos">L'essentiel <small>à garder sous la main</small></div>

        <div class="bloc">
            <i class="bi bi-calendar-heart"></i>
            <div>
                <div class="lbl">Le jour J</div>
                <div class="grand">{{ $dateLongue }}</div>
                <div class="petit">{{ $typeEvenement }} de <b>{{ $debut }}</b> à <b>{{ $fin }}</b>@if ($accueil) · accueil et état des lieux à <b>{{ $accueil }}</b>@endif</div>
            </div>
        </div>

        <div class="deux">
            <div class="bloc">
                <i class="bi bi-stars"></i>
                <div>
                    <div class="lbl">La salle</div>
                    <div class="grand">{{ $salle }}</div>
                    <div class="petit">{{ (int) $r->nombre_invites ?: '-' }} invités · {{ $serviceSalle }}</div>
                </div>
            </div>
            <div class="bloc">
                <i class="bi bi-wallet2"></i>
                <div>
                    <div class="lbl">Paiement</div>
                    <div class="grand">{{ $m($r->prix_total) }} DT</div>
                    <div class="petit">Avance : {{ $m($r->avance) }} DT</div>
                    @if ($reste > 0)
                        <span class="paye du">Reste {{ $m($reste) }} DT</span>
                        <div class="petit">à régler avant le <b>{{ $dateLimite->format('d/m/Y') }}</b></div>
                    @else
                        <span class="paye ok"><i class="bi bi-check2"></i> Entièrement payé</span>
                    @endif
                </div>
            </div>
        </div>

        @if ($acces->isNotEmpty())
            <div class="bloc bloc-espace">
                <div class="qr-grand" data-qr="{{ $acces->first()['compte']->lienDirect() }}" role="img" aria-label="QR code d'accès à l'espace client"></div>
                <div>
                    <div class="lbl">Votre espace client</div>
                    <div class="grand">Scannez avec l'appareil photo</div>
                    <div class="petit">Contrat, paiements, messages, préparation de votre soirée, invitations… sans taper de code.</div>
                    <div class="petit" style="margin-top: 1.2mm">{{ preg_replace('#^https?://|/$#', '', $urlEspace) }}<br>
                        @foreach ($acces as $a)Tél. {{ $a['compte']->telephoneLisible() }} · code <b>{{ $a['compte']->codeLisible() }}</b>@if (! $loop->last)<br>@endif @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="bloc">
            <i class="bi bi-bookmark-check"></i>
            <div>
                <div class="lbl">À ne pas oublier</div>
                <ul class="rappels">
                    @if ($reste > 0)<li><i class="bi bi-dot"></i><span>Payer le reste, <b>{{ $m($reste) }} DT</b>, avant le <b>{{ $dateLimite->format('d/m/Y') }}</b> (espèces ou carte bancaire).</span></li>@endif
                    <li><i class="bi bi-dot"></i><span>Apporter l'<b>autorisation du poste de police de Mornag</b>.</span></li>
                    <li><i class="bi bi-dot"></i><span>Arriver <b>1 h avant</b>@if ($accueil) (<b>{{ $accueil }}</b>)@endif pour l'état des lieux, et rester 20 min après la fin.</span></li>
                    <li><i class="bi bi-dot"></i><span>Alcool et cigarettes interdits à l'intérieur de la salle.</span></li>
                </ul>
            </div>
        </div>

        <div class="adresse-invit">
            <small>Adresse à mentionner sur vos invitations</small>
            فضاء <b><bdi>{{ $salle }}</bdi></b> - بوجردقة طريق مرناق - <bdi>Queen Park Tunisie</bdi>
        </div>
        <div class="contact">
            <b>{{ $societe['nom'] }}</b> · {{ $societe['adresse'] }}<br>
            Tél. {{ implode(' / ', $societe['telephones']) }} · {{ $societe['email'] }}
        </div>
    </section>

    <section class="couverture">
        <span class="liseré"></span>
        <img class="fond-q" src="{{ asset('images/q-menu.png') }}" alt="">
        <img class="logo" src="{{ asset('images/q-menu.png') }}" alt="Queen Park">
        <div class="marque">Queen Park</div>
        <div class="devise">On donne du style à votre page</div>
        <div class="filet">♛</div>
        <div class="type">{{ $typeEvenement }}</div>
        <div class="noms">
            @if (count($maries) === 2)
                {{ $maries[0] }}<span class="et">&</span>{{ $maries[1] }}
            @else
                {{ $vide($r->noms_maries, $locataire) }}
            @endif
        </div>
        <div class="date">{{ $dateLongue }}</div>
        @if ($debut !== '')<div class="heure">{{ $debut }} – {{ $fin }}</div>@endif
        @if ($salle !== '')<div class="salle-c">{{ $salle }}</div>@endif
        <div class="bas">Contrat de location · <b>{{ $reference }}</b></div>
    </section>
</div>
<span class="pli" aria-hidden="true"></span>
</div>

@if ($imprimer)
    <script>
        // Bouton « Imprimer le contrat » : la fenêtre d'impression s'ouvre dès que les polices sont prêtes.
        window.addEventListener('load', () => (document.fonts ? document.fonts.ready : Promise.resolve()).then(() => setTimeout(() => window.print(), 300)));
    </script>
@endif
</body>
</html>
