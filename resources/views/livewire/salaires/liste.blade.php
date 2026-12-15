@php
    use App\Livewire\Salaires\Liste;
    use App\Services\Equipe\PersonnelService;
    $c = $this->cycle;
    $employes = $this->employes;
    $totalSalaires = $employes->sum(fn ($e) => (float) $e->salaire);
    $totalAvances = $employes->sum(fn ($e) => (float) $e->avance);
    $m = fn ($v) => number_format((float) $v, 3, ',', ' ');
    $cache = '<span class="tracking-widest text-gray-400" aria-label="Montant caché">••••••</span>';
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-wallet-fill text-qp-600"></i> Salaires</h1>
            <p class="text-sm text-gray-500">Salaire fixe du personnel mensuel, avances données pendant le mois et reste à payer.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <p class="rounded-full border border-qp-100 bg-surface px-4 py-2 text-sm font-semibold text-qp-800 shadow-sm">
                <i class="bi bi-calendar-range me-1"></i> Cycle en cours : du <span class="text-gray-900">{{ $c['du']->format('d/m/Y') }}</span> au <span class="text-gray-900">{{ $c['au']->format('d/m/Y') }}</span>
            </p>
            <button type="button" wire:click="basculerTout" class="qp-bouton-clair print:hidden" aria-pressed="{{ $tout ? 'true' : 'false' }}">
                <i class="bi {{ $tout ? 'bi-eye-slash' : 'bi-eye' }}"></i> {{ $tout ? 'Cacher les montants' : 'Afficher les montants' }}
            </button>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif
    @if (session('erreur'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900" role="alert"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('erreur') }}</div>
    @endif

    <div class="mb-5 grid gap-3 sm:grid-cols-3">
        @foreach ([['Salaires du mois', $totalSalaires, 'text-qp-900', 'bi-cash-stack'], ['Avances déjà données', $totalAvances, 'text-amber-600', 'bi-cash-coin'], ['Reste à payer', $totalSalaires - $totalAvances, $totalSalaires - $totalAvances < 0 ? 'text-red-600' : 'text-sky-700', 'bi-hourglass-split']] as [$libelle, $valeur, $couleur, $icone])
            <div class="qp-carte px-5 py-4">
                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase"><i class="bi {{ $icone }}"></i> {{ $libelle }}</p>
                <p class="mt-1 text-2xl font-bold tabular-nums {{ $tout ? $couleur : 'text-qp-900' }}">@if ($tout){{ $m($valeur) }}@else{!! $cache !!}@endif <span class="text-sm font-semibold">TND</span></p>
            </div>
        @endforeach
    </div>

    @if ($employes->isEmpty())
        <div class="qp-carte py-14 text-center text-gray-500">
            <i class="bi bi-inbox mb-2 block text-4xl text-gray-300"></i> Aucun salarié par mois.
            @can('service')<a href="{{ route('equipe', ['onglet' => 'personnel']) }}" class="mt-2 block text-sm font-semibold text-qp-700 hover:underline">Ajouter un salarié dans « Équipe & accès »</a>@endcan
        </div>
    @else
        <div class="qp-carte overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-qp-50 text-left text-xs font-semibold tracking-wide text-qp-800 uppercase">
                    <tr>
                        <th class="px-4 py-3">Salarié</th>
                        <th class="px-4 py-3 text-right">Salaire fixe</th>
                        <th class="px-4 py-3 text-right">Avances du mois</th>
                        <th class="px-4 py-3 text-right">Reste à payer</th>
                        <th class="px-4 py-3 text-right print:hidden">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($employes as $e)
                        @php
                            $reste = round((float) $e->salaire - (float) $e->avance, 3);
                            $couleurReste = $reste == 0 ? 'text-emerald-600' : ($reste < 0 ? 'text-red-600' : 'text-sky-700');
                            $photo = PersonnelService::urlPhoto($e->photo);
                            $voit = $this->voit($e->id);
                        @endphp
                        <tr wire:key="salarie-{{ $e->id }}" class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($photo)
                                        <img src="{{ $photo }}" alt="" class="size-11 rounded-full border-2 border-gray-100 object-cover">
                                    @else
                                        <span class="flex size-11 items-center justify-center rounded-full bg-qp-100 font-bold text-qp-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($e->nom, 0, 1)) }}</span>
                                    @endif
                                    <span class="font-semibold text-gray-900">{{ $e->nom }}</span>
                                    @unless ($tout)
                                        <button type="button" wire:click="basculer({{ $e->id }})" class="qp-bouton-icone size-8 text-gray-500 print:hidden"
                                            title="{{ $voit ? 'Cacher' : 'Afficher' }} les montants" aria-label="{{ $voit ? 'Cacher' : 'Afficher' }} les montants de {{ $e->nom }}" aria-pressed="{{ $voit ? 'true' : 'false' }}">
                                            <i class="bi {{ $voit ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                        </button>
                                    @endunless
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap text-gray-600 tabular-nums">@if ($voit){{ $m($e->salaire) }}@else{!! $cache !!}@endif TND</td>
                            <td class="px-4 py-3 text-right">
                                <p class="font-bold whitespace-nowrap text-amber-600 tabular-nums">@if ($voit){{ $m($e->avance) }}@else{!! $cache !!}@endif TND</p>
                                @if ($voit && $e->derniere_avance_note)
                                    <p class="mt-0.5 text-xs text-gray-500"><i class="bi bi-clock-history"></i> {{ $e->derniere_avance_note }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-lg font-bold whitespace-nowrap tabular-nums {{ $voit ? $couleurReste : "" }}">
                                @if ($voit){{ $m($reste) }}@else{!! $cache !!}@endif TND
                                @if ($voit && $reste < 0)<p class="text-xs font-medium">Avance plus grande que le salaire</p>@endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap print:hidden">
                                <div class="inline-flex gap-1.5">
                                    @if ((float) $e->avance > 0)
                                        <a href="{{ route('salaires.recu', $e) }}" target="_blank" class="qp-bouton-clair px-2.5 py-1.5" title="Imprimer le reçu d'avance" aria-label="Imprimer le reçu d'avance de {{ $e->nom }}"><i class="bi bi-printer"></i></a>
                                    @else
                                        <span class="qp-bouton-clair cursor-not-allowed px-2.5 py-1.5 opacity-40" title="Aucune avance ce mois-ci : pas de reçu"><i class="bi bi-printer"></i></span>
                                    @endif
                                    <button type="button" wire:click="ouvrir('fixer', {{ $e->id }})" class="qp-bouton-clair px-2.5 py-1.5" title="Corriger le total des avances" aria-label="Corriger l'avance de {{ $e->nom }}"><i class="bi bi-pencil-square"></i></button>
                                    <button type="button" wire:click="ouvrir('ajouter', {{ $e->id }})" class="qp-bouton py-1.5"><i class="bi bi-plus-circle"></i> Avance</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($action && ($e = $employes->firstWhere('id', $employeId)))
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-16" x-data x-on:keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-sm p-6" role="dialog" aria-modal="true" aria-labelledby="titre-avance">
                <h2 id="titre-avance" class="text-lg font-bold text-qp-900">
                    @if ($action === 'ajouter')<i class="bi bi-cash-coin"></i> Donner une avance @else<i class="bi bi-pencil-square"></i> Corriger l'avance @endif
                </h2>
                <p class="mt-1 text-sm text-gray-600">{{ $e->nom }}@if ($this->voit($e->id)) · salaire {{ $m($e->salaire) }} TND · déjà donné {{ $m($e->avance) }} TND @endif</p>
                <form wire:submit="enregistrer" class="mt-4 space-y-4">
                    <div>
                        <label for="f-montant" class="qp-label">{{ $action === 'ajouter' ? 'Montant donné maintenant' : 'Total exact des avances du mois' }}</label>
                        <div class="flex items-center gap-2">
                            <input wire:model="montant" id="f-montant" type="number" step="0.001" min="{{ $action === 'ajouter' ? '0.001' : '0' }}" required autofocus class="qp-champ text-center text-lg font-bold">
                            <span class="font-semibold text-gray-500">TND</span>
                        </div>
                        @if ($action === 'ajouter')
                            <p class="mt-1 text-xs text-gray-500">Le montant s'ajoute à ce qui a déjà été donné ce mois-ci.</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500">Remplace le total. Mettez 0 pour annuler les avances du mois.</p>
                        @endif
                        @error('montant') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
                        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
                        <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check-lg"></i> {{ $action === 'ajouter' ? 'Confirmer' : 'Enregistrer' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
