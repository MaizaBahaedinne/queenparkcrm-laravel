@php
    use Illuminate\Support\Carbon;
    $visages = [1 => ['😡', 'Très mauvais'], 2 => ['😕', 'Mauvais'], 3 => ['😐', 'Moyen'], 4 => ['🙂', 'Bien'], 5 => ['😍', 'Excellent']];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Écran TV — Queen Park</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css'])
    {{--
        Écran TV de la salle (ancien diaporama.php) : une évaluation toutes les 8 secondes, en fondu.
        La page se recharge toute seule toutes les 10 minutes pour prendre les nouvelles photos choisies.
    --}}
    <style>
        html, body { height: 100%; overflow: hidden; }
        body { background: #fff; color: #2c2236; }
        .tv-fond { position: fixed; inset: -15%; z-index: -1; background: radial-gradient(circle at center, #fff 0%, #f6eefa 60%, #fbf4e4 100%); animation: tv-fond 20s ease-in-out infinite alternate; }
        @keyframes tv-fond { to { transform: scale(1.12) rotate(1deg) translate(-30px, 20px); } }
        .tv-logo { animation: tv-flotte 4s ease-in-out infinite alternate; filter: drop-shadow(0 8px 15px rgb(75 31 92 / .25)); }
        @keyframes tv-flotte { to { transform: translateY(10px) scale(1.03); } }

        .tv-diapo { position: absolute; inset: 0; opacity: 0; visibility: hidden; transition: opacity 1.2s ease, visibility 1.2s; }
        .tv-diapo.active { opacity: 1; visibility: visible; }
        .tv-diapo .entre { opacity: 0; }
        .tv-diapo.active .entre { animation: tv-monte 1s cubic-bezier(.25, 1, .5, 1) forwards; }
        .tv-diapo.active .entre-photo { animation: tv-zoom 1.2s cubic-bezier(.25, 1, .5, 1) forwards; }
        .tv-diapo.active .d1 { animation-delay: .15s; } .tv-diapo.active .d2 { animation-delay: .3s; } .tv-diapo.active .d3 { animation-delay: .45s; } .tv-diapo.active .d4 { animation-delay: .6s; }
        @keyframes tv-monte { from { opacity: 0; transform: translateY(50px); } to { opacity: 1; transform: none; } }
        @keyframes tv-zoom { from { opacity: 0; transform: scale(.8) translateX(-50px); } to { opacity: 1; transform: none; } }

        .tv-cercle { width: min(62vh, 40vw); aspect-ratio: 1; border-radius: 9999px; padding: 8px; background: conic-gradient(from 0deg, #d4af37, #4b1f5c, #d4af37, #4b1f5c, #d4af37);
            animation: tv-ondule 7s ease-in-out infinite alternate; }
        .tv-cercle img { width: 100%; height: 100%; border-radius: 9999px; object-fit: cover; border: 6px solid #fff; animation: tv-respire 12s ease-in-out infinite alternate; backface-visibility: hidden; }
        @keyframes tv-ondule { from { transform: translateY(0) rotate(-1deg); box-shadow: 0 15px 30px rgb(75 31 92 / .15); } to { transform: translateY(-15px) rotate(1deg); box-shadow: 0 30px 60px rgb(75 31 92 / .28); } }
        @keyframes tv-respire { to { transform: scale(1.04); } }

        .tv-noms { font-family: 'Playfair Display', Georgia, 'Times New Roman', serif; }
        .tv-citation::before { content: '\201C'; position: absolute; top: -.35em; left: .2em; font: 6rem/1 Georgia, serif; color: rgb(212 175 55 / .35); }
        .tv-flotte-1 { animation: tv-texte 6s ease-in-out infinite alternate; } .tv-flotte-2 { animation: tv-texte 5s ease-in-out 1s infinite alternate; }
        .tv-flotte-3 { animation: tv-texte 7s ease-in-out 2s infinite alternate; }
        @keyframes tv-texte { to { transform: translateY(-8px); } }
        .tv-visage { animation: tv-pulse 2s ease-in-out infinite alternate; }
        @keyframes tv-pulse { to { transform: scale(1.08); } }

        .tv-barre { animation: tv-barre 8s linear forwards; }
        @keyframes tv-barre { from { width: 0; } to { width: 100%; } }
        .tv-commandes { transition: opacity .4s; }
        body.calme .tv-commandes { opacity: 0; pointer-events: none; }
        body.calme { cursor: none; }
        @media (prefers-reduced-motion: reduce) { *, *::before { animation: none !important; } .tv-diapo .entre { opacity: 1; } }
    </style>
</head>
<body>
    <div class="tv-fond" aria-hidden="true"></div>

    <img src="{{ asset('images/logo.png') }}" alt="Queen Park" class="tv-logo absolute top-6 left-1/2 z-20 h-24 -translate-x-1/2 xl:h-28" onerror="this.remove()">

    <div class="tv-commandes absolute top-5 right-5 z-30 flex gap-2">
        <button type="button" id="tv-plein-ecran" class="rounded-full border border-[#d4af37] bg-white px-5 py-2.5 font-semibold text-[#4b1f5c] shadow-lg transition hover:bg-[#4b1f5c] hover:text-white"><i class="bi bi-arrows-fullscreen me-1"></i> Plein écran</button>
        <button type="button" onclick="window.close(); history.length > 1 && history.back()" class="rounded-full border border-[#d4af37] bg-white px-5 py-2.5 font-semibold text-[#4b1f5c] shadow-lg transition hover:bg-[#4b1f5c] hover:text-white"><i class="bi bi-x-lg me-1"></i> Fermer</button>
    </div>

    @if ($evaluations->isEmpty())
        <div class="flex h-full flex-col items-center justify-center px-6 text-center text-slate-500">
            <i class="bi bi-tv mb-5 text-8xl text-[#d4af37]"></i>
            <h1 class="text-3xl font-semibold text-[#4b1f5c]">En attente d'affichage…</h1>
            <p class="mt-2 text-lg">Choisissez les photos à montrer depuis la page « Satisfaction » (bouton « Montrer sur l'écran »).</p>
        </div>
    @else
        <main id="tv-diapos" class="relative h-full" aria-live="polite">
            @foreach ($evaluations as $i => $e)
                @php
                    $noms = $e->noms_maries ?: (trim($e->prenom_client.' '.$e->nom_client) ?: 'Nos mariés');
                    $notes = [['Note salle', 'bi-houses-fill', (int) $e->note_salle], ['Note service', 'bi-person-hearts', (int) $e->note_service]];
                @endphp
                <section @class(['tv-diapo flex items-center justify-between gap-[5vw] px-[7vw] pt-[8vh]', 'active' => $i === 0])>
                    <div class="entre entre-photo shrink-0">
                        <div class="tv-cercle"><img src="{{ route('satisfaction.photo', $e->id) }}" alt="Photo de {{ $noms }}" loading="{{ $i < 2 ? 'eager' : 'lazy' }}"></div>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="entre d1 tv-flotte-1 mb-6 flex flex-wrap gap-3 text-lg font-semibold">
                            <span class="rounded-full border border-[#d4af37] bg-white px-6 py-2 tracking-widest text-[#4b1f5c] uppercase shadow-md"><i class="bi bi-stars text-[#d4af37]"></i> {{ $e->salle ? 'Salle '.$e->salle : 'Queen Park' }}</span>
                            @if ($e->date_reservation)<span class="rounded-full border border-[#d4af37]/40 bg-[#d4af37]/10 px-6 py-2 text-[#8a6d12]"><i class="bi bi-calendar-heart"></i> {{ Carbon::parse($e->date_reservation)->format('d/m/Y') }}</span>@endif
                        </div>
                        <h1 class="entre d2 tv-noms tv-flotte-2 mb-8 text-[clamp(2.5rem,5vw,5rem)] leading-tight font-bold text-[#4b1f5c] [text-shadow:0_4px_12px_rgb(75_31_92/.18)]">{{ $noms }}</h1>
                        <blockquote class="entre d3 tv-citation tv-flotte-3 relative mb-10 rounded-2xl border-l-8 border-[#d4af37] bg-white/80 px-10 py-7 text-[clamp(1.3rem,2.2vw,2.2rem)] leading-normal italic shadow-xl backdrop-blur">
                            {!! filled($e->remarque) ? nl2br(e($e->remarque)) : '<span class="text-slate-400">Excellent service et très belle salle !</span>' !!}
                        </blockquote>
                        <div class="entre d4 flex flex-wrap gap-6">
                            @foreach ($notes as [$titre, $icone, $n])
                                @if ($n >= 1 && $n <= 5)
                                    <div class="flex min-w-60 items-center gap-4 rounded-2xl border border-[#d4af37]/30 bg-white px-6 py-4 shadow-lg">
                                        <span class="tv-visage text-6xl leading-none" aria-hidden="true">{{ $visages[$n][0] }}</span>
                                        <div>
                                            <p class="text-sm font-bold tracking-widest text-slate-500 uppercase"><i class="bi {{ $icone }} text-[#d4af37]"></i> {{ $titre }}</p>
                                            <p class="text-2xl font-bold text-[#4b1f5c]">{{ $visages[$n][1] }} <span class="text-base font-medium text-amber-500">{{ str_repeat('★', $n) }}</span></p>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </section>
            @endforeach
        </main>
        <div class="fixed inset-x-0 bottom-0 z-20 h-1.5 bg-black/5"><div id="tv-barre" class="tv-barre h-full bg-gradient-to-r from-[#4b1f5c] via-[#d4af37] to-[#4b1f5c]"></div></div>
    @endif

    <script>
        (() => {
            const DUREE = 8000;
            const diapos = [...document.querySelectorAll('.tv-diapo')];
            const barre = document.getElementById('tv-barre');
            let i = 0;
            if (diapos.length > 1) {
                setInterval(() => {
                    diapos[i].classList.remove('active');
                    i = (i + 1) % diapos.length;
                    diapos[i].classList.add('active');
                    barre.classList.remove('tv-barre'); void barre.offsetWidth; barre.classList.add('tv-barre'); // la barre repart de zéro
                }, DUREE);
            } else if (barre) {
                barre.classList.remove('tv-barre'); barre.style.width = '100%';
            }
            // Nouvelles photos choisies par l'administration : rechargement toutes les 10 minutes
            setTimeout(() => location.reload(), 10 * 60 * 1000);

            document.getElementById('tv-plein-ecran').addEventListener('click', () => {
                document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.();
            });
            // Les boutons et la souris disparaissent après 3 secondes sans bouger
            let calme;
            const reveiller = () => { document.body.classList.remove('calme'); clearTimeout(calme); calme = setTimeout(() => document.body.classList.add('calme'), 3000); };
            ['mousemove', 'keydown', 'touchstart'].forEach((ev) => addEventListener(ev, reveiller));
            reveiller();
        })();
    </script>
</body>
</html>
