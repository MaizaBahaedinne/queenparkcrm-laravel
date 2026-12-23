@php
    $dt = fn ($v) => number_format((float) $v, 0, ',', ' ').' DT';
@endphp
<div class="space-y-8">
    <header>
        <a href="{{ route('partenaire.espace', 'troupe') }}" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-semibold text-marque-700 hover:underline"><i class="bi bi-arrow-left"></i> Mon planning</a>
        <h1 class="mt-2 text-2xl font-semibold text-gray-900">Chanteurs, prix et packs</h1>
        <p class="text-sm text-slate-500">Les chanteurs de la troupe et les formules proposées aux couples.</p>
    </header>

    {{-- Chanteurs --}}
    <section aria-labelledby="titre-chanteurs" class="space-y-3">
        <h2 id="titre-chanteurs" class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-mic"></i> Les chanteurs <span class="font-normal">({{ $chanteurs->count() }})</span></h2>
        @if ($chanteurs->isEmpty())
            <p class="rounded-2xl border border-dashed border-trait p-6 text-center text-sm text-slate-500">Aucun chanteur enregistré.</p>
        @else
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($chanteurs as $c)
                    <li wire:key="chanteur-{{ $c->id }}" class="flex flex-col items-center rounded-2xl border border-trait bg-surface p-4 text-center shadow-sm">
                        <x-qp.avatar-artiste :nom="$c->nom" taille="size-24 !text-2xl" fond="bg-marque-100 text-marque-800" class="ring-2 ring-[#C3A477]/60 ring-offset-2 ring-offset-surface" />
                        <p class="mt-3 line-clamp-2 font-semibold text-gray-900 capitalize">{{ $c->nom }}</p>
                        <p class="mt-1.5 rounded-full bg-[#C3A477]/15 px-3 py-1 text-sm font-bold text-[#8a6d3f] tabular-nums">{{ (float) $c->prix > 0 ? $dt($c->prix) : 'Prix à définir' }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Packs : prix de la troupe selon le nombre de musiciens --}}
    <section aria-labelledby="titre-packs" class="space-y-3">
        <h2 id="titre-packs" class="flex items-center gap-2 text-sm font-semibold tracking-wide text-slate-500 uppercase"><i class="bi bi-music-note-list"></i> Les packs proposés</h2>
        @if ($packs->isEmpty())
            <p class="rounded-2xl border border-dashed border-trait p-6 text-center text-sm text-slate-500">Aucun pack enregistré.</p>
        @else
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($packs as $p)
                    <li wire:key="pack-{{ $p->id }}" class="relative overflow-hidden rounded-2xl border border-trait bg-surface p-5 shadow-sm">
                        <span class="absolute -end-6 -top-6 size-24 rounded-full bg-marque-50"></span>
                        <p class="relative text-xs font-semibold tracking-widest text-slate-400 uppercase">Pack</p>
                        <p class="relative mt-1 flex items-baseline gap-2 text-gray-900"><span class="font-serif text-4xl text-marque-900">{{ $p->nombre }}</span> <span class="font-semibold">musiciens</span></p>
                        <p class="relative mt-3 text-xl font-bold text-[#8a6d3f] tabular-nums">{{ $dt($p->prix) }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
