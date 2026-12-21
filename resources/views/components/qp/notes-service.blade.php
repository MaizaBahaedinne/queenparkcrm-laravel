@props(['notes'])
{{-- Notes de la direction pour ce service : les nouvelles en premier plan, avec « J'ai lu ». --}}
@php
    $styles = [
        'urgente' => ['border-s-red-600', 'bg-red-50 text-red-700', 'Urgent', 'bi-exclamation-octagon-fill text-red-600'],
        'importante' => ['border-s-amber-500', 'bg-amber-50 text-amber-800', 'Important', 'bi-exclamation-triangle-fill text-amber-500'],
        'normale' => ['border-s-marque-600', 'bg-marque-50 text-marque-800', null, 'bi-info-circle-fill text-marque-600'],
    ];
    $nouvelles = $notes->where('lue', false)->count();
@endphp
@if ($notes->isNotEmpty())
    <section x-data="{ tout: false }" aria-labelledby="titre-notes" class="space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <h2 id="titre-notes" class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase">
                <i class="bi bi-megaphone"></i> Notes de la direction
                @if ($nouvelles)<span class="rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold tracking-normal text-white normal-case">{{ $nouvelles }} nouvelle{{ $nouvelles > 1 ? 's' : '' }}</span>@endif
            </h2>
            @if ($notes->count() > 3)
                <button type="button" x-on:click="tout = !tout" class="text-sm font-semibold text-marque-700 hover:underline" x-text="tout ? 'Réduire' : 'Tout voir ({{ $notes->count() }})'"></button>
            @endif
        </div>
        @foreach ($notes as $n)
            @php([$bord, $badge, $libelle, $icone] = $styles[$n->importance] ?? $styles['normale'])
            <article wire:key="note-service-{{ $n->id }}" @if ($loop->index >= 3) x-show="tout" x-cloak @endif
                     class="flex gap-3 rounded-xl border border-s-4 border-trait {{ $bord }} bg-surface p-4 shadow-sm">
                <i class="bi {{ $icone }} mt-0.5 text-lg"></i>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-semibold text-gray-900">{{ $n->titre }}</h3>
                        @if ($n->epinglee)<i class="bi bi-pin-angle-fill text-marque-700" title="Épinglée"></i>@endif
                        @if ($libelle)<span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $badge }}">{{ $libelle }}</span>@endif
                        @unless ($n->lue)<span class="rounded-full bg-red-600 px-2 py-0.5 text-[11px] font-bold text-white">Nouveau</span>@endunless
                    </div>
                    @if ($n->texte)
                        <p class="mt-1 text-sm whitespace-pre-line text-gray-700">{{ $n->texte }}</p>
                    @endif
                    <p class="mt-1.5 text-xs text-slate-400">{{ $n->created_at?->locale('fr')->translatedFormat('j F Y') }}</p>
                </div>
                @unless ($n->lue)
                    <button type="button" wire:click="noteLue({{ $n->id }})" class="self-start rounded-lg border border-trait px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-marque-50 hover:text-marque-800">
                        <i class="bi bi-check2"></i> J'ai lu
                    </button>
                @endunless
            </article>
        @endforeach
    </section>
@endif
