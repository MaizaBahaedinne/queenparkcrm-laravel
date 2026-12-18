@php
    $passages = ['cercle', 'rideau', 'diagonale', 'zoom'];
    // Lettres une à une (animation) : « QUEEN PARK », noms des salles
    $lettres = fn (string $texte) => collect(mb_str_split($texte))->map(fn ($l, $i) => '<span style="--l: '.$i.'">'.($l === ' ' ? '&nbsp;' : e($l)).'</span>')->join('');
    $initiales = fn (string $nom) => collect(explode(' ', $nom))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->join('');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Écran TV — Queen Park</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/diaporama.css', 'resources/js/qr-document.js'])
</head>
<body class="font-sans">
    {{--
        📺 Écran TV : les scènes tournent en boucle (durée de chaque scène dans data-duree).
        Toutes les 30 minutes, à la fin d'un tour, la page se recharge pour prendre les nouveaux avis et photos.
    --}}
    <main id="tv" class="fixed inset-0" aria-live="polite">
        @foreach ($scenes as $n => $s)
            <section class="sc" data-type="{{ $s['type'] }}" data-duree="{{ $s['duree'] }}" data-pas="{{ $s['pas'] ?? 3200 }}" data-passage="{{ $passages[$n % count($passages)] }}">
                @switch($s['type'])

                    {{-- ── Ouverture : le logo, QUEEN PARK lettre par lettre, la promesse ── --}}
                    @case('ouverture')
                        @if ($s['image'])
                            <img src="{{ $s['image'] }}" alt="" class="kb absolute inset-0 size-full object-cover opacity-45">
                        @endif
                        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgb(33_21_39/.55)_0%,#211527_75%)]"></div>
                        <div class="paillettes absolute inset-0" aria-hidden="true">
                            @for ($p = 0; $p < 34; $p++)
                                <span class="paillette" style="left: {{ ($p * 37) % 100 }}%; width: {{ 2 + $p % 4 }}px; height: {{ 2 + $p % 4 }}px; animation-duration: {{ 9 + ($p * 7) % 11 }}s; animation-delay: {{ ($p * 13) % 9 }}s"></span>
                            @endfor
                        </div>
                        <div class="relative flex h-full flex-col items-center justify-center text-center">
                            <img src="{{ asset('images/q-menu.png') }}" alt="" class="e e-zoom tv-halo h-[22vh]" style="--d: 0">
                            <p class="lettres mt-[4vh] pl-[.8em] text-[3.4vh] font-medium tracking-[.8em] text-or" aria-label="Queen Park">{!! $lettres('QUEEN PARK') !!}</p>
                            <p class="e mt-[1.6vh] text-[1.7vh] tracking-[.5em] text-ivoire/55 uppercase" style="--d: 3">Mornag · Salles des fêtes</p>
                            <div class="filet mt-[3vh] w-[34vw]" style="--d: 4"></div>
                            <h1 class="e mt-[4vh] max-w-[84vw] font-titre text-[9vh] leading-[1.05] font-light" style="--d: 6">{{ $s['titre'] }}</h1>
                            @if ($s['intro'])
                                <p class="e mt-[3vh] max-w-[56vw] text-[2.4vh] leading-relaxed font-light text-ivoire/75" style="--d: 8">{{ $s['intro'] }}</p>
                            @endif
                        </div>
                        @break

                    {{-- ── Les chiffres qui comptent ── --}}
                    @case('chiffres')
                        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,#4b1f5c_0%,#211527_65%)]"></div>
                        <div class="relative flex h-full flex-col items-center justify-center px-[6vw]">
                            <p class="e text-[2vh] font-medium tracking-[.6em] text-or uppercase" style="--d: 0">Queen Park en chiffres</p>
                            <div class="filet mt-[3vh] w-[20vw]" style="--d: 1"></div>
                            <div class="mt-[8vh] grid w-full gap-[3vw]" style="grid-template-columns: repeat({{ count($s['chiffres']) }}, minmax(0, 1fr))">
                                @foreach ($s['chiffres'] as $c)
                                    <div class="e flex flex-col items-center text-center" style="--d: {{ 2 + $loop->index * 2 }}">
                                        <span class="flex size-[9vh] items-center justify-center rounded-full border border-or/40 text-[3.6vh] text-or"><i class="bi {{ $c['icone'] }}"></i></span>
                                        <span class="mt-[3vh] font-titre text-[16vh] leading-none font-light tabular-nums" data-compte="{{ $c['valeur'] }}" data-suffixe="{{ $c['suffixe'] }}">{{ number_format($c['valeur'], 0, ',', ' ') }}{{ $c['suffixe'] }}</span>
                                        <span class="mt-[2vh] text-[2.3vh] tracking-[.2em] text-ivoire/70 uppercase">{{ $c['libelle'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        @break

                    {{-- ── Une salle : ses photos en fondu, son nom en grand ── --}}
                    @case('salle')
                        <div class="defile absolute inset-0">
                            @foreach ($s['photos'] as $photo)
                                <img src="{{ $photo }}" alt="" class="{{ $loop->even ? 'kb-2' : 'kb' }} absolute inset-0 size-full object-cover" @if ($loop->index > 1) loading="lazy" @endif>
                            @endforeach
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-r from-[#211527]/95 via-[#211527]/55 to-transparent"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-[#211527] via-transparent to-[#211527]/40"></div>
                        <div class="relative flex h-full flex-col justify-end px-[6vw] pb-[13vh]">
                            <p class="e e-gauche text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 0">Nos salles · {{ str_pad($s['numero'], 2, '0', STR_PAD_LEFT) }}</p>
                            <h2 class="lettres mt-[1vh] font-titre text-[17vh] leading-[.95] font-light" aria-label="{{ $s['nom'] }}">{!! $lettres($s['nom']) !!}</h2>
                            <div class="filet mt-[3vh] w-[30vw] origin-left" style="--d: 3"></div>
                            @if ($s['accroche'])
                                <p class="e mt-[3vh] max-w-[50vw] font-titre text-[4vh] leading-snug font-light text-ivoire/90 italic" style="--d: 4">{{ $s['accroche'] }}</p>
                            @endif
                            <div class="e mt-[4vh] flex flex-wrap gap-[1.4vh]" style="--d: 5">
                                @if ($s['capacite'])
                                    <span class="flex items-center gap-[1.2vh] rounded-full border border-or/40 bg-black/25 px-[2.4vh] py-[1.2vh] text-[2.2vh] backdrop-blur-md"><i class="bi bi-people text-or"></i> Jusqu'à {{ $s['capacite'] }} invités</span>
                                @endif
                                @if ($s['espace'])
                                    <span class="flex items-center gap-[1.2vh] rounded-full border border-or/40 bg-black/25 px-[2.4vh] py-[1.2vh] text-[2.2vh] backdrop-blur-md"><i class="bi bi-flower1 text-or"></i> {{ ucfirst($s['espace']) }}</span>
                                @endif
                            </div>
                        </div>
                        @if (count($s['photos']) > 1)
                            <div class="vignettes absolute right-[5vw] bottom-[13vh] flex flex-col gap-[1.6vh]">
                                @foreach ($s['photos'] as $photo)
                                    <img src="{{ $photo }}" alt="" class="h-[11vh] w-[17vh] rounded-[1.2vh] object-cover">
                                @endforeach
                            </div>
                        @endif
                        @break

                    {{-- ── La troupe : photo en fond, les voix en bande qui défile ── --}}
                    @case('troupe')
                        @if ($s['image'])
                            <img src="{{ $s['image'] }}" alt="" class="kb absolute inset-0 size-full object-cover opacity-50">
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-b from-[#211527]/80 via-[#211527]/70 to-[#211527]"></div>
                        <div class="relative flex h-full flex-col justify-center">
                            <div class="px-[6vw]">
                                <p class="e e-gauche text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 0"><i class="bi bi-music-note-beamed"></i> Notre troupe</p>
                                <h2 class="e e-gauche mt-[1.5vh] font-titre text-[12vh] leading-none font-light" style="--d: 1">{{ $s['titre'] }}</h2>
                                <p class="e e-gauche mt-[2vh] max-w-[55vw] text-[2.6vh] font-light text-ivoire/80" style="--d: 2">{{ $s['intro'] }}</p>
                            </div>
                            <div class="e mt-[6vh] overflow-hidden" style="--d: 4">
                                <div class="bande gap-[2.6vh] pl-[6vw]" style="--duree-bande: {{ max(24, count($s['chanteurs']) * 5) }}s">
                                    @foreach ([...$s['chanteurs'], ...$s['chanteurs']] as $c)
                                        <figure class="relative h-[40vh] w-[29vh] shrink-0 overflow-hidden rounded-t-full rounded-b-[2vh] bg-violet ring-1 ring-or/60">
                                            <img src="{{ $c['photo'] }}" alt="" class="size-full object-cover object-top">
                                            <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#211527] via-[#211527]/70 to-transparent px-[2vh] pt-[8vh] pb-[2vh] text-center">
                                                <span class="block font-titre text-[3.6vh] leading-tight">{{ $c['nom'] }}</span>
                                                <span class="text-[1.4vh] tracking-[.3em] text-or uppercase">En chant</span>
                                            </figcaption>
                                        </figure>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @break

                    {{-- ── Les artistes : un portrait en arche à la fois, son nom en grand ── --}}
                    @case('artistes')
                        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_70%_50%,#4b1f5c_0%,#211527_60%)]"></div>
                        <div class="defile absolute inset-0 opacity-30 blur-2xl">
                            @foreach ($s['artistes'] as $a)
                                <img src="{{ $a['photo'] }}" alt="" class="absolute inset-0 size-full object-cover">
                            @endforeach
                        </div>
                        <div class="relative grid h-full grid-cols-[1.15fr_.85fr] items-center gap-[4vw] px-[6vw]">
                            <div>
                                <p class="e e-gauche text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 0"><i class="bi bi-mic"></i> Nos artistes</p>
                                <h2 class="e e-gauche mt-[1.5vh] font-titre text-[8vh] leading-tight font-light" style="--d: 1">{{ $s['titre'] }}</h2>
                                <div class="filet mt-[3vh] w-[26vw] origin-left" style="--d: 2"></div>
                                <div class="defile-nom relative mt-[5vh] h-[26vh]">
                                    @foreach ($s['artistes'] as $a)
                                        <div>
                                            <p class="text-[1.8vh] tracking-[.4em] text-ivoire/60 uppercase">Sur scène</p>
                                            <p class="mt-[1vh] font-titre text-[9.5vh] leading-none text-or italic">{{ $a['nom'] }}</p>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="vignettes mt-[2vh] flex flex-wrap gap-[1.2vh]">
                                    @foreach ($s['artistes'] as $a)
                                        <img src="{{ $a['photo'] }}" alt="" class="size-[7vh] rounded-full object-cover object-top">
                                    @endforeach
                                </div>
                            </div>
                            <div class="e e-zoom justify-self-center" style="--d: 2">
                                <div class="defile relative h-[76vh] w-[52vh] overflow-hidden rounded-t-full rounded-b-[3vh] bg-violet shadow-[0_4vh_10vh_-2vh_rgba(0,0,0,.8)] ring-2 ring-or/70">
                                    @foreach ($s['artistes'] as $a)
                                        <img src="{{ $a['photo'] }}" alt="{{ $a['nom'] }}" class="{{ $loop->even ? 'kb-2' : 'kb' }} absolute inset-0 size-full object-cover object-top">
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @break

                    {{-- ── Le photographe : les tirages tombent sur la table, les packs à côté ── --}}
                    @case('photographe')
                        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_75%_50%,#3a2442_0%,#211527_65%)]"></div>
                        <div class="relative grid h-full grid-cols-[.9fr_1.1fr] items-center gap-[4vw] px-[6vw]">
                            <div>
                                <p class="e e-gauche text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 0"><i class="bi bi-camera"></i> Photographe</p>
                                <h2 class="e e-gauche mt-[1.5vh] font-titre text-[9vh] leading-[1.02] font-light" style="--d: 1">{{ $s['titre'] }}</h2>
                                @if ($s['intro'])
                                    <p class="e e-gauche mt-[2.5vh] text-[2.4vh] leading-relaxed font-light text-ivoire/75" style="--d: 2">{{ $s['intro'] }}</p>
                                @endif
                                @if ($s['packs'])
                                    <div class="mt-[4vh] flex flex-col gap-[1.4vh]">
                                        @foreach ($s['packs'] as $p)
                                            <div class="e e-gauche flex items-center gap-[2vh] border-b border-or/20 pb-[1.4vh]" style="--d: {{ 3 + $loop->index }}">
                                                <span class="size-[1.6vh] rounded-full ring-2 ring-or/40" style="background: {{ preg_match('/^#[0-9a-f]{3,8}$/i', (string) $p['couleur']) ? $p['couleur'] : '#c3a477' }}"></span>
                                                <span class="font-titre text-[4.4vh] leading-none">{{ $p['nom'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="relative h-[70vh]">
                                @foreach ($s['photos'] as $photo)
                                    @php $r = [-7, 5, -3, 8][$loop->index % 4]; $pos = [['8%', '4%'], ['38%', '2%'], ['14%', '40%'], ['42%', '36%']][$loop->index % 4]; @endphp
                                    <figure class="tirage absolute w-[42%] bg-perle p-[1.2vh] pb-[5vh] shadow-[0_3vh_6vh_-1vh_rgba(0,0,0,.7)]" style="left: {{ $pos[0] }}; top: {{ $pos[1] }}; --r: {{ $r }}deg; --d: {{ $loop->index }}">
                                        <img src="{{ $photo }}" alt="" class="aspect-[4/3] w-full object-cover">
                                    </figure>
                                @endforeach
                            </div>
                        </div>
                        @break

                    {{-- ── La limousine : plein écran, en fondu ── --}}
                    @case('limousine')
                        <div class="defile absolute inset-0">
                            @foreach ($s['photos'] as $photo)
                                <img src="{{ $photo }}" alt="" class="{{ $loop->even ? 'kb-2' : 'kb' }} absolute inset-0 size-full object-cover">
                            @endforeach
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-t from-[#211527] via-[#211527]/30 to-[#211527]/50"></div>
                        <div class="relative flex h-full flex-col items-center justify-end pb-[14vh] text-center">
                            <p class="e text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 0"><i class="bi bi-car-front"></i> Limousine</p>
                            <h2 class="e mt-[1.5vh] max-w-[80vw] font-titre text-[11vh] leading-none font-light" style="--d: 1">{{ $s['titre'] }}</h2>
                            <div class="filet mt-[3vh] w-[30vw]" style="--d: 2"></div>
                            @if ($s['intro'])
                                <p class="e mt-[3vh] max-w-[55vw] text-[2.4vh] font-light text-ivoire/80" style="--d: 3">{{ $s['intro'] }}</p>
                            @endif
                        </div>
                        @break

                    {{-- ── Galerie : un mur de photos qui défile, le titre au centre ── --}}
                    @case('galerie')
                        <div class="absolute inset-[-4vh] grid -rotate-3 grid-cols-4 gap-[2vh] opacity-80">
                            @foreach ($s['colonnes'] as $col)
                                <div class="overflow-hidden">
                                    <div class="{{ $loop->even ? 'colonne-descend' : 'colonne-monte' }} flex flex-col gap-[2vh]">
                                        @foreach ([...$col, ...$col] as $photo)
                                            <img src="{{ $photo }}" alt="" class="aspect-[3/4] w-full rounded-[1.6vh] object-cover" loading="lazy">
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgb(33_21_39/.92)_0%,rgb(33_21_39/.6)_45%,rgb(33_21_39/.2)_100%)]"></div>
                        <div class="relative flex h-full flex-col items-center justify-center text-center">
                            <p class="e text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 0">Galerie</p>
                            <h2 class="e mt-[2vh] max-w-[60vw] font-titre text-[12vh] leading-none font-light" style="--d: 1">Vos plus beaux <span class="text-or italic">souvenirs</span></h2>
                            <div class="filet mt-[3vh] w-[24vw]" style="--d: 2"></div>
                        </div>
                        @break

                    {{-- ── Un avis : la photo des mariés en arche, leurs mots, les étoiles ── --}}
                    @case('avis')
                        <img src="{{ $s['photo'] }}" alt="" class="absolute inset-0 size-full scale-110 object-cover opacity-30 blur-3xl">
                        <div class="absolute inset-0 bg-gradient-to-r from-[#211527]/60 to-[#211527]"></div>
                        <div class="relative grid h-full grid-cols-[.8fr_1.2fr] items-center gap-[5vw] px-[6vw]">
                            <div class="e e-zoom justify-self-center" style="--d: 0">
                                <div class="flotte relative h-[70vh] w-[48vh] overflow-hidden rounded-t-full rounded-b-[3vh] p-[.8vh] shadow-[0_4vh_10vh_-2vh_rgba(0,0,0,.8)]" style="background: conic-gradient(from 0deg, #c3a477, #4b1f5c, #c3a477, #4b1f5c, #c3a477)">
                                    <img src="{{ $s['photo'] }}" alt="Photo de {{ $s['couple'] }}" class="kb size-full rounded-t-full rounded-b-[2.4vh] object-cover">
                                </div>
                            </div>
                            <div>
                                <p class="e e-gauche text-[2vh] font-medium tracking-[.5em] text-or uppercase" style="--d: 1"><i class="bi bi-chat-heart"></i> Ils nous ont fait confiance</p>
                                <span class="e block font-titre text-[22vh] leading-[.6] text-or/60" style="--d: 2" aria-hidden="true">“</span>
                                @if ($s['remarque'])
                                    <blockquote class="e font-titre {{ mb_strlen($s['remarque']) > 160 ? 'text-[4.6vh]' : 'text-[6.4vh]' }} leading-[1.2] font-light italic" style="--d: 3">{{ \Illuminate\Support\Str::limit($s['remarque'], 320) }}</blockquote>
                                @else
                                    <blockquote class="e font-titre text-[7vh] leading-[1.15] font-light italic" style="--d: 3">Une soirée inoubliable.</blockquote>
                                @endif
                                <div class="filet mt-[4vh] w-[22vw] origin-left" style="--d: 5"></div>
                                <p class="e e-gauche mt-[3vh] font-titre text-[6vh] leading-none" style="--d: 6">{{ $s['couple'] }}</p>
                                <p class="e e-gauche mt-[1.4vh] text-[2.1vh] tracking-[.2em] text-ivoire/60 uppercase" style="--d: 7">{{ collect([$s['salle'] ? 'Salle '.$s['salle'] : null, $s['quand']])->filter()->join(' · ') }}</p>
                                @if ($s['notes'])
                                    <div class="e mt-[4vh] flex flex-wrap gap-[4vh]" style="--d: 8">
                                        @foreach ($s['notes'] as $libelle => $note)
                                            <div>
                                                <p class="text-[1.6vh] tracking-[.3em] text-ivoire/55 uppercase">{{ $libelle }} · {{ [1 => 'Très mauvais', 2 => 'Mauvais', 3 => 'Moyen', 4 => 'Bien', 5 => 'Excellent'][$note] }}</p>
                                                <p class="mt-[.8vh] text-[4vh] leading-none" aria-label="{{ $note }} sur 5">
                                                    @for ($k = 1; $k <= 5; $k++)<i class="etoile bi bi-star-fill {{ $k <= $note ? 'pleine' : '' }}" style="--s: {{ $k + $loop->index * 5 }}"></i>@endfor
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                        @break

                    {{-- ── Final : votre date vous attend ── --}}
                    @case('final')
                        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,#4b1f5c_0%,#211527_70%)]"></div>
                        <div class="absolute inset-0" aria-hidden="true">
                            @for ($p = 0; $p < 24; $p++)
                                <span class="paillette" style="left: {{ ($p * 41) % 100 }}%; width: {{ 2 + $p % 3 }}px; height: {{ 2 + $p % 3 }}px; animation-duration: {{ 10 + ($p * 5) % 9 }}s; animation-delay: {{ ($p * 11) % 8 }}s"></span>
                            @endfor
                        </div>
                        <div class="relative grid h-full grid-cols-[1.3fr_.7fr] items-center gap-[5vw] px-[8vw]">
                            <div>
                                <img src="{{ asset('images/q-menu.png') }}" alt="" class="e e-gauche tv-halo h-[12vh]" style="--d: 0">
                                <h2 class="e e-gauche mt-[4vh] font-titre text-[13vh] leading-[.95] font-light" style="--d: 1">Votre date<br><span class="text-or italic">vous attend.</span></h2>
                                <div class="filet mt-[4vh] w-[30vw] origin-left" style="--d: 3"></div>
                                <p class="e e-gauche mt-[4vh] text-[2.6vh] font-light text-ivoire/80" style="--d: 4">Visite des salles, devis et disponibilités : notre équipe vous accueille.</p>
                                @if ($s['telephones'])
                                    <p class="e e-gauche mt-[3vh] flex flex-wrap gap-x-[4vh] gap-y-[1vh] text-[3.4vh] font-medium tracking-wide" style="--d: 5">
                                        @foreach ($s['telephones'] as $tel)<span><i class="bi bi-telephone text-or"></i> {{ $tel }}</span>@endforeach
                                    </p>
                                @endif
                            </div>
                            <div class="e e-zoom flex flex-col items-center text-center" style="--d: 3">
                                <div class="rounded-[3vh] bg-perle p-[2.6vh] shadow-[0_0_8vh_rgb(195_164_119/.35)]">
                                    <div data-qr="{{ $s['lien'] }}" class="size-[30vh] [&>svg]:size-full" aria-label="QR code du site Queen Park"></div>
                                </div>
                                <p class="mt-[3vh] text-[2vh] tracking-[.3em] text-or uppercase">Scannez · découvrez</p>
                                <p class="mt-[.6vh] font-titre text-[4vh]">{{ preg_replace('#^https?://#', '', rtrim(url('/'), '/')) }}</p>
                            </div>
                        </div>
                        @break
                @endswitch
            </section>
        @endforeach
    </main>

    {{-- Repères fixes : logo (sauf ouverture), heure, progression --}}
    <div id="tv-logo" class="pointer-events-none fixed top-[4vh] left-[4vw] z-30 flex items-center gap-[1.4vh] transition-opacity duration-700">
        <img src="{{ asset('images/q-menu.png') }}" alt="" class="h-[6vh]">
        <span class="text-[1.7vh] font-medium tracking-[.45em] text-or uppercase">Queen Park</span>
    </div>
    <div class="pointer-events-none fixed top-[4vh] right-[4vw] z-30 text-right">
        <p id="tv-heure" class="text-[4vh] leading-none font-light tabular-nums">{{ now()->format('H:i') }}</p>
        <p id="tv-date" class="mt-[.6vh] text-[1.5vh] tracking-[.25em] text-ivoire/60 uppercase">{{ ucfirst(now()->translatedFormat('l j F')) }}</p>
    </div>
    <div class="fixed inset-x-[4vw] bottom-[3.5vh] z-30 flex gap-[.6vh]" aria-hidden="true">
        @foreach ($scenes as $s)
            <span class="segment h-[.35vh] flex-1 overflow-hidden rounded-full bg-white/15"><i></i></span>
        @endforeach
    </div>
    <div class="tv-eclair" aria-hidden="true"></div>

    <div class="tv-commandes fixed top-[12vh] right-[4vw] z-40 flex gap-2 transition-opacity duration-500">
        <button type="button" id="tv-plein-ecran" class="rounded-full border border-or bg-nuit/80 px-5 py-2.5 text-sm font-medium text-perle backdrop-blur hover:bg-violet"><i class="bi bi-arrows-fullscreen me-1"></i> Plein écran</button>
        <button type="button" id="tv-suivant" class="rounded-full border border-or bg-nuit/80 px-5 py-2.5 text-sm font-medium text-perle backdrop-blur hover:bg-violet"><i class="bi bi-skip-forward me-1"></i> Suivant</button>
    </div>

    <script>
        (() => {
            const scenes = [...document.querySelectorAll('.sc')];
            const segments = [...document.querySelectorAll('.segment')];
            const eclair = document.querySelector('.tv-eclair');
            const logo = document.getElementById('tv-logo');
            const debut = Date.now();
            let i = -1, minuteur = null, pas = null;

            // Défilé dans la scène (photos, portraits, noms, vignettes) : tous les groupes avancent ensemble
            const defiler = (s) => {
                clearInterval(pas);
                const groupes = [...s.querySelectorAll('.defile, .defile-nom, .vignettes')];
                if (!groupes.length) return;
                let k = 0;
                const montrer = () => groupes.forEach((g) => [...g.children].forEach((el, j) => el.classList.toggle('vu', j === k % g.children.length)));
                montrer();
                pas = setInterval(() => { k++; montrer(); }, +s.dataset.pas);
            };

            // Chiffres qui comptent jusqu'à leur valeur
            const compter = (s) => s.querySelectorAll('[data-compte]').forEach((el) => {
                const fin = +el.dataset.compte, suffixe = el.dataset.suffixe || '', t0 = performance.now() + 900, d = 2200;
                const tour = (t) => {
                    const p = Math.min(1, Math.max(0, (t - t0) / d)), v = Math.round(fin * (1 - Math.pow(1 - p, 4)));
                    el.textContent = v.toLocaleString('fr-FR').replace(/ | /g, ' ') + suffixe;
                    if (p < 1) requestAnimationFrame(tour);
                };
                requestAnimationFrame(tour);
            });

            const aller = (n) => {
                const avant = scenes[i];
                i = n;
                const s = scenes[i];
                clearTimeout(minuteur);
                if (avant && avant !== s) {
                    avant.classList.remove('on');
                    avant.classList.add('sort');
                    setTimeout(() => avant.classList.remove('sort'), 1600);
                }
                s.classList.remove('on', 'sort');
                void s.offsetWidth; // relance les animations de la scène
                s.classList.add('on');
                eclair.classList.remove('passe'); void eclair.offsetWidth; eclair.classList.add('passe');
                logo.style.opacity = s.dataset.type === 'ouverture' ? 0 : 1;
                segments.forEach((g, j) => { g.classList.toggle('fait', j < i); g.classList.remove('en-cours'); });
                void segments[i].offsetWidth;
                segments[i].style.setProperty('--duree', s.dataset.duree + 'ms');
                segments[i].classList.add('en-cours');
                defiler(s);
                compter(s);
                minuteur = setTimeout(suivant, +s.dataset.duree);
            };

            // Fin d'un tour : après 30 minutes, on recharge (nouveaux avis, nouvelles photos), seulement si le serveur répond
            // bien (pas de coupure réseau ni de session expirée qui laisserait une page d'erreur sur la télé)
            const suivant = () => {
                if (i + 1 >= scenes.length && Date.now() - debut > 30 * 60 * 1000) {
                    fetch(location.href, { method: 'HEAD', cache: 'no-store', redirect: 'manual' })
                        .then((r) => (r.ok ? location.reload() : aller(0)))
                        .catch(() => aller(0));
                    return;
                }
                aller((i + 1) % scenes.length);
            };
            aller(0);

            // Heure en direct
            const heure = document.getElementById('tv-heure'), date = document.getElementById('tv-date');
            setInterval(() => {
                const d = new Date();
                heure.textContent = d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
                const j = d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
                date.textContent = j.charAt(0).toUpperCase() + j.slice(1);
            }, 5000);

            // La télé ne se met pas en veille ; plein écran ; les boutons et la souris disparaissent
            const eveil = () => navigator.wakeLock?.request('screen').catch(() => {});
            eveil();
            document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && eveil());
            document.getElementById('tv-plein-ecran').addEventListener('click', () => {
                document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.();
                eveil();
            });
            document.getElementById('tv-suivant').addEventListener('click', () => aller((i + 1) % scenes.length));
            addEventListener('keydown', (e) => e.key === 'ArrowRight' && aller((i + 1) % scenes.length));
            let calme;
            const reveiller = () => { document.body.classList.remove('calme'); clearTimeout(calme); calme = setTimeout(() => document.body.classList.add('calme'), 3000); };
            ['mousemove', 'keydown', 'touchstart'].forEach((ev) => addEventListener(ev, reveiller));
            reveiller();
        })();
    </script>
</body>
</html>
