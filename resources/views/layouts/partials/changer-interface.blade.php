{{-- Super admin : changer d'interface (administration, serveur, partenaires). $style = 'menu' (menu du compte) ou 'barre' (en-tête sombre ou clair) --}}
@php($interfaces = \App\Support\Interfaces::liste(auth()->user()))
@if ($interfaces)
    @if (($style ?? 'menu') === 'menu')
        <div class="mt-1 border-t border-gray-100 px-2 pb-1 pt-2">
            <p class="mb-1 flex items-center gap-3 text-gray-600"><i class="bi bi-arrow-left-right text-base text-qp-700"></i> {{ __('Changer d\'interface') }}</p>
            <div class="grid grid-cols-2 gap-1">
                @foreach ($interfaces as $i)
                    <a href="{{ $i['url'] }}" role="menuitem" @class(['flex items-center gap-1.5 rounded-md px-2 py-1.5 text-xs transition', 'bg-qp-100 font-semibold text-qp-800' => $i['actif'], 'text-gray-700 hover:bg-qp-50 hover:text-qp-800' => ! $i['actif']])>
                        <i class="bi {{ $i['icone'] }}"></i> <span class="truncate" title="{{ __($i['label']) }}">{{ __($i['court']) }}</span></a>
                @endforeach
            </div>
        </div>
    @else
        <div class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
            <button type="button" x-on:click="ouvert = ! ouvert" class="{{ $classeBouton }}" title="Changer d'interface" aria-label="Changer d'interface" x-bind:aria-expanded="ouvert">
                <i class="bi bi-arrow-left-right"></i></button>
            <div x-cloak x-show="ouvert" x-transition.origin.top.right class="absolute right-0 z-50 mt-2 w-64 whitespace-nowrap rounded-xl border border-qp-100 bg-surface p-1.5 text-sm text-gray-800 shadow-xl" role="menu">
                <p class="px-2 pt-1 pb-1.5 text-xs font-semibold tracking-wide text-gray-500 uppercase">Changer d'interface</p>
                @foreach ($interfaces as $i)
                    <a href="{{ $i['url'] }}" role="menuitem" @class(['flex items-center gap-2.5 rounded-lg px-2 py-2', 'bg-qp-100 font-semibold text-qp-800' => $i['actif'], 'hover:bg-qp-50' => ! $i['actif']])>
                        <i class="bi {{ $i['icone'] }} text-qp-700"></i> {{ $i['label'] }}</a>
                @endforeach
            </div>
        </div>
    @endif
@endif
