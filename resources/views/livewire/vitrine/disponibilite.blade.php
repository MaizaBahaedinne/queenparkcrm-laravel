@php
    use Illuminate\Support\Carbon;
    $l = app()->getLocale();
    $aucune = $resultats && collect($resultats)->every(fn ($r) => ! $r['journee'] && ! $r['soiree']);
@endphp
<div>
    <x-vitrine.bandeau page="disponibilite" :surtitre="__('vitrine.menu.disponibilite')" :titre="__('vitrine.dispo.titre')" :intro="__('vitrine.dispo.intro')">
        <form wire:submit="$refresh" class="mx-auto mt-10 flex max-w-lg flex-col gap-2 rounded-3xl bg-white/10 p-2 ring-1 ring-white/20 backdrop-blur-md sm:flex-row sm:rounded-full">
            <label for="date-dispo" class="sr-only">{{ __('vitrine.dispo.date') }}</label>
            <div class="flex flex-1 items-center gap-3 rounded-full bg-white px-5 text-slate-700">
                <i class="bi bi-calendar-heart text-lg text-or-500"></i>
                <input id="date-dispo" type="date" wire:model.live="date" min="{{ today()->toDateString() }}" max="{{ today()->addYears(\App\Services\Vitrine\SiteVitrine::MAX_ANNEES)->toDateString() }}" class="w-full bg-transparent py-3.5 text-sm focus:outline-none">
            </div>
            <button type="submit" class="v-bouton-or">{{ __('vitrine.dispo.verifier') }}</button>
        </form>
    </x-vitrine.bandeau>

    <section class="py-16" aria-live="polite">
        <div class="v-conteneur">
            <div wire:loading.delay class="mb-6 w-full text-center text-sm text-slate-400"><i class="bi bi-arrow-repeat inline-block animate-spin"></i></div>

            @if ($etat === 'passe' || $etat === 'loin')
                <p class="mx-auto max-w-xl rounded-2xl bg-amber-50 px-6 py-4 text-center text-amber-800"><i class="bi bi-info-circle"></i> {{ $etat === 'passe' ? __('vitrine.dispo.passe') : __('vitrine.dispo.trop_loin') }}</p>
            @elseif ($etat === 'ok')
                <h2 class="text-center font-titre text-3xl text-marque-900">{{ __('vitrine.dispo.resultat', ['date' => Carbon::parse($date)->translatedFormat('l j F Y')]) }}</h2>
                <div class="v-filet"></div>

                @if ($aucune)
                    <p class="mx-auto mt-10 max-w-xl rounded-2xl bg-marque-50 px-6 py-5 text-center text-marque-800">{{ __('vitrine.dispo.aucune') }}</p>
                @endif

                <div class="mt-12 grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($resultats as $r)
                        @php $s = $r['salle']; $libre = $r['journee'] || $r['soiree']; $partiel = $r['journee'] xor $r['soiree']; @endphp
                        <article wire:key="dispo-{{ $s->id_salle }}-{{ $date }}" class="v-carte animate-monte flex flex-col" style="animation-delay: {{ $loop->index * 90 }}ms">
                            <div class="relative aspect-[16/9] overflow-hidden">
                                <x-vitrine.image :src="$s->photos->first()?->url()" :alt="$s->salle->nom" @class(['grayscale' => ! $libre]) />
                                <span @class(['absolute top-4 rounded-full px-3 py-1 text-xs font-bold ltr:right-4 rtl:left-4', 'bg-emerald-500 text-white' => $libre && ! $partiel, 'bg-amber-500 text-white' => $partiel, 'bg-slate-700/80 text-white' => ! $libre])>
                                    <i class="bi {{ $partiel ? 'bi-circle-half' : ($libre ? 'bi-check-circle-fill' : 'bi-x-circle-fill') }}"></i> {{ $partiel ? __('vitrine.dispo.partiel') : ($libre ? __('vitrine.dispo.libre') : __('vitrine.dispo.prise')) }}</span>
                            </div>
                            <div class="flex flex-1 flex-col p-6">
                                <h3 class="font-titre text-2xl text-marque-900">{{ $s->salle->nom }}</h3>
                                <ul class="mt-4 space-y-2 text-sm">
                                    @foreach (['journee', 'soiree'] as $creneau)
                                        <li class="flex items-center justify-between gap-3 rounded-xl px-4 py-2.5 {{ $r[$creneau] ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-50 text-slate-400' }}">
                                            <span>{{ __("vitrine.dispo.$creneau") }}</span>
                                            <span class="font-semibold"><i class="bi {{ $r[$creneau] ? 'bi-check-lg' : 'bi-dash-lg' }}"></i> {{ $r[$creneau] ? __('vitrine.dispo.libre') : __('vitrine.dispo.prise') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($libre)
                                    <a href="{{ route('vitrine.devis', ['date' => $date, 'salle' => $s->id_salle]) }}" class="v-bouton-or mt-6"><i class="bi bi-envelope-paper-heart"></i> {{ __('vitrine.dispo.reserver') }}</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="mt-10 text-center text-sm text-slate-400"><i class="bi bi-info-circle"></i> {{ __('vitrine.dispo.note') }}</p>
            @else
                <div class="mx-auto max-w-md text-center text-slate-400">
                    <i class="bi bi-calendar2-heart text-6xl text-or-300"></i>
                    <p class="mt-4">{{ __('vitrine.dispo.choisir') }}</p>
                </div>
            @endif
        </div>
    </section>
</div>
