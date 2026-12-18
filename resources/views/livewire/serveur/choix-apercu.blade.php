@php use App\Services\Equipe\PersonnelService; @endphp
{{-- Super admin : choisir le serveur dont on regarde l'espace --}}
<div class="mx-auto max-w-2xl space-y-4" x-data="{ q: '' }">
    <header class="rounded-2xl bg-marque-800 px-5 py-6 text-center text-white">
        <h1 class="text-2xl font-bold"><i class="bi bi-person-badge"></i> Espace serveur</h1>
        <p class="mt-1 text-sm text-marque-200">Choisissez le serveur dont vous voulez voir l'espace (ses soirées, son équipe, ses pointages).</p>
    </header>
    <input type="search" x-model="q" placeholder="Rechercher un serveur…" class="qp-champ" aria-label="Rechercher un serveur">
    <ul class="qp-carte divide-y divide-gray-100 overflow-hidden">
        @forelse ($personnel as $s)
            @php($photo = PersonnelService::urlPhoto($s->photo))
            <li x-show="! q || @js(mb_strtolower($s->nom)).includes(q.toLowerCase())">
                <button type="button" wire:click="apercu({{ $s->id }})" class="flex w-full items-center gap-3 px-4 py-2.5 text-left hover:bg-qp-50">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="" class="size-9 shrink-0 rounded-full object-cover">
                    @else
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-qp-100 font-bold text-qp-700">{{ mb_strtoupper(mb_substr($s->nom, 0, 1)) }}</span>
                    @endif
                    <span class="flex-1"><span class="block font-semibold text-gray-900">{{ $s->nom }}</span>
                        <span class="text-xs text-gray-500">{{ $s->poste ?: 'Serveur' }}</span></span>
                    <i class="bi bi-chevron-right text-gray-400"></i>
                </button>
            </li>
        @empty
            <li class="px-4 py-6 text-center text-sm text-gray-500">Aucun serveur dans l'équipe.</li>
        @endforelse
    </ul>
</div>
