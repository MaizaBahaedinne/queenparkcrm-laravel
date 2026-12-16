{{-- Carte d'invitation publique (modèle « invitation_modele.html »), remplie à partir du contrat. --}}
@php
    $c = $invitation->reservation;
    $noms = $invitation->prenom_1.($invitation->prenom_2 !== '' ? ' & '.$invitation->prenom_2 : '');
    $salle = $carte['salle'] ? 'Salle '.$carte['salle'].' — Queen Park' : 'Queen Park';
    $resume = $carte['jour_semaine'].' '.$carte['jour'].' '.$carte['mois_annee'].' · '.($carte['salle'] ? 'Salle '.$carte['salle'].' · ' : '').'Queen Park';
    $agenda = 'https://calendar.google.com/calendar/render?'.http_build_query(['action' => 'TEMPLATE', 'text' => 'Mariage '.$noms,
        'dates' => $carte['debut']->format('Ymd\THis').'/'.$carte['fin']->format('Ymd\THis'), 'location' => 'Queen Park, Boujardga, Ben Arous']);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $invite !== '' ? $invite.' — ' : '' }}{{ $noms }} — Invitation au mariage</title>
<meta name="description" content="Nous avons la joie de vous inviter à notre mariage, le {{ mb_strtolower($carte['jour_semaine']) }} {{ $carte['jour'] }} {{ mb_strtolower($carte['mois_annee']) }} à Queen Park.">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $noms }} — Invitation au mariage">
<meta property="og:description" content="{{ $resume }}">
<meta property="og:image" content="{{ asset('images/logo.png') }}">
<meta property="og:url" content="{{ $invitation->lien() }}">
<link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Great+Vibes&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --violet: #4b1f5c; --violet-fonce: #2e1239; --violet-clair: #efe6f3;
        --or: #b08d3c; --or-clair: #e6d3a3; --creme: #fffcf6; --encre: #2a2230; --gris: #776f7d;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
        min-height: 100vh; font-family: 'Montserrat', sans-serif; color: var(--encre);
        background: radial-gradient(circle at 20% 10%, #6a2d80 0%, transparent 45%),
                    radial-gradient(circle at 85% 90%, #6a2d80 0%, transparent 40%), var(--violet-fonce);
        display: flex; justify-content: center; align-items: flex-start; padding: 28px 14px 40px;
    }
    #ouvrir { position: absolute; opacity: 0; pointer-events: none; }

    /* ══════════ Enveloppe (écran d'accueil) ══════════ */
    .enveloppe {
        position: fixed; inset: 0; z-index: 10; cursor: pointer;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 26px;
        background: inherit; transition: opacity .9s ease .7s, visibility 0s linear 1.6s;
    }
    .env { position: relative; width: min(84vw, 380px); aspect-ratio: 1.45; perspective: 900px; }
    .env .fond { position: absolute; inset: 0; background: #f6eedd; border-radius: 6px; box-shadow: 0 25px 60px rgba(0,0,0,.45); }
    .env .poche { position: absolute; inset: 0; border-radius: 6px; z-index: 3;
        background: linear-gradient(to top right, #efe3c9 50%, transparent 50.5%) left / 50.5% 100% no-repeat,
                    linear-gradient(to top left, #efe3c9 50%, transparent 50.5%) right / 50.5% 100% no-repeat; }
    .env .rabat { position: absolute; left: 0; right: 0; top: 0; height: 58%; z-index: 4; transform-origin: top;
        background: #e9dbbd; clip-path: polygon(0 0, 100% 0, 50% 100%); transition: transform .8s ease; }
    .env .cachet {
        position: absolute; left: 50%; top: 58%; z-index: 5; transform: translate(-50%, -50%);
        width: 74px; height: 74px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        background: radial-gradient(circle at 35% 30%, #7d3a96, var(--violet) 60%, #34113f);
        box-shadow: 0 4px 10px rgba(0,0,0,.35), inset 0 0 0 4px rgba(255,255,255,.08);
        font: 30px 'Great Vibes', cursive; color: var(--or-clair); transition: opacity .3s;
    }
    .env .lettre { position: absolute; left: 7%; right: 7%; top: 10%; bottom: 8%; z-index: 2; background: var(--creme);
        border-radius: 4px; transition: transform .8s ease .45s; }
    .enveloppe .appel { color: var(--or-clair); text-align: center; font: 500 13px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; animation: pulse 2s infinite; }
    .enveloppe .appel b { display: block; font: 26px 'Great Vibes', cursive; letter-spacing: 0; text-transform: none; color: #fff; margin-bottom: 6px; }
    @keyframes pulse { 50% { opacity: .55; } }

    #ouvrir:checked ~ .enveloppe { opacity: 0; visibility: hidden; pointer-events: none; }
    #ouvrir:checked ~ .enveloppe .rabat { transform: rotateX(180deg); z-index: 1; }
    #ouvrir:checked ~ .enveloppe .cachet { opacity: 0; }
    #ouvrir:checked ~ .enveloppe .lettre { transform: translateY(-45%); }
    #ouvrir:checked ~ .carte { animation: apparait 1.1s ease 1.1s both; }
    .carte { opacity: 0; }
    @keyframes apparait { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: none; } }
    /* ✨ À l'ouverture : les prénoms, puis la date, puis le logo */
    .noms .n1, .noms .n2, .noms i, .date .jour { display: inline-block; }
    #ouvrir:checked ~ .carte .noms .n1 { animation: nomGauche 1.2s cubic-bezier(.2,.8,.2,1) 1.9s both; }
    #ouvrir:checked ~ .carte .noms i   { animation: pop .8s cubic-bezier(.3,1.6,.5,1) 2.6s both; }
    #ouvrir:checked ~ .carte .noms .n2 { animation: nomDroite 1.2s cubic-bezier(.2,.8,.2,1) 2.8s both; }
    #ouvrir:checked ~ .carte .arabe    { animation: monte .9s ease 3.6s both; }
    #ouvrir:checked ~ .carte .date .cote { animation: trait .9s ease 4.0s both; }
    #ouvrir:checked ~ .carte .date .jour { animation: pop 1s cubic-bezier(.3,1.6,.5,1) 4.2s both; }
    #ouvrir:checked ~ .carte .date-ar, #ouvrir:checked ~ .carte .heure, #ouvrir:checked ~ .carte .repas { animation: monte .9s ease 4.7s both; }
    #ouvrir:checked ~ .carte .logo-qp  { animation: logoArrive 1.2s cubic-bezier(.2,.8,.2,1) 5.1s both, flotte 4s ease-in-out 6.3s infinite; }
    @keyframes nomGauche { from { opacity: 0; transform: translateX(-60px); filter: blur(8px); } to { opacity: 1; transform: none; filter: none; } }
    @keyframes nomDroite { from { opacity: 0; transform: translateX(60px); filter: blur(8px); } to { opacity: 1; transform: none; filter: none; } }
    @keyframes pop { from { opacity: 0; transform: scale(.2); } to { opacity: 1; transform: none; } }
    @keyframes monte { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    @keyframes trait { from { opacity: 0; clip-path: inset(0 50%); } to { opacity: 1; clip-path: inset(0 0); } }
    @keyframes logoArrive { from { opacity: 0; transform: translateY(20px) scale(.85); } to { opacity: 1; transform: none; } }
    @keyframes flotte { 50% { transform: translateY(-5px); } }
    @media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } .carte { opacity: 1; } }

    /* ══════════ Carte d'invitation ══════════ */
    .carte {
        position: relative; width: 100%; max-width: 620px; background: var(--creme); border-radius: 18px;
        padding: 50px 44px 38px; text-align: center; box-shadow: 0 30px 70px rgba(0,0,0,.45); overflow: hidden;
    }
    .carte::before { content: ''; position: absolute; inset: 10px; border: 1px solid var(--or); border-radius: 12px; pointer-events: none; }
    .carte::after { content: ''; position: absolute; inset: 14px; border: .5px solid var(--or-clair); border-radius: 10px; pointer-events: none; }

    .bismillah { font: 700 19px 'Amiri', serif; color: var(--violet); direction: rtl; }
    .monogramme { position: relative; width: 110px; height: 110px; margin: 18px auto 0; border-radius: 50%; border: 1.5px solid var(--or);
        display: flex; align-items: center; justify-content: center; font: 40px 'Great Vibes', cursive; color: var(--violet);
        box-shadow: 0 0 0 5px var(--creme), 0 0 0 6px var(--or-clair); overflow: hidden; }
    /* 📷 photo par-dessus les initiales : sans photo (ou photo introuvable) → les initiales restent visibles */
    .monogramme::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--photo, none) center / cover no-repeat; }
    .bonjour { margin-top: 22px; font: italic 500 19px 'Cormorant Garamond', serif; color: var(--gris); }
    .bonjour span { color: var(--violet); font-weight: 700; font-style: normal; }
    .intro { margin-top: 10px; font: 500 13.5px/1.75 'Montserrat'; color: var(--gris); }
    .noms { margin: 16px 0 4px; font: 58px/1.05 'Great Vibes', cursive; color: var(--violet); }
    .noms i { display: block; font: italic 600 22px 'Cormorant Garamond', serif; color: var(--or); margin: 2px 0; }
    .arabe { font: 400 20px/1.7 'Amiri', serif; color: var(--encre); direction: rtl; margin-top: 8px; }
    .orne { display: flex; align-items: center; gap: 10px; margin: 22px auto; width: 70%; color: var(--or); font-size: 10px; }
    .orne::before, .orne::after { content: ''; flex: 1; height: 1px; background: linear-gradient(90deg, transparent, var(--or)); }
    .orne::after { background: linear-gradient(90deg, var(--or), transparent); }

    .date { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 12px; }
    .date .cote { font: 600 12px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--violet);
        border-top: 1px solid var(--or); border-bottom: 1px solid var(--or); padding: 8px 0; }
    .date .jour { font: 700 64px/1 'Cormorant Garamond', serif; color: var(--violet); }
    .date-ar { margin-top: 8px; font: 400 17px 'Amiri', serif; direction: rtl; color: var(--gris); }
    .heure { margin-top: 10px; font: 600 14px 'Montserrat'; letter-spacing: 2px; color: var(--encre); }
    /* 🍽️ heure du dîner (contrat avec option cuisine ou table) */
    .repas { display: inline-flex; align-items: center; gap: 8px; margin-top: 10px; padding: 7px 16px; border-radius: 30px;
        border: 1px solid var(--or-clair); background: #fff; font: 600 12.5px 'Montserrat'; letter-spacing: 1.5px; color: var(--violet); }
    .repas svg { width: 15px; height: 15px; fill: var(--or); }
    .repas span { font: 400 15px 'Amiri', serif; letter-spacing: 0; color: var(--gris); }
    .repas[hidden] { display: none; }

    /* logo Queen Park : un clic ouvre le site */
    .logo-qp { display: block; width: 150px; margin: 22px auto 0; text-decoration: none; transition: filter .2s; }
    .logo-qp img { display: block; width: 100%; height: auto; }
    .logo-qp:hover { filter: drop-shadow(0 6px 12px rgba(176,141,60,.35)); }
    .logo-qp small { display: block; margin-top: 4px; font: 600 9px 'Montserrat'; letter-spacing: 2.5px; text-transform: uppercase; color: var(--or); }
    .lieu { margin-top: 20px; padding: 18px; border-radius: 14px; background: var(--violet-clair); }
    .lieu small { display: block; font: 600 10.5px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--or); }
    .lieu b { display: block; margin-top: 6px; font: 700 24px 'Cormorant Garamond', serif; color: var(--violet); }
    .lieu p { margin-top: 4px; font: 500 12.5px/1.6 'Montserrat'; color: var(--gris); }

    .boutons { display: grid; gap: 10px; margin-top: 18px; }
    .btn { display: flex; align-items: center; justify-content: center; gap: 9px; padding: 13px 16px; border-radius: 40px;
        font: 600 13.5px 'Montserrat'; letter-spacing: .5px; text-decoration: none; transition: transform .15s, box-shadow .15s; }
    .btn:hover { transform: translateY(-2px); box-shadow: 0 8px 18px rgba(75,31,92,.25); }
    .btn svg { width: 18px; height: 18px; fill: currentColor; flex: none; }
    .btn.plein { background: var(--violet); color: #fff; }
    .btn.contour { border: 1.5px solid var(--violet); color: var(--violet); }

    .rebours { display: none; margin-top: 26px; }
    .rebours.actif { display: block; }
    .rebours small { font: 600 10.5px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--or); }
    .rebours .cases { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-top: 10px; }
    .rebours .cases div { border: 1px solid var(--or-clair); border-radius: 10px; padding: 10px 0 8px; background: #fff; }
    .rebours .cases b { display: block; font: 700 26px 'Cormorant Garamond', serif; color: var(--violet); }
    .rebours .cases span { font: 500 10px 'Montserrat'; letter-spacing: 1px; text-transform: uppercase; color: var(--gris); }

    /* 📋 Programme de la soirée */
    .section-titre { margin-top: 30px; font: 600 10.5px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--or); }
    .section-titre b { display: block; margin-top: 4px; font: 700 24px 'Cormorant Garamond', serif; letter-spacing: 0; text-transform: none; color: var(--violet); }
    .programme { list-style: none; margin: 16px auto 0; max-width: 400px; text-align: left; position: relative; }
    .programme::before { content: ''; position: absolute; left: 62px; top: 8px; bottom: 8px; width: 1px; background: linear-gradient(var(--or-clair), var(--or), var(--or-clair)); }
    .programme li { display: grid; grid-template-columns: 50px 24px 1fr; align-items: start; gap: 0; padding: 7px 0; }
    .programme li[hidden] { display: none; }
    .programme time { font: 700 13px 'Montserrat'; color: var(--violet); padding-top: 2px; }
    .programme .point { width: 11px; height: 11px; margin: 4px 0 0 7px; border-radius: 50%; background: var(--creme); border: 2px solid var(--or); position: relative; z-index: 1; }
    .programme b { display: block; font: 700 14px 'Montserrat'; color: var(--encre); }
    .programme span { display: block; font: 400 15px 'Amiri', serif; color: var(--gris); direction: rtl; text-align: left; }

    /* 🌤️ Météo du jour J (chargée par le petit script, cachée sinon) */
    .meteo { display: none; margin-top: 26px; padding: 16px 18px; border-radius: 14px; border: 1px solid var(--or-clair); background: #fff; }
    .meteo.actif { display: block; }
    .meteo small { display: block; font: 600 10.5px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--or); }
    .meteo .ligne { display: flex; align-items: center; justify-content: center; gap: 16px; margin-top: 10px; }
    .meteo .icone { font-size: 46px; line-height: 1; }
    .meteo .infos { text-align: left; }
    .meteo .infos b { display: block; font: 700 17px 'Montserrat'; color: var(--violet); }
    .meteo .infos span { display: block; font: 500 12.5px/1.6 'Montserrat'; color: var(--gris); }
    .meteo p { margin-top: 10px; font: italic 500 13.5px 'Cormorant Garamond', serif; color: var(--gris); }
    .merci { margin-top: 28px; font: 400 18px 'Amiri', serif; direction: rtl; color: var(--violet); }
    .merci em { display: block; direction: ltr; font: italic 500 16px 'Cormorant Garamond', serif; color: var(--gris); }
    .signature { margin-top: 26px; font: 600 9.5px 'Montserrat'; letter-spacing: 3px; text-transform: uppercase; color: var(--gris); opacity: .8; }
    .signature b { color: var(--violet); }

    @media (min-width: 640px) { .noms { font-size: 68px; } .intro { font-size: 14.5px; } .boutons { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 480px) { .carte { padding: 44px 24px 32px; } }
    @media (max-width: 380px) { .carte { padding: 40px 18px 30px; } .noms { font-size: 48px; } .date .jour { font-size: 54px; } }
    @media print { body { background: none; padding: 0; } .enveloppe, .boutons, .rebours { display: none !important; } .carte { opacity: 1 !important; box-shadow: none; } }
</style>
</head>
<body>

<input type="checkbox" id="ouvrir">

<label class="enveloppe" for="ouvrir" aria-label="Ouvrir l'invitation">
    <div class="env">
        <div class="fond"></div>
        <div class="lettre"></div>
        <div class="poche"></div>
        <div class="rabat"></div>
        <div class="cachet">{{ $invitation->initiales() }}</div>
    </div>
    <div class="appel"><b>{{ $invite !== '' ? $invite.', vous êtes invité(e)' : 'Vous êtes invité(e)' }}</b>Touchez pour ouvrir</div>
</label>

<main class="carte">
    <div class="bismillah">بسم الله الرحمن الرحيم</div>
    <div class="monogramme" style="--photo: none">{{ $invitation->initiales() }}</div>

    <p class="bonjour">Cher(e) <span id="invite">{{ $invite !== '' ? $invite : 'ami(e)' }}</span>,</p>
    <p class="intro">C'est avec une immense joie que nous vous invitons<br>à célébrer notre mariage</p>

    <h1 class="noms"><span class="n1">{{ $invitation->prenom_1 }}</span>@if ($invitation->prenom_2 !== '') <i>&amp;</i> <span class="n2">{{ $invitation->prenom_2 }}</span>@endif</h1>
    <p class="arabe">يسعدنا ويشرّفنا حضوركم حفل زفافنا</p>

    <div class="orne">◆</div>

    <div class="date">
        <div class="cote">{{ $carte['jour_semaine'] }}</div>
        <div class="jour">{{ $carte['jour'] }}</div>
        <div class="cote">{{ $carte['mois_annee'] }}</div>
    </div>
    <div class="date-ar">{{ $carte['date_ar'] }}</div>
    <div class="heure">À PARTIR DE {{ $carte['debut']->format('H\hi') }}</div>
    @if ($carte['diner'])
        <div class="repas">
            <svg viewBox="0 0 16 16"><path d="M3.5 0a.5.5 0 0 1 .5.5V4h1V.5a.5.5 0 0 1 1 0V4h1V.5a.5.5 0 0 1 1 0v4A2.5 2.5 0 0 1 6 6.95V15a1 1 0 0 1-2 0V6.95A2.5 2.5 0 0 1 2 4.5v-4a.5.5 0 0 1 .5-.5h1ZM12 0c1.1 0 2 1.8 2 4.5 0 1.9-.6 3.1-1.5 3.6V15a1 1 0 0 1-2 0V1a1 1 0 0 1 1-1h.5Z"/></svg>
            DÎNER À {{ mb_strtoupper($carte['diner']) }} <span>· العشاء</span>
        </div>
    @endif

    <a class="logo-qp" href="https://www.queenpark.tn/fr" target="_blank" rel="noopener" title="Visiter le site Queen Park">
        <img src="{{ asset('images/logo.png') }}" alt="Queen Park">
        <small>Visitez notre site</small>
    </a>

    <div class="lieu">
        <small>Le lieu · المكان</small>
        <b>{{ $salle }}</b>
        <p>MC34 Route Mornag, Boujardga<br>Ben Arous 2090</p>
    </div>

    <div class="boutons">
        <a class="btn plein" href="https://www.google.com/maps/search/?api=1&amp;query=Queen%20Park%20Boujardga%20Ben%20Arous" target="_blank" rel="noopener">
            <svg viewBox="0 0 16 16"><path d="M8 0a5.53 5.53 0 0 0-5.5 5.55C2.5 9.7 8 16 8 16s5.5-6.3 5.5-10.45A5.53 5.53 0 0 0 8 0Zm0 8a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5Z"/></svg>
            Voir l'itinéraire
        </a>
        <a class="btn contour" href="{{ $agenda }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 16 16"><path d="M4 .5a.5.5 0 0 1 1 0V1h6V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5ZM2 5v9a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V5H2Z"/></svg>
            Ajouter à mon agenda
        </a>
    </div>

    <div class="section-titre">Le déroulement · برنامج الحفل<b>Programme de la soirée</b></div>
    <ol class="programme">
        @foreach ($carte['programme'] as [$heure, $fr, $ar])
            <li><time>{{ $heure }}</time><i class="point"></i><div><b>{{ $fr }}</b><span>{{ $ar }}</span></div></li>
        @endforeach
    </ol>

    <div class="meteo" id="meteo">
        <small>Le temps ce jour-là · الطقس يوم الحفل</small>
        <div class="ligne">
            <div class="icone" id="meteo-icone"></div>
            <div class="infos"><b id="meteo-texte"></b><span id="meteo-temp"></span><span id="meteo-soir"></span></div>
        </div>
        <p id="meteo-note"></p>
    </div>

    <div class="rebours" id="rebours" data-date="{{ $carte['debut']->format('Y-m-d\TH:i:s') }}">
        <small>Plus que · باقي</small>
        <div class="cases">
            <div><b id="rj">0</b><span>Jours</span></div>
            <div><b id="rh">0</b><span>Heures</span></div>
            <div><b id="rm">0</b><span>Min</span></div>
            <div><b id="rs">0</b><span>Sec</span></div>
        </div>
    </div>

    <p class="merci">حضوركم يزيد فرحتنا فرحة<em>Votre présence sera notre plus beau cadeau</em></p>
    <p class="signature">Salle des fêtes <b>Queen Park</b></p>
</main>

<script>
    // 👤 Nom de l'invité (?invite=…) : déjà mis par le serveur
    (function () {
        var nom = new URLSearchParams(location.search).get('invite');
        if (nom) {
            nom = nom.trim().slice(0, 60);
            if (nom) { document.getElementById('invite').textContent = nom; }
        }
        // ⏳ Compte à rebours
        var bloc = document.getElementById('rebours');
        var fin = new Date(bloc.dataset.date).getTime();
        if (isNaN(fin) || fin <= Date.now()) return;
        bloc.classList.add('actif');
        function maj() {
            var d = Math.max(0, fin - Date.now()) / 1000;
            document.getElementById('rj').textContent = Math.floor(d / 86400);
            document.getElementById('rh').textContent = Math.floor(d % 86400 / 3600);
            document.getElementById('rm').textContent = Math.floor(d % 3600 / 60);
            document.getElementById('rs').textContent = Math.floor(d % 60);
        }
        maj(); setInterval(maj, 1000);
    })();
</script>
<script>
    // 🌤️ Météo du jour J à Queen Park (Ben Arous) — service gratuit Open-Meteo, sans clé.
    //    · fête dans 15 jours ou moins → prévisions du jour
    //    · fête plus loin → le temps qu'il a fait à la même date l'an dernier (les prévisions arrivent 15 jours avant)
    (function () {
        var bloc = document.getElementById('meteo'), dateFete = document.getElementById('rebours').dataset.date || '';
        var debut = new Date(dateFete), jour = dateFete.slice(0, 10), heure = parseInt(dateFete.slice(11, 13), 10);
        if (!window.fetch || isNaN(debut.getTime()) || !/^\d{4}-\d{2}-\d{2}$/.test(jour)) return;
        var resteJours = (new Date(jour + 'T23:59:59').getTime() - Date.now()) / 86400000;
        if (resteJours < 0) return; // fête passée
        var prevision = resteJours <= 15;
        var jourApi = jour;
        if (!prevision) { var a = parseInt(jour.slice(0, 4), 10) - 1; jourApi = a + jour.slice(4); if (jourApi.slice(5) === '02-29') jourApi = a + '-02-28'; }
        var url = (prevision ? 'https://api.open-meteo.com/v1/forecast' : 'https://archive-api.open-meteo.com/v1/archive')
            + '?latitude=36.70&longitude=10.25&timezone=Africa%2FTunis&start_date=' + jourApi + '&end_date=' + jourApi
            + '&daily=weather_code,temperature_2m_max,temperature_2m_min' + (prevision ? ',precipitation_probability_max' : '')
            + '&hourly=temperature_2m';
        function decrire(c) {
            if (c === 0) return ['☀️', 'Ciel dégagé'];
            if (c <= 2) return ['🌤️', 'Peu nuageux'];
            if (c === 3) return ['☁️', 'Couvert'];
            if (c === 45 || c === 48) return ['🌫️', 'Brouillard'];
            if (c >= 51 && c <= 57) return ['🌦️', 'Bruine'];
            if (c >= 61 && c <= 67) return ['🌧️', 'Pluie'];
            if (c >= 71 && c <= 77) return ['❄️', 'Neige'];
            if (c >= 80 && c <= 82) return ['🌦️', 'Averses'];
            if (c >= 95) return ['⛈️', 'Orage'];
            return ['🌡️', 'Météo'];
        }
        fetch(url).then(function (r) { return r.ok ? r.json() : Promise.reject(); }).then(function (m) {
            var d = m.daily; if (!d || !d.weather_code || d.weather_code[0] == null) return;
            var t = decrire(d.weather_code[0]);
            document.getElementById('meteo-icone').textContent = t[0];
            document.getElementById('meteo-texte').textContent = t[1];
            var temp = 'Max ' + Math.round(d.temperature_2m_max[0]) + '° · Min ' + Math.round(d.temperature_2m_min[0]) + '°';
            if (prevision && d.precipitation_probability_max && d.precipitation_probability_max[0] != null) temp += ' · Pluie ' + d.precipitation_probability_max[0] + '%';
            document.getElementById('meteo-temp').textContent = temp;
            var h = m.hourly && m.hourly.temperature_2m;
            if (h && !isNaN(heure) && h[heure] != null) document.getElementById('meteo-soir').textContent = 'Vers ' + heure + 'h : ' + Math.round(h[heure]) + '°';
            document.getElementById('meteo-note').textContent = prevision
                ? 'Prévisions pour Ben Arous, mises à jour chaque jour.'
                : 'Le temps à la même date l\'an dernier. Les prévisions s\'afficheront 15 jours avant la fête.';
            bloc.classList.add('actif');
        }).catch(function () { /* pas de connexion : le bloc reste caché */ });
    })();
</script>
</body>
</html>
