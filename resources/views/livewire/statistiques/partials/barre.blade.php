{{-- Une barre horizontale (une seule couleur) : $libelle, $valeur, $max, $texte (valeur affichée), $icone?, $titre? (survol), $alerte? --}}
@php $largeur = $max > 0 ? max($valeur > 0 ? 2 : 0, round(100 * $valeur / $max)) : 0; @endphp
<div class="group grid grid-cols-[minmax(0,11rem)_1fr] items-center gap-3 rounded-lg px-1 py-1 hover:bg-qp-50 sm:grid-cols-[minmax(0,14rem)_1fr]" title="{{ $titre ?? $libelle.' : '.$texte }}">
    <span class="truncate text-sm text-gray-700">@if (! empty($icone))<i class="bi {{ $icone }} me-1 text-gray-400"></i>@endif{{ $libelle }}</span>
    <span class="flex items-center gap-2">
        <span class="h-3 flex-1 overflow-hidden rounded-r bg-gray-100">
            <span class="block h-full rounded-r-[4px] bg-qp-600 transition-all group-hover:bg-qp-700" style="width: {{ $largeur }}%"></span>
        </span>
        <span class="w-28 shrink-0 text-end text-xs font-semibold tabular-nums {{ ($alerte ?? false) ? 'text-amber-700' : 'text-gray-700' }}">{{ $texte }}</span>
    </span>
</div>
