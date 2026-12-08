@php $nom = fn ($d) => $d->noms_maries ?: trim($d->prenom_client.' '.$d->nom_client); @endphp
<div wire:poll.60s.visible class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert" x-bind:aria-expanded="ouvert"
        class="relative flex size-10 items-center justify-center rounded-full shadow-sm transition {{ $aFaire->isNotEmpty() ? 'animate-pulse bg-red-600 text-white hover:bg-red-700' : 'border border-qp-100 bg-white text-qp-700 hover:bg-qp-50' }}"
        aria-label="Demandes importantes d'aujourd'hui{{ $aFaire->isNotEmpty() ? ' : '.$aFaire->count() : '' }}" title="Demandes importantes d'aujourd'hui">
        <i class="bi bi-pin-angle-fill text-lg"></i>
        @if ($aFaire->isNotEmpty())<span class="absolute -right-1 -top-1 rounded-full border-2 border-white bg-gray-900 px-1.5 text-xs font-bold text-white">{{ $aFaire->count() }}</span>@endif
    </button>

    <div x-cloak x-show="ouvert" x-transition.origin.top.right class="fixed inset-x-2 top-16 z-40 sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 max-h-[70vh] sm:w-96 overflow-y-auto rounded-xl border border-qp-100 bg-white p-2 text-sm shadow-xl">
        <p class="px-2 pb-2 font-bold text-red-700"><i class="bi bi-pin-angle-fill"></i> Demandes importantes — aujourd'hui</p>
        @forelse ($aFaire as $d)
            <div wire:key="alerte-{{ $d->id }}" class="flex items-center gap-2 rounded-lg px-2 py-2 hover:bg-qp-50">
                <a href="{{ $this->lien($d) }}" wire:navigate class="min-w-0 flex-1">
                    <b>{{ $nom($d) }}</b> <span class="text-xs text-gray-500">{{ $d->salle ?: ucfirst($d->type_service) }} · {{ substr((string) $d->heure_debut, 0, 5) }}</span>
                    <span class="block text-gray-700">{{ $d->note_rappel ?: (\Illuminate\Support\Str::limit(trim((string) $d->message), 90) ?: 'Photo / vidéo') }}</span>
                </a>
                <button type="button" wire:click="fait({{ $d->id }})" class="shrink-0 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700"><i class="bi bi-check-lg"></i> C'est bon</button>
            </div>
        @empty
            <p class="px-2 pb-2 text-gray-500">Rien à faire pour aujourd'hui.</p>
        @endforelse
        @if ($faites->isNotEmpty())
            <hr class="my-2 border-gray-100">
            <p class="px-2 pb-1 text-xs font-bold text-emerald-700"><i class="bi bi-check2-circle"></i> Faites — hier et aujourd'hui</p>
            @foreach ($faites as $d)
                <a wire:key="faite-{{ $d->id }}" href="{{ $this->lien($d) }}" wire:navigate class="block rounded-lg px-2 py-1.5 text-xs hover:bg-qp-50">
                    <b>{{ $nom($d) }}</b> <span class="text-gray-500">« {{ \Illuminate\Support\Str::limit(trim((string) ($d->note_rappel ?: $d->message)) ?: 'Photo / vidéo', 70) }} »</span><br>
                    ✅ <b>{{ $d->regle_par }}</b> {{ \Illuminate\Support\Carbon::parse($d->date_regle)->isToday() ? "aujourd'hui" : 'le '.\Illuminate\Support\Carbon::parse($d->date_regle)->format('d/m') }} à {{ \Illuminate\Support\Carbon::parse($d->date_regle)->format('H:i') }}
                </a>
            @endforeach
        @endif
    </div>
</div>
