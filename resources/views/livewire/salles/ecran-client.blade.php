@php
    use App\Support\Format;
    $noms = $c->noms_maries ?: $c->nom_complet;
    // une ambiance par partie, pour sentir qu'on avance
    $decor = match ($point['section'] ?? null) {
        'contrat' => 'bg-[radial-gradient(ellipse_at_top_left,#5b2470_0%,#211527_65%)]',
        'connexion' => 'bg-[radial-gradient(ellipse_at_center,#3d1a52_0%,#160d1b_75%)]',
        'espace' => 'bg-[radial-gradient(ellipse_at_top_right,#4B1F5C_0%,#1d1224_70%)]',
        'services' => 'bg-[radial-gradient(ellipse_at_bottom,#5a3a1f_0%,#211527_70%)]',
        default => 'bg-[radial-gradient(ellipse_at_top,#4B1F5C_0%,#211527_70%)]',
    };
    $cleEcran = $point['cle'] ?? 'accueil';
@endphp
<div wire:poll.2s class="relative flex h-screen flex-col overflow-hidden {{ $decor }} font-[Poppins,sans-serif] transition-colors duration-700"
    x-data="{ plein: !! document.fullscreenElement }" x-on:fullscreenchange.document="plein = !! document.fullscreenElement">
    {{-- Liseré champagne et filigrane --}}
    <div class="absolute inset-x-0 top-0 h-1.5 bg-[#C3A477]"></div>
    <img src="{{ asset('images/q-couronne.png') }}" alt="" class="pointer-events-none absolute -bottom-24 -right-24 h-[70vh] w-auto opacity-[.05]">

    <header class="relative z-10 flex items-center justify-between px-[5vw] pt-[4vh]">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/q-couronne.png') }}" alt="Queen Park" class="h-[7vh] w-auto">
            <div>
                <p class="text-[1.6vh] font-semibold uppercase tracking-[.35em] text-[#C3A477]">Queen Park</p>
                <p class="text-[2vh] text-white/70">{{ $noms }}</p>
            </div>
        </div>
        @if ($titreSection)
            <p class="rounded-full border border-[#C3A477]/40 px-5 py-2 text-[1.7vh] font-semibold uppercase tracking-[.25em] text-[#C3A477]">{{ $titreSection }}</p>
        @endif
    </header>

    {{-- Rideau de transition : rejoué à chaque changement d'étape --}}
    <div wire:key="rideau-{{ $cleEcran }}" class="qp-rideau pointer-events-none absolute inset-0 z-20" aria-hidden="true"></div>

    <main class="qp-scene relative flex flex-1 items-center px-[5vw] pb-[6vh]" wire:key="scene-{{ $cleEcran }}">
        @if (! $point)
            {{-- Accueil --}}
            <div class="qp-entree mx-auto text-center" wire:key="accueil">
                <p class="text-[2.2vh] font-semibold uppercase tracking-[.5em] text-[#C3A477]">Bienvenue</p>
                <p class="mt-[2vh] text-[9vh] font-light leading-tight">{{ $noms ?: 'chez Queen Park' }}</p>
                <div class="mx-auto mt-[3vh] h-px w-[20vw] bg-[#C3A477]/60"></div>
                <p class="mt-[3vh] text-[2.8vh] text-white/75">{{ $c->typeEvenement() ?: 'Votre événement' }} · Salle {{ $c->salle?->nom ?? '' }}</p>
                <p class="mt-[1vh] text-[2.4vh] text-white/60">{{ ucfirst(Format::date($c->date_reservation, 'l j F Y')) }}</p>
            </div>
        @elseif ($point['video'])
            {{-- Vidéo du point --}}
            <div class="qp-entree mx-auto flex w-full max-w-[150vh] flex-col items-center" wire:key="video-{{ $point['cle'] }}">
                <h1 class="mb-[3vh] text-center text-[5vh] font-semibold">{{ $point['ecran']['titre'] }}</h1>
                <video src="{{ $point['video'] }}" autoplay playsinline controls class="max-h-[68vh] w-full rounded-3xl bg-black shadow-2xl ring-1 ring-[#C3A477]/30"></video>
            </div>
        @elseif ($point['demo'])
            {{-- Démo de l'espace client : ses vraies pages, dans un iPhone, qui défilent toutes seules --}}
            <div class="qp-entree grid w-full grid-cols-[1fr_1fr] items-center gap-[4vw]" wire:key="demo-{{ $point['cle'] }}">
                <div>
                    <span class="flex size-[9vh] items-center justify-center rounded-full bg-[#C3A477]/15 text-[4.5vh] text-[#C3A477] ring-1 ring-[#C3A477]/40"><i class="bi {{ $point['icone'] }}"></i></span>
                    <h1 class="mt-[3vh] text-[5.6vh] font-semibold leading-[1.1]">{{ $point['ecran']['titre'] }}</h1>
                    <p class="mt-[1.5vh] text-[2.6vh] font-light text-white/75">{{ $point['ecran']['sous'] }}</p>
                    <ul class="mt-[3.5vh] space-y-[1.4vh]">
                        @foreach ($point['ecran']['puces'] as $puce)
                            <li class="qp-puce flex items-center gap-[1.6vh] text-[2.5vh] text-white/90" style="--i: {{ $loop->index }}"><span class="size-[1.3vh] shrink-0 rounded-full bg-[#C3A477]"></span>{{ $puce }}</li>
                        @endforeach
                    </ul>
                </div>
                <div wire:ignore class="flex flex-col items-center" x-data="demoTelephone(@js($point['demo']))">
                    <div x-ref="boite" class="relative h-[74vh]" style="aspect-ratio: 418 / 868">
                        <div class="absolute left-0 top-0 origin-top-left" style="width: 418px; height: 868px" :style="{ transform: 'scale(' + echelle + ')' }">
                            {{-- boutons latéraux --}}
                            <span class="absolute -left-[3px] top-[150px] h-[30px] w-[4px] rounded-l-sm bg-[#3a3a40]"></span>
                            <span class="absolute -left-[3px] top-[205px] h-[62px] w-[4px] rounded-l-sm bg-[#3a3a40]"></span>
                            <span class="absolute -left-[3px] top-[280px] h-[62px] w-[4px] rounded-l-sm bg-[#3a3a40]"></span>
                            <span class="absolute -right-[3px] top-[230px] h-[96px] w-[4px] rounded-r-sm bg-[#3a3a40]"></span>
                            <div class="size-full rounded-[66px] bg-gradient-to-b from-[#2b2b31] to-[#141417] p-[14px] shadow-[0_40px_80px_-20px_rgba(0,0,0,.7),inset_0_0_0_2px_rgba(255,255,255,.12)]">
                                <div class="relative size-full overflow-hidden rounded-[52px] bg-white">
                                    {{-- barre d'état --}}
                                    <div class="absolute inset-x-0 top-0 z-10 flex h-[54px] items-end justify-between px-[34px] pb-[8px] text-[16px] font-semibold text-white" :style="{ background: couleur }">
                                        <span>9:41</span>
                                        <span class="flex items-center gap-[6px] text-[15px]"><i class="bi bi-reception-4"></i><i class="bi bi-wifi"></i><i class="bi bi-battery-full text-[20px]"></i></span>
                                    </div>
                                    <div class="absolute left-1/2 top-[11px] z-20 h-[34px] w-[122px] -translate-x-1/2 rounded-full bg-black"></div>
                                    <iframe x-ref="cadre" x-on:load="charge()" tabindex="-1" title="Démo de l'espace client"
                                        class="pointer-events-none absolute inset-x-0 bottom-0 top-[54px] h-[calc(100%-54px)] w-full border-0 bg-white transition-all duration-500"
                                        :class="pret ? 'opacity-100 translate-x-0' : 'opacity-0 translate-x-6'"></iframe>
                                    <div class="absolute bottom-[8px] left-1/2 z-20 h-[5px] w-[134px] -translate-x-1/2 rounded-full bg-black/80"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-[2.5vh] flex flex-wrap justify-center gap-[1vh]">
                        <template x-for="(page, n) in pages" :key="n">
                            <span class="rounded-full px-[1.6vh] py-[.6vh] text-[1.7vh] font-semibold transition-colors duration-500"
                                :class="n === i ? 'bg-[#C3A477] text-[#211527]' : 'bg-white/10 text-white/60'" x-text="page[0]"></span>
                        </template>
                    </div>
                </div>
            </div>
        @elseif ($point['extrait'])
            {{-- Le point expliqué, avec la partie du contrat du client agrandie et mise en évidence --}}
            <div class="qp-entree grid w-full grid-cols-[0.85fr_1.25fr] items-center gap-[4vw]" wire:key="extrait-{{ $point['cle'] }}">
                <div>
                    <span class="flex size-[9vh] items-center justify-center rounded-full bg-[#C3A477]/15 text-[4.5vh] text-[#C3A477] ring-1 ring-[#C3A477]/40"><i class="bi {{ $point['icone'] }}"></i></span>
                    <h1 class="mt-[3vh] text-[5.6vh] font-semibold leading-[1.1]">{{ $point['ecran']['titre'] }}</h1>
                    <p class="mt-[1.5vh] text-[2.6vh] font-light text-white/75">{{ $point['ecran']['sous'] }}</p>
                    <ul class="mt-[3.5vh] space-y-[1.4vh]">
                        @foreach ($point['ecran']['puces'] as $puce)
                            <li class="qp-puce flex items-center gap-[1.6vh] text-[2.5vh] text-white/90" style="--i: {{ $loop->index }}"><span class="size-[1.3vh] shrink-0 rounded-full bg-[#C3A477]"></span>{{ $puce }}</li>
                        @endforeach
                    </ul>
                </div>
                <figure class="flex flex-col">
                    <figcaption class="mb-[1.5vh] flex items-center gap-2 text-[1.7vh] font-semibold uppercase tracking-[.3em] text-[#C3A477]"><i class="bi bi-file-earmark-text"></i> Sur votre contrat</figcaption>
                    <div wire:ignore class="relative h-[62vh] overflow-hidden rounded-[2.5vh] bg-white shadow-2xl ring-1 ring-[#C3A477]/40" x-data="extraitContrat(@js($point['cle']))">
                        <iframe src="{{ $point['extrait'] }}" x-ref="cadre" x-on:load="cadrer()" class="size-full border-0 opacity-0 transition-opacity duration-500" :class="pret && 'opacity-100'" title="Votre contrat" tabindex="-1"></iframe>
                    </div>
                </figure>
            </div>
        @elseif ($point['galerie'] && ($point['galerie']['image'] || $point['galerie']['personnes']))
            {{-- Service réservé, façon affiche : la photo en plein écran, le nom en grand, les infos en pastilles,
                 puis les chanteurs de la soirée en cartes portrait ; un artiste seul : grand portrait en arche --}}
            @php
                $g = $point['galerie'];
                $portrait = ! $g['image'] && count($g['personnes']) === 1 ? $g['personnes'][0] : null;
                $initiales = fn (string $nom) => collect(explode(' ', $nom))->filter()->take(2)->map(fn ($m) => mb_substr($m, 0, 1))->join('');
            @endphp
            @if ($g['image'])
                <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" wire:key="fond-{{ $point['cle'] }}" aria-hidden="true">
                    <img src="{{ $g['image'] }}" alt="" class="qp-kenburns absolute inset-0 size-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-r from-[#211527] via-[#211527]/80 to-[#211527]/10"></div>
                    <div class="absolute inset-0 bg-gradient-to-t from-[#211527] via-[#211527]/10 to-[#211527]/60"></div>
                </div>
            @endif
            <div class="qp-entree relative z-10 grid w-full items-center gap-[5vw] {{ $portrait ? 'grid-cols-[1.1fr_0.9fr]' : '' }}" wire:key="galerie-{{ $point['cle'] }}">
                <div class="max-w-[62vw]">
                    <p class="flex items-center gap-[1.4vh] text-[2vh] font-semibold uppercase tracking-[.35em] text-[#C3A477]">
                        <i class="bi {{ $point['icone'] }}"></i> {{ $g['surtitre'] }}
                    </p>
                    <h1 class="mt-[2vh] text-[9vh] font-semibold leading-[1.02] tracking-tight [text-shadow:0_4px_30px_rgba(0,0,0,.45)]">{{ $g['titre'] }}</h1>
                    <p class="mt-[1.6vh] text-[3vh] font-light text-white/85">{{ $g['sous'] }}</p>
                    <div class="mt-[3.5vh] flex flex-wrap gap-[1.4vh]">
                        @foreach ($g['pastilles'] as [$icone, $texte])
                            <span class="qp-puce flex items-center gap-[1.2vh] rounded-full border border-white/15 bg-white/10 px-[2.2vh] py-[1.1vh] text-[2vh] backdrop-blur-md" style="--i: {{ $loop->index }}">
                                <i class="bi {{ $icone }} text-[#C3A477]"></i> {{ $texte }}
                            </span>
                        @endforeach
                    </div>

                    @if (! $portrait && $g['personnes'])
                        <p class="mt-[4vh] flex items-center gap-[2vh] text-[1.8vh] font-semibold uppercase tracking-[.35em] text-[#C3A477]">
                            {{ $g['titrePersonnes'] }} <span class="h-px w-[8vw] bg-[#C3A477]/50"></span>
                        </p>
                        <div class="mt-[2.2vh] flex flex-wrap gap-[2.4vh]">
                            @foreach ($g['personnes'] as [$nom, $photo])
                                <figure class="qp-puce relative h-[26vh] w-[19vh] overflow-hidden rounded-[2.4vh] bg-[#3a2442] shadow-[0_20px_50px_-10px_rgba(0,0,0,.7)] ring-1 ring-[#C3A477]/60" style="--i: {{ $loop->index + 3 }}">
                                    @if ($photo)
                                        <img src="{{ $photo }}" alt="{{ $nom }}" class="size-full object-cover object-top">
                                    @else
                                        <span class="flex size-full items-center justify-center text-[7vh] font-light text-[#C3A477]">{{ $initiales($nom) }}</span>
                                    @endif
                                    <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#211527] via-[#211527]/70 to-transparent px-[1.6vh] pb-[1.6vh] pt-[6vh]">
                                        <span class="block text-[2.3vh] font-semibold leading-tight">{{ $nom }}</span>
                                        <span class="text-[1.4vh] uppercase tracking-[.25em] text-[#C3A477]">En chant</span>
                                    </figcaption>
                                </figure>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($portrait)
                    @php [$nom, $photo] = $portrait; @endphp
                    <figure class="qp-puce justify-self-center" style="--i: 2">
                        <div class="relative h-[70vh] w-[50vh] overflow-hidden rounded-t-full rounded-b-[3vh] bg-[#3a2442] shadow-[0_30px_80px_-20px_rgba(0,0,0,.8)] ring-2 ring-[#C3A477]/70">
                            @if ($photo)
                                <img src="{{ $photo }}" alt="{{ $nom }}" class="qp-kenburns size-full object-cover object-top">
                            @else
                                <span class="flex size-full items-center justify-center text-[14vh] font-light text-[#C3A477]">{{ $initiales($nom) }}</span>
                            @endif
                            <div class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-[#211527]/90 to-transparent"></div>
                        </div>
                    </figure>
                @endif
            </div>
        @elseif ($point['vitrine'])
            {{-- Services non réservés : une carte en image par service ; les artistes défilent en diaporama --}}
            <div class="qp-entree w-full" wire:key="vitrine-{{ $point['cle'] }}">
                <div class="mb-[4vh] flex items-end justify-between gap-6">
                    <div>
                        <h1 class="text-[6vh] font-semibold leading-none">{{ $point['ecran']['titre'] }}</h1>
                        <p class="mt-[1.5vh] text-[2.6vh] font-light text-white/75">Ce que Queen Park peut ajouter à votre soirée</p>
                    </div>
                </div>
                <div class="grid gap-[2.5vh]" style="grid-template-columns: repeat({{ count($point['vitrine']) }}, minmax(0, 1fr))">
                    @foreach ($point['vitrine'] as $carte)
                        <article class="qp-puce relative h-[54vh] overflow-hidden rounded-[3vh] bg-[#2d1b35] shadow-2xl ring-1 ring-[#C3A477]/30" style="--i: {{ $loop->index }}">
                            @if ($carte['type'] === 'prestation' && $carte['personnes'])
                                <div class="absolute inset-0" x-data="{ i: 0, n: {{ count($carte['personnes']) }} }" x-init="setInterval(() => i = (i + 1) % n, 2600)">
                                    @foreach ($carte['personnes'] as [$nom, $photo])
                                        <img src="{{ $photo }}" alt="" class="absolute inset-0 size-full object-cover object-top transition-all duration-[1400ms] ease-out"
                                            :class="i === {{ $loop->index }} ? 'opacity-100 scale-110' : 'opacity-0 scale-100'">
                                    @endforeach
                                    <div class="absolute inset-x-0 bottom-[14vh] z-10 text-center [text-shadow:0_2px_12px_rgba(0,0,0,.8)]">
                                        @foreach ($carte['personnes'] as [$nom, $photo])
                                            <p x-show="i === {{ $loop->index }}" x-transition:enter="transition duration-700" x-transition:enter-start="opacity-0 translate-y-3" class="text-[2.8vh] font-semibold text-[#e6d8c0]">{{ $nom }}</p>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif ($carte['image'])
                                <img src="{{ $carte['image'] }}" alt="" class="qp-kenburns absolute inset-0 size-full object-cover">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-[#211527] via-[#211527]/30 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 p-[3vh]">
                                @if ($carte['type'] === 'troupe' && $carte['personnes'])
                                    <div class="mb-[1.6vh] flex -space-x-[1.4vh]">
                                        @foreach ($carte['personnes'] as [$nom, $photo])
                                            <img src="{{ $photo }}" alt="{{ $nom }}" title="{{ $nom }}" class="size-[6vh] rounded-full object-cover object-top ring-2 ring-[#211527]">
                                        @endforeach
                                    </div>
                                @endif
                                <p class="text-[3.4vh] font-semibold leading-tight">{{ $carte['nom'] }}</p>
                                <p class="mt-[.6vh] text-[2vh] text-white/70">{{ $carte['sous'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @else
            {{-- Diapositive du point --}}
            <div class="qp-entree grid w-full items-center gap-[6vw] {{ $point['qr'] ? 'grid-cols-[1.1fr_1fr]' : 'grid-cols-[1fr_1.1fr]' }}" wire:key="diapo-{{ $point['cle'] }}">
                <div>
                    <span class="flex size-[11vh] items-center justify-center rounded-full bg-[#C3A477]/15 text-[5.5vh] text-[#C3A477] ring-1 ring-[#C3A477]/40"><i class="bi {{ $point['icone'] }}"></i></span>
                    <h1 class="mt-[4vh] text-[7vh] font-semibold leading-[1.1]">{{ $point['ecran']['titre'] }}</h1>
                    <p class="mt-[2vh] text-[3vh] font-light text-white/75">{{ $point['ecran']['sous'] }}</p>
                </div>
                @if ($point['qr'])
                    <div class="flex flex-col items-center">
                        @if ($connecte)
                            <div class="flex size-[42vh] flex-col items-center justify-center rounded-[4vh] bg-emerald-500/15 text-center ring-2 ring-emerald-400/60">
                                <i class="bi bi-check-circle-fill text-[14vh] text-emerald-400"></i>
                                <p class="mt-[2vh] text-[4vh] font-semibold">Vous êtes connecté</p>
                                <p class="text-[2.4vh] text-white/70">Bienvenue dans votre espace</p>
                            </div>
                        @elseif ($comptes->isNotEmpty())
                            <div class="size-[42vh] rounded-[3vh] bg-white p-[2.5vh] shadow-2xl" data-qr="{{ $comptes->first()['compte']->lienDirect() }}" role="img" aria-label="QR code d'accès à l'espace client"></div>
                            <div class="mt-[3vh] space-y-[1vh] text-center text-[2.6vh] text-white/80">
                                @foreach ($comptes as $a)
                                    <p>Tél. {{ $a['compte']->telephoneLisible() }} · code <b class="tracking-[.2em] text-white">{{ $a['compte']->codeLisible() }}</b></p>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @else
                    <ul class="space-y-[2vh]">
                        @foreach ($point['ecran']['puces'] as $puce)
                            <li class="qp-puce flex items-center gap-[2vh] rounded-[2vh] border border-white/10 bg-white/5 px-[3vh] py-[2.2vh] text-[3vh]" style="--i: {{ $loop->index }}">
                                <span class="size-[1.6vh] shrink-0 rounded-full bg-[#C3A477]"></span>{{ $puce }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </main>

    <footer class="relative z-10 flex items-center justify-between px-[5vw] pb-[3vh] text-[1.6vh] text-white/40">
        <span>{{ config('queenpark.vitrine.domaine') ?: 'queenpark.tn' }}</span>
        @if ($point)
            <span class="flex items-center gap-3">
                <span class="h-1 w-[14vw] overflow-hidden rounded-full bg-white/10"><span class="block h-full rounded-full bg-[#C3A477] transition-all duration-700" style="width: {{ round($numero * 100 / max(1, $total)) }}%"></span></span>
                <span class="font-semibold tracking-widest text-white/60">{{ $numero }} / {{ $total }}</span>
            </span>
        @else
            <span>On donne du style à votre page</span>
        @endif
    </footer>

    {{-- Plein écran : il faut un clic sur cet écran (règle des navigateurs), qui permet aussi le son des vidéos --}}
    <button type="button" x-show="! plein" x-on:click="document.documentElement.requestFullscreen?.()"
        class="absolute bottom-[3vh] left-1/2 -translate-x-1/2 rounded-full bg-[#C3A477] px-6 py-3 text-sm font-semibold text-[#211527] shadow-lg hover:bg-[#d4b98c]">
        <i class="bi bi-arrows-fullscreen"></i> Plein écran
    </button>
</div>
