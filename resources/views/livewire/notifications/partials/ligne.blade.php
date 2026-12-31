{{-- 🔔 Une notification : avatar de l'acteur + symbole de l'action, titre court, repères. Variable : $n (Affichage::preparer). --}}
@php $a = $n['auteur']; $photo = $a?->urlAvatarAffiche(); @endphp
<button type="button" wire:key="notif-{{ $n['id'] }}" wire:click="ouvrir({{ $n['id'] }})" title="{{ $n['action'] }}"
    class="group flex w-full items-start gap-3 rounded-xl px-2.5 py-2 text-start transition hover:bg-qp-50 {{ $n['lu'] ? '' : 'bg-qp-50/70' }}">
    <span class="relative mt-0.5 shrink-0">
        @if ($a || $n['nomAuteur'])
            @if ($photo)
                <img src="{{ $photo }}" alt="" class="size-10 rounded-full object-cover">
            @else
                <span class="inline-flex size-10 items-center justify-center rounded-full bg-[#C3A477] text-sm font-bold text-[#211527]" aria-hidden="true">{{ $a?->initiales ?? mb_strtoupper(mb_substr($n['nomAuteur'], 0, 1)) }}</span>
            @endif
            <span class="absolute -bottom-1 -end-1 inline-flex size-5 items-center justify-center rounded-full text-[10px] text-white ring-2 ring-white {{ $n['couleur'] }}" aria-hidden="true"><i class="bi {{ $n['symbole'] }}"></i></span>
        @else
            <span class="inline-flex size-10 items-center justify-center rounded-full text-base text-white {{ $n['couleur'] }}" aria-hidden="true"><i class="bi {{ $n['symbole'] }}"></i></span>
        @endif
    </span>
    <span class="min-w-0 flex-1">
        <span class="flex items-baseline justify-between gap-2">
            <span class="truncate {{ $n['lu'] ? 'font-medium text-gray-700' : 'font-bold text-gray-900' }}">{{ $n['titre'] }}</span>
            <span class="shrink-0 text-[11px] text-gray-400">{{ $n['quand']->locale('fr')->shortRelativeToNowDiffForHumans() }}</span>
        </span>
        @if ($n['reperes'])
            <span class="mt-0.5 flex flex-wrap gap-x-2.5 gap-y-0.5 text-xs text-gray-600 {{ $n['annulee'] ? 'line-through opacity-70' : '' }}">
                @foreach ($n['reperes'] as $x)
                    <span class="inline-flex items-center gap-1 whitespace-nowrap {{ $x['classe'] ?? '' }}"><i class="bi {{ $x['icone'] }} text-gray-400"></i>@isset($x['avant'])<s class="text-gray-400 decoration-red-500">{{ $x['avant'] }}</s><i class="bi bi-arrow-right text-gray-400"></i>@endisset{{ $x['texte'] }}</span>
                @endforeach
            </span>
        @endif
        @if ($n['texte'])
            <span class="mt-0.5 line-clamp-2 block text-xs text-gray-500">{{ $n['texte'] }}</span>
        @endif
        @if ($n['nomAuteur'])
            <span class="mt-0.5 block text-[11px] font-medium text-qp-700">{{ $a?->nom ?? $n['nomAuteur'] }}</span>
        @endif
    </span>
    @unless ($n['lu'])<span class="mt-2 size-2 shrink-0 rounded-full bg-red-600" aria-label="{{ __('Non lue') }}"></span>@endunless
</button>
