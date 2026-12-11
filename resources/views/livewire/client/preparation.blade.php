@php
    use App\Models\PreparationMariage;
    $c = $this->contratPrepare;
    $modifiable = $this->modifiable();
    $coches = count($checklist);
    $total = count(PreparationMariage::CHECKLIST);
    $groupes = [
        'Le jour J' => ['invites_confirmes', 'arrivee_maries', 'entree', 'gateau'],
        'La musique' => ['musique_entree', 'musique_gateau', 'musiques'],
        'Les invités' => ['tables', 'regimes'],
        'Contact & demandes' => ['contact_nom', 'contact_tel', 'demandes'],
    ];
@endphp
<div class="space-y-6">
    @include('livewire.client.partials.choix-contrat', ['titre' => 'Préparer mon mariage', 'icone' => 'bi-clipboard-heart'])

    @if (session('succes'))
        <p class="rounded-lg bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes') }}</p>
    @endif

    @if (! $c)
        <div class="qp-carte p-8 text-center text-gray-500">
            <i class="bi bi-clipboard-heart mb-2 block text-4xl text-gray-300"></i>
            La préparation concerne un contrat de salle. Choisissez un contrat de salle ci-dessus.
        </div>
    @else
        @unless ($modifiable)
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900"><i class="bi bi-lock"></i> La fête est passée ou a lieu aujourd'hui : la préparation n'est plus modifiable. Pour un changement, écrivez-nous dans la messagerie.</p>
        @endunless

        <form wire:submit="enregistrer" class="space-y-6">
            <fieldset @disabled(! $modifiable) class="space-y-6">
                <section class="qp-carte p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-semibold text-qp-900"><i class="bi bi-list-check me-1"></i> Ma checklist</h2>
                        <span class="text-sm font-bold text-qp-700">{{ $coches }} / {{ $total }}</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full bg-marque-600 transition-all" style="width: {{ round($coches * 100 / $total) }}%"></div></div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach (PreparationMariage::CHECKLIST as $cle => $libelle)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm has-checked:border-emerald-300 has-checked:bg-emerald-50">
                                <input type="checkbox" wire:model.live="checklist" value="{{ $cle }}" class="size-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-300">
                                {{ $libelle }}
                            </label>
                        @endforeach
                    </div>
                </section>

                @foreach ($groupes as $titre => $champs)
                    <section class="qp-carte p-6">
                        <h2 class="font-semibold text-qp-900">{{ $titre }}</h2>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            @foreach ($champs as $cle)
                                @php [$libelle, $type] = PreparationMariage::CHAMPS[$cle]; @endphp
                                <div @class(['sm:col-span-2' => $type === 'long'])>
                                    <label for="prep-{{ $cle }}" class="qp-label">{{ $libelle }}</label>
                                    @if ($type === 'long')
                                        <textarea wire:model="fiche.{{ $cle }}" id="prep-{{ $cle }}" rows="3" maxlength="2000" class="qp-champ"></textarea>
                                    @else
                                        <input wire:model="fiche.{{ $cle }}" id="prep-{{ $cle }}" class="qp-champ"
                                               type="{{ ['nombre' => 'number', 'heure' => 'time', 'tel' => 'tel'][$type] ?? 'text' }}" @if ($type === 'nombre') min="0" max="5000" @endif maxlength="{{ $type === 'texte' ? 200 : 30 }}">
                                    @endif
                                    @error("fiche.$cle") <p class="qp-erreur">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </fieldset>

            @if ($modifiable)
                <div class="sticky bottom-3 flex justify-end">
                    <button type="submit" class="qp-bouton shadow-lg" wire:loading.attr="disabled"><i class="bi bi-check2-circle"></i> Enregistrer et envoyer à l'équipe</button>
                </div>
            @endif
        </form>
    @endif
</div>
