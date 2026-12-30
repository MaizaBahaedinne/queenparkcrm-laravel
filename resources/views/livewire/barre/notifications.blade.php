@php
    $nonLues = $this->nonLues;
@endphp
<div wire:poll.30s.visible class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert" x-bind:aria-expanded="ouvert"
        class="qp-bouton-icone relative size-10 {{ $nonLues || $totalAFaire ? 'text-amber-500' : 'text-slate-500' }}"
        aria-label="{{ __('Notifications') }}{{ $nonLues ? ' : '.__(':nombre non lue(s)', ['nombre' => $nonLues]) : '' }}" title="{{ __('Notifications') }}">
        <i class="bi {{ $nonLues || $totalAFaire ? 'bi-bell-fill' : 'bi-bell' }} text-lg"></i>
        @if ($nonLues)
            <span class="absolute -end-1 -top-1 min-w-5 rounded-full border-2 border-white bg-red-600 px-1 text-center text-xs font-bold text-white">{{ $nonLues > 99 ? '99+' : $nonLues }}</span>
        @elseif ($totalAFaire)
            <span class="absolute -end-1 -top-1 min-w-5 rounded-full border-2 border-white bg-amber-500 px-1 text-center text-xs font-bold text-white">{{ $totalAFaire > 99 ? '99+' : $totalAFaire }}</span>
        @endif
    </button>

    <div x-cloak x-show="ouvert" x-transition.origin.top.right class="fixed inset-x-2 top-16 z-40 sm:absolute sm:inset-x-auto sm:top-auto sm:end-0 sm:mt-2 max-h-[75vh] sm:w-[26rem] overflow-y-auto rounded-2xl border border-qp-100 bg-surface p-2 text-sm shadow-xl">
        <div class="flex items-center justify-between gap-2 px-2 pb-2 pt-1">
            <p class="text-base font-bold text-qp-900">{{ __('Notifications') }}</p>
            <span class="flex items-center gap-1">
                @if ($nonLues && $onglet === 'activite')
                    <button type="button" wire:click="toutLu" class="qp-bouton-icone size-8 text-qp-700" title="{{ __('Tout marquer comme lu') }}" aria-label="{{ __('Tout marquer comme lu') }}"><i class="bi bi-check2-all"></i></button>
                @endif
                @unless (auth()->user()->estPartenaire())
                    <a href="{{ route('notifications.reglages') }}" wire:navigate class="qp-bouton-icone size-8 text-qp-700" title="Réglages" aria-label="Réglages"><i class="bi bi-gear"></i></a>
                @endunless
            </span>
        </div>

        @if ($aFaire)
            <div class="mb-1 flex gap-1 rounded-lg bg-gray-100 p-1 text-xs font-semibold" role="tablist">
                <button type="button" wire:click="$set('onglet', 'activite')" role="tab" aria-selected="{{ $onglet === 'activite' ? 'true' : 'false' }}"
                    class="flex-1 rounded-md px-2 py-1 {{ $onglet === 'activite' ? 'bg-white text-qp-800 shadow-sm' : 'text-gray-600' }}">
                    Activité @if ($nonLues)<span class="rounded-full bg-red-600 px-1.5 text-white">{{ $nonLues }}</span>@endif
                </button>
                <button type="button" wire:click="$set('onglet', 'a_faire')" role="tab" aria-selected="{{ $onglet === 'a_faire' ? 'true' : 'false' }}"
                    class="flex-1 rounded-md px-2 py-1 {{ $onglet === 'a_faire' ? 'bg-white text-qp-800 shadow-sm' : 'text-gray-600' }}">
                    À faire @if ($totalAFaire)<span class="rounded-full bg-amber-500 px-1.5 text-white">{{ $totalAFaire }}</span>@endif
                </button>
            </div>
        @endif

        @if ($onglet === 'activite')
            <div class="space-y-0.5">
                @forelse ($activite as $n)
                    @include('livewire.notifications.partials.ligne', ['n' => $n])
                @empty
                    <p class="px-2 py-6 text-center text-gray-500"><i class="bi bi-check2-circle text-emerald-600"></i> {{ __('Aucune activité pour le moment.') }}</p>
                @endforelse
            </div>
            <a href="{{ route('notifications') }}" wire:navigate class="mt-1 block rounded-lg px-2 py-2 text-center text-xs font-semibold text-qp-700 hover:bg-qp-50">{{ __('Voir toutes les notifications') }} <i class="bi bi-arrow-right"></i></a>
        @else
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
        @endif
    </div>
</div>
