@php use App\Support\{CouleursSalles, Format}; @endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre">Planning des salles</h1>
            <p class="text-sm text-gray-500">Cliquez sur un jour pour créer un contrat, sur un événement pour l'ouvrir.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form wire:submit="ouvrirNumero" class="flex items-start gap-2">
                <div>
                    <label for="numero" class="sr-only">Ouvrir le contrat n°</label>
                    <div class="flex">
                        <span class="inline-flex items-center rounded-l-lg border border-r-0 border-gray-300 bg-qp-50 px-3 text-sm font-semibold text-qp-800">N°</span>
                        <input wire:model="numero" id="numero" inputmode="numeric" placeholder="Ouvrir le n°…" class="qp-champ w-32 rounded-l-none">
                    </div>
                    @error('numero') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="qp-bouton-clair px-3" aria-label="Ouvrir"><i class="bi bi-box-arrow-up-right"></i></button>
            </form>
            @can('gerer')
                <a href="{{ route('salles.nouveau', ['type' => 'contrat']) }}" wire:navigate class="qp-bouton"><i class="bi bi-plus-lg"></i> Nouveau contrat</a>
            @endcan
        </div>
    </div>

    {{-- Choix de la vue --}}
    <div class="mb-4 inline-flex rounded-lg border border-qp-200 bg-surface p-1" role="tablist">
        @foreach (['calendrier' => ['Calendrier', 'bi-calendar3'], 'liste' => ['À venir (liste)', 'bi-list-ul']] as $cle => [$label, $icone])
            <button type="button" wire:click="$set('vue', '{{ $cle }}')" role="tab" aria-selected="{{ $vue === $cle ? 'true' : 'false' }}"
                    @class(['rounded-md px-4 py-1.5 text-sm font-semibold transition', 'bg-marque-800 text-white' => $vue === $cle, 'text-qp-800 hover:bg-qp-50' => $vue !== $cle])>
                <i class="bi {{ $icone }} me-1.5"></i>{{ $label }}
            </button>
        @endforeach
    </div>

    @if ($vue === 'calendrier')
        <div class="qp-carte p-4 sm:p-6" wire:ignore wire:key="calendrier-salles"
             x-data="calendrier({ source: @js(route('salles.evenements')), ouvrir: @js(url('/contrats').'/'), creer: @js(auth()->user()->can('gerer')) })">
            <x-qp.aller-date />
            <div x-ref="zone"></div>
        </div>

        <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-600">
            @foreach (config('queenpark.salles.couleurs') as $c)
                <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border-l-4" style="background: {{ $c['fond'] }}; border-color: {{ $c['bord'] }}"></span>{{ $c['lettre'] }} = {{ ucfirst($c['mots'][0]) }}</span>
            @endforeach
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-slate-800"></span>⏳ Pré-réservation</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded ring-2 ring-red-500"></span>Pas soldé à moins de 30 jours</span>
        </div>
    @else
        <div class="qp-carte">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-qp-100 px-5 py-4">
                <h2 class="font-semibold text-qp-900">Événements à venir</h2>
                <div class="flex items-center gap-3">
                    <label class="text-sm text-gray-600">Date
                        <input type="date" wire:model.live="filtreDate" class="qp-champ ms-2 inline-block w-auto py-1.5">
                    </label>
                    @if ($filtreDate)
                        <button type="button" wire:click="$set('filtreDate', '')" class="text-sm text-qp-700 hover:underline">Tout afficher</button>
                    @endif
                    <label class="text-sm text-gray-600">Afficher
                        <select wire:model.live="parPage" class="qp-champ ms-2 inline-block w-auto py-1.5">
                            <option value="10">10</option><option value="50">50</option><option value="100">100</option>
                        </select>
                    </label>
                </div>
            </div>

            @forelse ($this->aVenir as $r)
                @php $c = CouleursSalles::pour($r->salle?->nom); @endphp
                <a href="{{ route('contrats.fiche', $r) }}" wire:navigate wire:key="r{{ $r->id }}"
                   class="flex items-center gap-4 border-b border-gray-100 px-5 py-3 transition last:border-0 hover:bg-qp-50/60">
                    <div class="w-14 shrink-0 rounded-lg py-1.5 text-center {{ $r->estPreContrat() ? 'bg-slate-800 text-white' : 'bg-marque-800 text-white' }}">
                        <p class="text-lg font-bold leading-none">{{ $r->date_reservation->format('d') }}</p>
                        <p class="text-[11px] uppercase">{{ $r->date_reservation->locale('fr')->translatedFormat('M') }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium text-gray-900">
                            @if ($r->estPreContrat())<span class="me-1 rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">Pré-réservation</span>@endif
                            {{ $r->noms_maries ?: $r->nom_complet }}
                        </p>
                        <p class="flex flex-wrap items-center gap-x-3 text-sm text-gray-500">
                            <span><i class="bi bi-clock"></i> {{ Format::heure($r->heure_debut) }} – {{ Format::heure($r->heure_fin) }}</span>
                            <span class="rounded px-1.5 text-xs font-semibold" style="background: {{ $c['fond'] }}; color: {{ $c['texte'] }}">{{ $r->salle?->nom ?? 'Salle inconnue' }}</span>
                            @if ($r->nombre_invites)<span><i class="bi bi-people"></i> {{ $r->nombre_invites }}</span>@endif
                            @if ($r->nb_limousine)<span title="Limousine"><i class="bi bi-car-front-fill text-qp-600"></i></span>@endif
                            @if ($r->nb_troupe)<span title="Troupe"><i class="bi bi-music-note-beamed text-qp-600"></i></span>@endif
                            @if ($r->nb_prestation)<span title="Artiste"><i class="bi bi-mic-fill text-qp-600"></i></span>@endif
                            @if ($r->nb_photographe)<span title="Photographe"><i class="bi bi-camera-fill text-qp-600"></i></span>@endif
                        </p>
                    </div>
                    <span class="text-xs text-gray-400">N° {{ $r->numero ?? $r->id }}</span>
                    <i class="bi bi-chevron-right text-gray-300"></i>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-gray-500">
                    {{ $filtreDate ? 'Aucun événement le '.Format::date(\Illuminate\Support\Carbon::parse($filtreDate), 'd/m/Y').'.' : 'Aucun événement à venir.' }}
                </p>
            @endforelse

            @if ($this->aVenir->hasPages())
                <div class="border-t border-qp-100 px-5 py-3">{{ $this->aVenir->links() }}</div>
            @endif
        </div>
    @endif

    {{-- Fenêtre « contrat ou pré-contrat » après un clic sur un jour --}}
    @if ($dateChoisie)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-marque-950/50 p-4" wire:key="choix" x-data @keydown.escape.window="$wire.set('dateChoisie', null)">
            <div class="qp-carte w-full max-w-md p-6" role="dialog" aria-modal="true" aria-labelledby="titre-choix">
                <h2 id="titre-choix" class="text-lg font-bold text-qp-900">Nouvelle réservation</h2>
                <p class="mt-1 text-sm text-gray-500">{{ ucfirst(Format::date(\Illuminate\Support\Carbon::parse($dateChoisie))) }}</p>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <a href="{{ route('salles.nouveau', ['date' => $dateChoisie, 'type' => 'contrat']) }}" wire:navigate class="rounded-xl border-2 border-qp-200 p-4 text-center transition hover:border-marque-700 hover:bg-qp-50">
                        <i class="bi bi-file-earmark-check text-2xl text-qp-700"></i>
                        <p class="mt-1 font-semibold text-qp-900">Contrat</p>
                        <p class="text-xs text-gray-500">Avec avance et identité</p>
                    </a>
                    <a href="{{ route('salles.nouveau', ['date' => $dateChoisie, 'type' => 'pre_contrat']) }}" wire:navigate class="rounded-xl border-2 border-gray-200 p-4 text-center transition hover:border-slate-700 hover:bg-slate-50">
                        <i class="bi bi-hourglass-split text-2xl text-slate-700"></i>
                        <p class="mt-1 font-semibold text-gray-900">Pré-réservation</p>
                        <p class="text-xs text-gray-500">Salle bloquée jusqu'à une date limite</p>
                    </a>
                </div>
                <button type="button" wire:click="$set('dateChoisie', null)" class="mt-5 w-full text-sm text-gray-500 hover:text-gray-800">Annuler</button>
            </div>
        </div>
    @endif
</div>
