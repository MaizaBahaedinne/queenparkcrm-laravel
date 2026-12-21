@php
    $nonLues = $this->nonLues;
    $pastilles = ['urgente' => 'bg-red-600', 'importante' => 'bg-amber-500', 'normale' => 'bg-marque-400'];
@endphp
<div wire:poll.60s.visible class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert; if (ouvert && {{ $nonLues }} > 0) $wire.toutLu()" x-bind:aria-expanded="ouvert"
        class="qp-bouton-icone relative size-10 {{ $nonLues ? 'text-marque-700' : 'text-slate-500' }}"
        aria-label="Notes de la direction{{ $nonLues ? ' : '.$nonLues.' nouvelle(s) note(s)' : '' }}" title="{{ $icone === 'bell' ? 'Notifications' : 'Notes de la direction' }}">
        <i class="bi bi-{{ $icone === 'bell' ? 'bell' : 'megaphone' }}{{ $nonLues ? '-fill' : '' }} text-lg"></i>
        @if ($nonLues)
            <span class="absolute -right-1 -top-1 min-w-5 rounded-full border-2 border-surface bg-red-600 px-1 text-center text-xs font-bold text-white">{{ $nonLues > 99 ? '99+' : $nonLues }}</span>
        @endif
    </button>

    <div x-cloak x-show="ouvert" x-transition.origin.top.right class="fixed inset-x-2 top-16 z-40 max-h-[75vh] overflow-y-auto rounded-xl border border-qp-100 bg-surface p-2 text-sm shadow-xl sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-96">
        <p class="px-2 pt-1 pb-2 font-bold text-gray-900">Notes de la direction</p>
        @forelse ($this->notes as $n)
            <div wire:key="cloche-{{ $n->id }}" class="flex gap-3 rounded-lg px-2 py-2.5 {{ $n->lue ? '' : 'bg-marque-50/70' }}">
                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $pastilles[$n->importance] ?? $pastilles['normale'] }}" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-gray-900">
                        @if ($n->epinglee)<i class="bi bi-pin-angle-fill text-marque-700"></i>@endif
                        {{ $n->titre }}
                    </p>
                    @if ($n->texte)
                        <p class="mt-0.5 line-clamp-3 whitespace-pre-line text-gray-600">{{ $n->texte }}</p>
                    @endif
                    <p class="mt-1 text-xs text-gray-400">{{ $n->created_at?->locale('fr')->diffForHumans() }}</p>
                </div>
            </div>
        @empty
            <div class="px-2 py-8 text-center text-gray-500">
                <i class="bi bi-bell-slash block text-3xl opacity-40"></i>
                <p class="mt-2">Aucune note pour le moment.</p>
            </div>
        @endforelse
    </div>
</div>
