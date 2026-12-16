@php
    use Illuminate\Support\Carbon;
    $l = app()->getLocale();
    $aucune = $resultats && collect($resultats)->every(fn ($r) => ! in_array(true, $r['creneaux'], true));
    $heure = fn (string $h) => $h === '23:59' ? __('vitrine.dispo.minuit') : ((int) substr($h, 0, 2)).'h'.(substr($h, 3, 2) === '00' ? '' : substr($h, 3, 2));
@endphp
<div>
    <x-vitrine.bandeau page="disponibilite" :surtitre="__('vitrine.menu.disponibilite')" :titre="__('vitrine.dispo.titre')" :intro="__('vitrine.dispo.intro')">
        <form wire:submit="$refresh" class="mt-9 max-w-md">
            <label for="date-dispo" class="v-etiquette text-or-300">{{ __('vitrine.dispo.date') }}</label>
            <div class="mt-3 flex items-end gap-4 border-b border-perle/40 pb-3 focus-within:border-or-300">
                <input id="date-dispo" type="date" wire:model.live="date" min="{{ today()->toDateString() }}" max="{{ today()->addYears(\App\Services\Vitrine\SiteVitrine::MAX_ANNEES)->toDateString() }}" class="w-full bg-transparent font-titre text-3xl text-perle [color-scheme:dark] focus:outline-none">
                <button type="submit" class="v-bouton-or shrink-0">{{ __('vitrine.dispo.verifier') }}</button>
            </div>
        </form>
    </x-vitrine.bandeau>

    <section class="py-20 lg:py-28" aria-live="polite">
        <div class="v-conteneur">
            <div wire:loading.delay class="mb-6 w-full text-sm text-marque-950/45"><i class="bi bi-arrow-repeat inline-block animate-spin"></i></div>

            @if ($etat === 'passe' || $etat === 'loin')
                <p class="v-chapeau max-w-2xl border-s-2 border-or-400 ps-6">{{ $etat === 'passe' ? __('vitrine.dispo.passe') : __('vitrine.dispo.trop_loin') }}</p>
            @elseif ($etat === 'ok')
                <p class="v-surtitre">{{ __('vitrine.menu.disponibilite') }}</p>
                <h2 class="v-titre mt-7 first-letter:uppercase">{{ __('vitrine.dispo.resultat', ['date' => Carbon::parse($date)->translatedFormat('l j F Y')]) }}</h2>

                @if ($aucune)
                    <p class="v-chapeau mt-10 max-w-2xl border-s-2 border-or-400 ps-6">{{ __('vitrine.dispo.aucune') }}</p>
                @endif

                {{-- Une rangée par salle : photo, nom, les deux réceptions de la journée, et la suite --}}
                <div class="mt-14 border-t border-marque-950/12">
                    @foreach ($resultats as $r)
                        @php $s = $r['salle']; $nbLibres = count(array_filter($r['creneaux'])); $libre = $nbLibres > 0; $partiel = $libre && $nbLibres < count($r['creneaux']); @endphp
                        <article wire:key="dispo-{{ $s->id_salle }}-{{ $date }}" class="grid animate-monte items-center gap-6 border-b border-marque-950/12 py-8 sm:grid-cols-[11rem_1fr] lg:grid-cols-[14rem_1fr_1.2fr_auto] lg:gap-10" style="animation-delay: {{ $loop->index * 90 }}ms">
                            <div class="aspect-[4/3] overflow-hidden bg-ivoire">
                                <x-vitrine.image :src="$s->photos->first()?->url()" :alt="$s->salle->nom" @class(['v-photo', 'grayscale opacity-60' => ! $libre]) />
                            </div>
                            <div>
                                <p @class(['v-etiquette', 'text-emerald-700' => $libre && ! $partiel, 'text-or-700' => $partiel, 'text-marque-950/40' => ! $libre])>
                                    <span @class(['me-2 inline-block size-1.5 rounded-full align-middle', 'bg-emerald-600' => $libre && ! $partiel, 'bg-or-500' => $partiel, 'bg-marque-950/30' => ! $libre])></span>{{ $partiel ? __('vitrine.dispo.partiel') : ($libre ? __('vitrine.dispo.libre') : __('vitrine.dispo.prise')) }}</p>
                                <h3 class="mt-2 font-titre text-3xl font-light text-marque-950 sm:text-4xl">{{ $s->salle->nom }}</h3>
                            </div>
                            <dl class="grid grid-cols-2 gap-y-3 text-sm sm:col-span-2 lg:col-span-1">
                                @foreach ($creneaux as $cle => $c)
                                    <div class="border-marque-950/12 py-2 {{ $loop->odd ? 'pe-4' : 'border-s ps-5' }}">
                                        <dt class="v-etiquette text-marque-950/45">{{ $c['nom'] }} <span class="block font-normal normal-case tracking-normal">{{ $heure($c['debut']) }} – {{ $heure($c['fin']) }}</span></dt>
                                        <dd @class(['mt-1.5 font-titre text-xl', 'text-marque-950' => $r['creneaux'][$cle], 'text-marque-950/35 line-through decoration-1' => ! $r['creneaux'][$cle]])>{{ $r['creneaux'][$cle] ? __('vitrine.dispo.libre') : __('vitrine.dispo.prise') }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            <div class="sm:col-span-2 lg:col-span-1">
                                @if ($libre)
                                    <a href="{{ route('vitrine.devis', ['date' => $date, 'salle' => $s->id_salle]) }}" class="v-bouton">{{ __('vitrine.dispo.reserver') }}</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="mt-8 text-sm text-marque-950/50"><i class="bi bi-info-circle"></i> {{ __('vitrine.dispo.note') }}</p>
            @else
                <div class="grid gap-12 lg:grid-cols-12 lg:items-center">
                    <p class="v-titre lg:col-span-6">{{ __('vitrine.dispo.choisir') }}</p>
                    <ol class="border-t border-marque-950/12 lg:col-span-5 lg:col-start-8">
                        @foreach (app(\App\Services\Vitrine\SiteVitrine::class)->salles() as $s)
                            <li class="flex items-baseline gap-5 border-b border-marque-950/12 py-5"><span class="v-romain text-2xl">{{ ['I', 'II', 'III', 'IV', 'V', 'VI'][$loop->index] ?? $loop->iteration }}</span><span class="font-titre text-2xl text-marque-950">{{ $s->salle->nom }}</span>@if ($s->capacite)<span class="ms-auto text-xs text-marque-950/50">{{ __('vitrine.salles.jusqu_a', ['n' => $s->capacite]) }}</span>@endif</li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
    </section>
</div>
