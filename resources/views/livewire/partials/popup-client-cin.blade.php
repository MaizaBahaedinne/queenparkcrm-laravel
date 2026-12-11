{{-- Fenêtre « client déjà connu » (trait App\Livewire\Concerns\ConfirmeClientParCin). --}}
@if ($clientTrouve)
    @php
        $c = $clientTrouve;
        $telephonesConnus = array_values(array_filter([$c['telephone'] ?? null, $c['telephone2'] ?? null, $c['telephone3'] ?? null]));
        $lignes = array_filter([
            'CIN' => $cin,
            'Délivrée le' => filled($c['date_delivrance'] ?? null) ? \Illuminate\Support\Carbon::parse($c['date_delivrance'])->format('d/m/Y') : null,
            'Adresse' => $c['adresse'] ?? null,
            'Wilaya' => $c['wilaya'] ?? null,
            'Contrats' => filled($c['contrats'] ?? null) ? $c['contrats'].' contrat(s) chez Queen Park' : null,
            'Dernier événement' => filled($c['dernier_evenement'] ?? null) ? \Illuminate\Support\Carbon::parse($c['dernier_evenement'])->translatedFormat('d F Y') : null,
        ], 'filled');
    @endphp
    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-marque-950/50 p-4 backdrop-blur-sm" wire:key="popup-cin-{{ $cin }}"
         x-data x-init="$nextTick(() => $refs.oui.focus())" x-on:keydown.escape.window="$wire.refuserClient()"
         role="dialog" aria-modal="true" aria-labelledby="titre-client-cin">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-surface shadow-2xl">
            <div class="bg-marque-700 px-5 py-4 text-white">
                <p class="text-xs font-semibold tracking-wider text-white/70 uppercase"><i class="bi bi-person-check"></i> Client déjà connu</p>
                <h2 id="titre-client-cin" class="mt-1 text-xl font-bold">{{ trim(($c['prenom_client'] ?? '').' '.($c['nom_client'] ?? '')) ?: 'Client sans nom' }}</h2>
            </div>
            <div class="space-y-3 p-5">
                <p class="text-sm text-gray-600">Cette CIN existe déjà dans la base. Vérifiez avec le client : est-ce bien lui ?</p>
                <dl class="divide-y divide-gray-100 rounded-xl border border-gray-100 text-sm">
                    @foreach ($lignes as $libelle => $valeur)
                        <div class="flex gap-3 px-3 py-2">
                            <dt class="w-36 shrink-0 text-gray-500">{{ $libelle }}</dt>
                            <dd class="font-medium text-gray-900">{{ $valeur }}</dd>
                        </div>
                    @endforeach
                    @foreach ($telephonesConnus as $i => $tel)
                        <div class="flex gap-3 px-3 py-2">
                            <dt class="w-36 shrink-0 text-gray-500">Téléphone {{ $i + 1 }}</dt>
                            <dd class="font-medium text-gray-900">{{ $tel }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="refuserClient" class="qp-bouton-clair whitespace-nowrap"><i class="bi bi-x-lg"></i> Non, ce n'est pas lui</button>
                    <button type="button" wire:click="confirmerClient" x-ref="oui" class="qp-bouton whitespace-nowrap"><i class="bi bi-check-lg"></i> Oui, c'est lui</button>
                </div>
            </div>
        </div>
    </div>
@endif
