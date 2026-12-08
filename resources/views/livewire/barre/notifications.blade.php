<div wire:poll.60s.visible class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert" x-bind:aria-expanded="ouvert"
        class="relative flex size-10 items-center justify-center rounded-full border border-qp-100 bg-white shadow-sm transition hover:bg-qp-50 {{ $total ? 'text-amber-600' : 'text-qp-700' }}"
        aria-label="Notifications{{ $total ? ' : '.$total : '' }}" title="Notifications">
        <i class="bi {{ $total ? 'bi-bell-fill' : 'bi-bell' }} text-lg"></i>
        @if ($total)<span class="absolute -right-1 -top-1 min-w-5 rounded-full border-2 border-white bg-red-600 px-1 text-center text-xs font-bold text-white">{{ $total > 99 ? '99+' : $total }}</span>@endif
    </button>

    <div x-cloak x-show="ouvert" x-transition.origin.top.right class="fixed inset-x-2 top-16 z-40 sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 max-h-[75vh] sm:w-96 overflow-y-auto rounded-xl border border-qp-100 bg-white p-2 text-sm shadow-xl">
        <p class="px-2 pb-1 font-bold text-qp-900"><i class="bi bi-bell-fill"></i> Notifications</p>
        @php $rien = true; @endphp
        @foreach ($groupes as $g)
            @continue($g['total'] === 0)
            @php $rien = false; @endphp
            <div wire:key="groupe-{{ $g['cle'] }}" class="mt-1 border-t border-gray-100 pt-2">
                <div class="flex items-center justify-between px-2 pb-1">
                    <p class="text-xs font-bold {{ $g['couleur'] }}"><i class="bi {{ $g['icone'] }}"></i> {{ $g['titre'] }} <span class="rounded-full bg-gray-100 px-1.5 text-gray-700">{{ $g['total'] }}</span></p>
                    @if ($g['lien'])<a href="{{ $g['lien'] }}" wire:navigate class="text-xs font-semibold text-qp-700 hover:underline">Tout voir</a>@endif
                </div>
                @foreach ($g['elements'] as $i => $e)
                    <a wire:key="{{ $g['cle'] }}-{{ $i }}" href="{{ $e['lien'] }}" wire:navigate class="block rounded-lg px-2 py-1.5 hover:bg-qp-50">
                        <span class="font-semibold">@if ($e['urgent'])<i class="bi bi-exclamation-circle-fill text-red-600"></i> @endif{{ $e['titre'] }}</span>
                        <span class="block text-xs text-gray-500">{{ $e['detail'] }}</span>
                    </a>
                @endforeach
                @if ($g['total'] > count($g['elements']))<p class="px-2 pb-1 text-xs text-gray-500">… et {{ $g['total'] - count($g['elements']) }} de plus</p>@endif
            </div>
        @endforeach
        @if ($rien)
            <p class="px-2 py-3 text-gray-500"><i class="bi bi-check2-circle text-emerald-600"></i> Rien à signaler.</p>
        @endif
    </div>
</div>
