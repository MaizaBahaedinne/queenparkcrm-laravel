@php
    use App\Support\Format;
    $noms = $c->noms_maries ?: $c->nom_complet;
@endphp
<div wire:poll.2s class="relative flex h-screen flex-col overflow-hidden bg-[radial-gradient(ellipse_at_top,#4B1F5C_0%,#211527_70%)] font-[Poppins,sans-serif]"
    x-data="{ plein: !! document.fullscreenElement }" x-on:fullscreenchange.document="plein = !! document.fullscreenElement">
    {{-- Liseré champagne et filigrane --}}
    <div class="absolute inset-x-0 top-0 h-1.5 bg-[#C3A477]"></div>
    <img src="{{ asset('images/q-menu.png') }}" alt="" class="pointer-events-none absolute -bottom-24 -right-24 h-[70vh] w-auto opacity-[.05]">

    <header class="relative flex items-center justify-between px-[5vw] pt-[4vh]">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/q-menu.png') }}" alt="Queen Park" class="h-[7vh] w-auto">
            <div>
                <p class="text-[1.6vh] font-semibold uppercase tracking-[.35em] text-[#C3A477]">Queen Park</p>
                <p class="text-[2vh] text-white/70">{{ $noms }}</p>
            </div>
        </div>
        @if ($titreSection)
            <p class="rounded-full border border-[#C3A477]/40 px-5 py-2 text-[1.7vh] font-semibold uppercase tracking-[.25em] text-[#C3A477]">{{ $titreSection }}</p>
        @endif
    </header>

    <main class="relative flex flex-1 items-center px-[5vw] pb-[6vh]">
        @if (! $point)
            {{-- Accueil --}}
            <div class="mx-auto text-center" wire:key="accueil">
                <p class="text-[2.2vh] font-semibold uppercase tracking-[.5em] text-[#C3A477]">Bienvenue</p>
                <p class="mt-[2vh] text-[9vh] font-light leading-tight">{{ $noms ?: 'chez Queen Park' }}</p>
                <div class="mx-auto mt-[3vh] h-px w-[20vw] bg-[#C3A477]/60"></div>
                <p class="mt-[3vh] text-[2.8vh] text-white/75">{{ $c->typeEvenement() ?: 'Votre événement' }} · Salle {{ $c->salle?->nom ?? '' }}</p>
                <p class="mt-[1vh] text-[2.4vh] text-white/60">{{ ucfirst(Format::date($c->date_reservation, 'l j F Y')) }}</p>
            </div>
        @elseif ($point['video'])
            {{-- Vidéo du point --}}
            <div class="mx-auto flex w-full max-w-[150vh] flex-col items-center" wire:key="video-{{ $point['cle'] }}">
                <h1 class="mb-[3vh] text-center text-[5vh] font-semibold">{{ $point['ecran']['titre'] }}</h1>
                <video src="{{ $point['video'] }}" autoplay playsinline controls class="max-h-[68vh] w-full rounded-3xl bg-black shadow-2xl ring-1 ring-[#C3A477]/30"></video>
            </div>
        @else
            {{-- Diapositive du point --}}
            <div class="grid w-full items-center gap-[6vw] {{ $point['qr'] ? 'grid-cols-[1.1fr_1fr]' : 'grid-cols-[1fr_1.1fr]' }}" wire:key="diapo-{{ $point['cle'] }}">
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
                            <li class="flex items-center gap-[2vh] rounded-[2vh] border border-white/10 bg-white/5 px-[3vh] py-[2.2vh] text-[3vh]">
                                <span class="size-[1.6vh] shrink-0 rounded-full bg-[#C3A477]"></span>{{ $puce }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </main>

    <footer class="relative flex items-center justify-between px-[5vw] pb-[3vh] text-[1.6vh] text-white/40">
        <span>{{ config('queenpark.vitrine.domaine') ?: 'queenpark.tn' }}</span>
        <span>On donne du style à votre page</span>
    </footer>

    {{-- Plein écran : il faut un clic sur cet écran (règle des navigateurs), qui permet aussi le son des vidéos --}}
    <button type="button" x-show="! plein" x-on:click="document.documentElement.requestFullscreen?.()"
        class="absolute bottom-[3vh] left-1/2 -translate-x-1/2 rounded-full bg-[#C3A477] px-6 py-3 text-sm font-semibold text-[#211527] shadow-lg hover:bg-[#d4b98c]">
        <i class="bi bi-arrows-fullscreen"></i> Plein écran
    </button>
</div>
