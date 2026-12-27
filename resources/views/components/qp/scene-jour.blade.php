{{-- « Événement du jour » des espaces de service : fond noir animé, nom du couple en or, compte à rebours jusqu'au début.
     evenements : liste de ['titre', 'date', 'debut' (« 20:00 » ou null), 'fin', 'lieu'] pour aujourd'hui ;
     prochain : le prochain événement (même forme) quand il n'y a rien aujourd'hui. Le slot affiche les cartes détaillées.
     Clé facultative 'photo' (URL) : photo de fond (la salle, le service), sous un voile sombre pour garder le texte lisible. --}}
@props(['evenements' => [], 'prochain' => null, 'vide' => __('Aucun événement prévu pour le moment.'), 'titre' => __('Événement du jour'), 'titreProchain' => null])
@php
    use Illuminate\Support\Carbon;

    // date + heure → début / fin (une fin avant le début passe au lendemain ; sans fin : 5 h après le début)
    $moment = function (array $e): array {
        $jour = Carbon::parse($e['date'])->startOfDay();
        $h = fn ($v) => $v && preg_match('/^(\d{1,2}):(\d{2})/', (string) $v, $m) && "$m[1]:$m[2]" !== '00:00' ? [(int) $m[1], (int) $m[2]] : null;
        $debut = ($hd = $h($e['debut'] ?? null)) ? $jour->copy()->setTime(...$hd) : null;
        $fin = ($hf = $h($e['fin'] ?? null)) ? $jour->copy()->setTime(...$hf) : null;
        if ($debut && $fin && $fin->lte($debut)) {
            $fin->addDay();
        }

        return $e + ['jour' => $jour, 'debutA' => $debut, 'finA' => $fin ?? ($debut ? $debut->copy()->addHours(5) : $jour->copy()->endOfDay())];
    };
    $evenements = collect($evenements)->map($moment)->values();
    $maintenant = now();
    // l'événement mis en avant : le prochain à commencer, sinon celui en cours, sinon le dernier
    $cible = $evenements->first(fn ($e) => $e['debutA']?->gt($maintenant))
        ?? $evenements->first(fn ($e) => $e['finA']->gt($maintenant))
        ?? $evenements->last();
    $modeProchain = ! $cible && $prochain;
    if ($modeProchain) {
        $cible = $moment($prochain);
        $cible['debutA'] ??= $cible['jour'];
    }
    $autres = $evenements->count() - 1;
    $iso = fn (?Carbon $d) => $d?->toIso8601String();
    $reste = $cible && $cible['debutA'] ? max(0, (int) $maintenant->diffInSeconds($cible['debutA'], false)) : 0;
    $deux = fn (int $n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    // état au chargement (le navigateur le met ensuite à jour chaque seconde) : on masque d'emblée ce qui ne s'applique pas
    $etat = ! $cible ? null : (! $cible['debutA'] ? 'jour' : ($maintenant->lt($cible['debutA']) ? 'avant' : ($maintenant->lt($cible['finA']) ? 'encours' : 'fini')));
    $cache = fn (string $e) => $etat === $e ? '' : 'x-cloak';
@endphp
<section aria-labelledby="titre-jour" {{ $attributes->class('qp-scene relative isolate overflow-hidden rounded-3xl bg-[#0c090e] text-white shadow-xl shadow-marque-950/30 ring-1 ring-white/10') }}>
    @if (! empty($cible['photo']))
        <img src="{{ $cible['photo'] }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-50" loading="lazy">
        <span class="absolute inset-0 -z-10 bg-gradient-to-r rtl:bg-gradient-to-l from-[#0c090e] via-[#0c090e]/85 to-[#0c090e]/55"></span>
    @endif
    <span class="qp-scene-halo qp-scene-halo-1"></span>
    <span class="qp-scene-halo qp-scene-halo-2"></span>
    <span class="qp-scene-etincelles"></span>

    <div class="relative p-5 sm:p-7"
        @if ($cible)
        x-data="{
            debut: Date.parse(@js($iso($cible['debutA']))), fin: Date.parse(@js($iso($cible['finA']))), maintenant: Date.now(), minuteur: null,
            init() { this.minuteur = setInterval(() => this.maintenant = Date.now(), 1000) },
            destroy() { clearInterval(this.minuteur) },
            get etat() { return isNaN(this.debut) ? 'jour' : (this.maintenant < this.debut ? 'avant' : (this.maintenant < this.fin ? 'encours' : 'fini')) },
            get reste() { return Math.max(0, Math.floor((this.debut - this.maintenant) / 1000)) },
            get j() { return Math.floor(this.reste / 86400) },
            get h() { return String(Math.floor(this.reste % 86400 / 3600)).padStart(2, '0') },
            get m() { return String(Math.floor(this.reste % 3600 / 60)).padStart(2, '0') },
            get s() { return String(this.reste % 60).padStart(2, '0') },
        }"
        @endif>
        <h2 id="titre-jour" class="flex items-center gap-2.5 text-[11px] font-semibold tracking-[.28em] text-[#C3A477] uppercase">
            <span class="relative flex size-2">
                <span class="absolute inline-flex size-full animate-ping rounded-full bg-[#C3A477] opacity-70"></span>
                <span class="relative inline-flex size-2 rounded-full bg-[#C3A477]"></span>
            </span>
            {{ $titre }}
        </h2>

        @if (! $cible)
            <div class="mt-4 flex items-center gap-4">
                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-white/5 text-xl text-[#C3A477] ring-1 ring-white/10"><i class="bi bi-moon-stars"></i></span>
                <div>
                    <p class="font-serif text-2xl">{{ __('Pas d\'événement aujourd\'hui') }}</p>
                    <p class="text-sm text-white/55">{{ $vide }}</p>
                </div>
            </div>
        @else
            <div class="mt-4 grid gap-6 md:grid-cols-[1fr_auto] md:items-end">
                <div class="min-w-0">
                    @if ($modeProchain)
                        <p class="text-sm text-white/55">@if ($titreProchain){{ $titreProchain }}@else {{ __('Pas d\'événement aujourd\'hui · prochain :') }}@endif</p>
                    @endif
                    @if (! empty($cible['type']))
                        @php
                            $iconeType = ['Mariage' => 'bi-heart-fill', 'Fiançailles' => 'bi-gem', 'Henna' => 'bi-flower1', 'Outiya' => 'bi-stars', 'Réception' => 'bi-cup-straw'][$cible['type']] ?? 'bi-calendar-event';
                        @endphp
                        <span class="mb-2 inline-flex items-center gap-1.5 rounded-full border border-[#C3A477]/45 bg-[#C3A477]/10 px-3 py-1 text-xs font-semibold tracking-wider text-[#E9D7B5] uppercase">
                            <i class="bi {{ $iconeType }} text-[#C3A477]"></i> {{ __($cible['type']) }}
                        </span>
                    @endif
                    <p class="qp-texte-or truncate font-serif text-3xl leading-tight sm:text-4xl">{{ $cible['titre'] }}</p>
                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-white/65">
                        <span><i class="bi bi-calendar3 text-[#C3A477]"></i> {{ $modeProchain ? '' : __('Aujourd\'hui,').' ' }}{{ \App\Support\Format::date($cible['jour'], 'l j F') }}</span>
                        @if (! empty($cible['debut']) && $cible['debutA'] && $cible['debutA']->format('H:i') !== '00:00')
                            <span><i class="bi bi-clock text-[#C3A477]"></i> {{ $cible['debutA']->format('H:i') }}@if (! empty($cible['fin'])) – {{ $cible['finA']->format('H:i') }}@endif</span>
                        @endif
                        @if (! empty($cible['lieu']))
                            <span><i class="bi bi-geo-alt text-[#C3A477]"></i> {{ $cible['lieu'] }}</span>
                        @endif
                    </p>
                    @if ($autres > 0)
                        <p class="mt-2 text-xs font-semibold text-white/45">+ {{ $autres }} {{ $autres > 1 ? __('autres événements aujourd\'hui') : __('autre événement aujourd\'hui') }}</p>
                    @endif
                </div>

                {{-- Compte à rebours --}}
                <div class="min-w-0" aria-live="off">
                    <p class="mb-2 text-[11px] font-semibold tracking-[.2em] text-white/50 uppercase md:text-end">
                        <span {{ $cache('avant') }} x-show="etat === 'avant'">{{ __('Début dans') }}</span>
                        <span {{ $cache('encours') }} x-show="etat === 'encours'" class="text-emerald-300"><i class="bi bi-broadcast"></i> {{ __('En cours · fin prévue :heure', ['heure' => $cible['finA']->format('H:i')]) }}</span>
                        <span {{ $cache('fini') }} x-show="etat === 'fini'">{{ __('Terminé · bonne soirée !') }}</span>
                        <span {{ $cache('jour') }} x-show="etat === 'jour'">{{ __('Aujourd\'hui') }}</span>
                    </p>
                    <div {{ $cache('avant') }} x-show="etat === 'avant'" class="flex gap-2 sm:gap-3" role="timer" aria-label="{{ __('Compte à rebours avant le début') }}">
                        @php
                            $cases = [['j', intdiv($reste, 86400), __('jours')], ['h', $deux(intdiv($reste % 86400, 3600)), __('heures')], ['m', $deux(intdiv($reste % 3600, 60)), __('min')], ['s', $deux($reste % 60), __('sec')]];
                        @endphp
                        @foreach ($cases as [$cle, $valeur, $libelle])
                            <div @if ($cle === 'j') x-show="j > 0" @if ($valeur === 0) x-cloak @endif @endif
                                class="qp-case-compte flex w-16 flex-col items-center rounded-2xl bg-white/[.06] px-2 py-2.5 ring-1 ring-white/10 backdrop-blur-sm sm:w-[4.5rem] {{ $cle === 's' ? 'qp-case-secondes' : '' }}">
                                <span class="font-serif text-3xl leading-none text-[#E9D7B5] tabular-nums sm:text-4xl" x-text="{{ $cle }}">{{ $valeur }}</span>
                                <span class="mt-1 text-[10px] font-semibold tracking-widest text-white/45 uppercase">{{ $libelle }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div {{ $cache('encours') }} x-show="etat === 'encours'" class="flex items-center gap-3 rounded-2xl bg-emerald-400/10 px-4 py-3 ring-1 ring-emerald-300/25">
                        <span class="relative flex size-3"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-300 opacity-70"></span><span class="relative inline-flex size-3 rounded-full bg-emerald-300"></span></span>
                        <span class="font-semibold text-emerald-100">{{ __('La fête a commencé') }}</span>
                    </div>
                </div>
            </div>
        @endif

        @if (trim((string) $slot) !== '')
            <div class="mt-6 space-y-3">{{ $slot }}</div>
        @endif
    </div>
</section>
