<div wire:poll.30s.visible class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert" x-bind:aria-expanded="ouvert"
        class="relative flex size-10 items-center justify-center rounded-full border border-qp-100 bg-white text-qp-700 shadow-sm transition hover:bg-qp-50"
        aria-label="Messages des clients{{ $nonLus ? ' : '.$nonLus.' non lus' : '' }}" title="Messages des clients">
        <i class="bi {{ $nonLus ? 'bi-chat-dots-fill' : 'bi-chat-dots' }} text-lg"></i>
        @if ($nonLus)<span class="absolute -right-1 -top-1 min-w-5 rounded-full border-2 border-white bg-amber-400 px-1 text-center text-xs font-bold text-qp-900">{{ $nonLus > 99 ? '99+' : $nonLus }}</span>@endif
    </button>

    <div x-cloak x-show="ouvert" x-transition.origin.top.right class="fixed inset-x-2 top-16 z-40 sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 max-h-[75vh] sm:w-96 overflow-y-auto rounded-xl border border-qp-100 bg-white p-2 text-sm shadow-xl">
        <div class="flex items-center justify-between px-2 pb-1">
            <p class="font-bold text-qp-900"><i class="bi bi-chat-dots-fill"></i> Messages des clients</p>
            <a href="{{ route('messages') }}" wire:navigate class="text-xs font-semibold text-qp-700 hover:underline">Tout voir</a>
        </div>
        @forelse ($discussions as $d)
            @php $dernier = $d->dernier; @endphp
            <a wire:key="disc-{{ $d->id_reservation }}" href="{{ route('messages.discussion', $d->id_reservation) }}" wire:navigate class="flex gap-2 rounded-lg px-2 py-2 hover:bg-qp-50">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-qp-100 text-xs font-bold text-qp-800">{{ mb_strtoupper(mb_substr($d->noms_maries ?: $d->nom_client ?: '?', 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center justify-between gap-2">
                        <b class="truncate">{{ $d->noms_maries ?: trim($d->prenom_client.' '.$d->nom_client) }}</b>
                        <span class="shrink-0 text-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($d->derniere)->isToday() ? \Illuminate\Support\Carbon::parse($d->derniere)->format('H:i') : \Illuminate\Support\Carbon::parse($d->derniere)->format('d/m') }}</span>
                    </span>
                    <span class="block truncate text-gray-600">
                        @if ($dernier?->auteur === 'admin')<span class="text-gray-400">Vous :</span>@endif
                        {{ \Illuminate\Support\Str::limit(trim((string) $dernier?->message), 70) ?: (($dernier?->fichiers_count ?? 0) ? '📷 Photo / vidéo' : '') }}
                    </span>
                    <span class="mt-0.5 flex gap-1">
                        @if ($d->non_lus)<span class="rounded-full bg-amber-100 px-1.5 text-xs font-bold text-amber-800">{{ $d->non_lus }} non lu{{ $d->non_lus > 1 ? 's' : '' }}</span>@endif
                        @if ($d->importants)<span class="rounded-full bg-red-100 px-1.5 text-xs font-bold text-red-800"><i class="bi bi-pin-angle-fill"></i> important</span>@endif
                    </span>
                </span>
            </a>
        @empty
            <p class="px-2 py-3 text-gray-500"><i class="bi bi-check2-circle text-emerald-600"></i> Aucun message à traiter.</p>
        @endforelse
    </div>
</div>
