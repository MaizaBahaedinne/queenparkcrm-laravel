<div class="mx-auto max-w-3xl">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="qp-titre"><i class="bi bi-bell-fill text-qp-600"></i> Notifications</h1>
            <p class="text-sm text-gray-500">{{ $totalNonLues ? $totalNonLues.' non lue'.($totalNonLues > 1 ? 's' : '') : 'Tout est lu.' }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if ($totalNonLues)
                <button type="button" wire:click="toutLu" class="qp-bouton-clair"><i class="bi bi-check2-all"></i> Tout marquer comme lu</button>
            @endif
            @unless (auth()->user()->estPartenaire())
                <a href="{{ route('notifications.reglages') }}" wire:navigate class="qp-bouton-clair"><i class="bi bi-gear"></i> Réglages</a>
            @endunless
        </div>
    </div>

    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <button type="button" wire:click="$set('nonLues', {{ $nonLues ? 'false' : 'true' }})"
            class="rounded-full border px-3 py-1 font-semibold {{ $nonLues ? 'border-qp-700 bg-qp-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-qp-300' }}">
            <i class="bi bi-circle-fill text-[8px] {{ $nonLues ? 'text-white' : 'text-red-600' }}"></i> Non lues
        </button>
        <span class="mx-1 hidden w-px bg-gray-200 sm:block"></span>
        <button type="button" wire:click="$set('groupe', '')"
            class="rounded-full border px-3 py-1 font-semibold {{ $groupe === '' ? 'border-qp-700 bg-qp-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-qp-300' }}">Tout</button>
        @foreach ($groupes as $g)
            <button type="button" wire:key="g-{{ $g }}" wire:click="$set('groupe', @js($g))"
                class="rounded-full border px-3 py-1 font-semibold {{ $groupe === $g ? 'border-qp-700 bg-qp-700 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-qp-300' }}">{{ $g }}</button>
        @endforeach
    </div>

    @forelse ($parJour as $jour => $liste)
        <section wire:key="jour-{{ $jour }}" class="mb-4">
            <h2 class="mb-1.5 px-1 text-xs font-bold uppercase tracking-wide text-gray-500">{{ $jour }}</h2>
            <div class="qp-carte space-y-0.5 p-1.5 text-sm">
                @foreach ($liste as $n)
                    @include('livewire.notifications.partials.ligne', ['n' => $n])
                @endforeach
            </div>
        </section>
    @empty
        <div class="qp-carte p-8 text-center text-gray-500"><i class="bi bi-check2-circle text-2xl text-emerald-600"></i><p class="mt-2">Aucune notification.</p></div>
    @endforelse

    @if ($encore)
        <div class="text-center"><button type="button" wire:click="plus" class="qp-bouton-clair"><i class="bi bi-chevron-down"></i> Voir plus</button></div>
    @endif
</div>
