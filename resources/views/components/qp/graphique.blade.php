@props(['id', 'spec', 'titre' => null, 'icone' => 'bi-bar-chart-line', 'teinte' => 'bg-qp-50 text-qp-700', 'hauteur' => 'h-72'])
{{-- hauteur : classe Tailwind (h-72) ou nombre de pixels (pour une liste de longueur variable) --}}
{{--
    Carte avec un graphique Chart.js (resources/js/graphique-stats.js) : il dessine seulement les chiffres reçus.
    La clé change avec les chiffres → Livewire remplace la carte et le graphique est redessiné.
--}}
<section wire:key="graphique-{{ $id }}-{{ md5(json_encode($spec)) }}" {{ $attributes->merge(['class' => 'qp-carte break-inside-avoid']) }}>
    @if ($titre)
        <x-qp.entete-carte :titre="$titre" :icone="$icone" :teinte="$teinte">{{ $slot }}</x-qp.entete-carte>
    @endif
    <div class="px-4 pt-2 pb-4">
        <div x-data="graphiqueStats(@js($spec))" @if (is_int($hauteur)) class="relative" style="height: {{ $hauteur }}px" @else class="relative {{ $hauteur }}" @endif>
            <canvas x-ref="toile" role="img" aria-label="{{ $titre ?? 'Graphique' }}"></canvas>
        </div>
    </div>
</section>
