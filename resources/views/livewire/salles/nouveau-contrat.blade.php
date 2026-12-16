@php use App\Support\Format; $pre = $this->estPreContrat(); @endphp
<div class="w-full">
    <a href="{{ route('salles') }}" wire:navigate class="text-sm text-qp-700 hover:underline"><i class="bi bi-arrow-left"></i> Planning des salles</a>

    <div class="mt-2 mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="qp-titre">{{ $pre ? 'Nouvelle pré-réservation' : 'Nouveau contrat de salle' }}</h1>
        <div class="inline-flex rounded-lg border border-qp-200 bg-surface p-1 text-sm">
            <a href="{{ route('salles.nouveau', ['type' => 'contrat', 'date' => $date_reservation ?: null, 'prospect' => $idProspect]) }}" wire:navigate @class(['rounded-md px-3 py-1.5 font-semibold', 'bg-marque-800 text-white' => ! $pre, 'text-qp-800' => $pre])>Contrat</a>
            <a href="{{ route('salles.nouveau', ['type' => 'pre_contrat', 'date' => $date_reservation ?: null, 'prospect' => $idProspect]) }}" wire:navigate @class(['rounded-md px-3 py-1.5 font-semibold', 'bg-slate-800 text-white' => $pre, 'text-slate-700' => ! $pre])>Pré-réservation</a>
        </div>
    </div>

    @if ($this->prospect)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-purple-200 bg-purple-50 px-4 py-3 text-sm text-purple-900">
            <span><i class="bi bi-bullseye"></i> Devis pour le prospect <b>{{ $this->prospect->nomComplet() }}</b> : ses informations sont déjà remplies.@if ($this->prospect->salle) Salle souhaitée : <b>{{ $this->prospect->salle->nom }}</b>.@endif</span>
            <a href="{{ route('crm.prospects.fiche', $this->prospect) }}" wire:navigate class="font-semibold underline">Voir le prospect</a>
        </div>
    @endif

    {{-- ÉTAPE 1 : date, horaire, salle --}}
    <x-qp.section titre="1. Date, horaire et salle" icone="bi-calendar-check">
        @if ($etape === 1)
            <form wire:submit="chercher" class="grid gap-4 sm:grid-cols-4 sm:items-end">
                <div>
                    <label for="date_reservation" class="qp-label">Date</label>
                    <input wire:model="date_reservation" id="date_reservation" type="date" min="{{ today()->toDateString() }}" required class="qp-champ">
                </div>
                <div>
                    <label for="heure_debut" class="qp-label">Début</label>
                    <input wire:model="heure_debut" id="heure_debut" type="time" required class="qp-champ">
                </div>
                <div>
                    <label for="heure_fin" class="qp-label">Fin</label>
                    <input wire:model="heure_fin" id="heure_fin" type="time" required class="qp-champ">
                </div>
                <button type="submit" class="qp-bouton"><i class="bi bi-search"></i> Voir les salles libres</button>
            </form>
            @foreach (['date_reservation', 'heure_debut', 'heure_fin', 'salle'] as $champ)
                @error($champ) <p class="qp-erreur">{{ $message }}</p> @enderror
            @endforeach

            @if ($this->sallesLibres !== null)
                <div class="mt-5">
                    @if ($this->sallesLibres->isEmpty())
                        <p class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800"><i class="bi bi-exclamation-triangle me-1"></i> Aucune salle n'est libre sur cet horaire.</p>
                    @else
                        <p class="mb-3 text-sm text-gray-600">Salles libres le {{ Format::date(\Illuminate\Support\Carbon::parse($date_reservation)) }}, de {{ Format::heure($heure_debut) }} à {{ Format::heure($heure_fin) }} :</p>
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach ($this->sallesLibres as $s)
                                @php $c = \App\Support\CouleursSalles::pour($s->nom); @endphp
                                <button type="button" wire:click="choisirSalle({{ $s->id }})" wire:key="s{{ $s->id }}"
                                        class="rounded-xl border-2 p-4 text-left transition hover:shadow-md" style="border-color: {{ $c['bord'] }}; background: {{ $c['fond'] }}">
                                    <span class="text-lg font-bold" style="color: {{ $c['texte'] }}">{{ $s->nom }}</span>
                                    <span class="mt-1 block text-sm font-semibold" style="color: {{ $c['texte'] }}">Choisir cette salle <i class="bi bi-arrow-right"></i></span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-qp-50 p-4">
                <p class="text-qp-900">
                    <span class="font-bold">{{ $this->salle?->nom }}</span> ·
                    {{ ucfirst(Format::date(\Illuminate\Support\Carbon::parse($date_reservation))) }} ·
                    {{ Format::heure($heure_debut) }} – {{ Format::heure($heure_fin) }}
                </p>
                <button type="button" wire:click="changerHoraire" class="text-sm font-semibold text-qp-700 hover:underline">Changer</button>
            </div>
        @endif
    </x-qp.section>

    @if ($etape === 2)
        <form wire:submit="enregistrer" class="mt-6 space-y-6">
            @include('livewire.salles.partials.champs-evenement', ['pre' => $pre])

            @include('livewire.salles.partials.champs-client', ['pre' => $pre])

            @include('livewire.salles.partials.champs-prix', ['pre' => $pre, 'prixGrille' => $this->prixConseille])

            @error('general') <p class="qp-erreur">{{ $message }}</p> @enderror
            @if ($errors->any())
                <p class="rounded-lg bg-red-50 p-3 text-sm font-medium text-red-700"><i class="bi bi-exclamation-circle me-1"></i> Le formulaire contient des erreurs : vérifiez les champs en rouge.</p>
            @endif

            <div class="flex justify-end gap-3">
                <a href="{{ route('salles') }}" wire:navigate class="qp-bouton-clair">Annuler</a>
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer">
                    <i class="bi bi-check2-circle"></i>
                    <span wire:loading.remove wire:target="enregistrer">{{ $pre ? 'Enregistrer la pré-réservation' : 'Enregistrer le contrat' }}</span>
                    <span wire:loading wire:target="enregistrer">Enregistrement…</span>
                </button>
            </div>
        </form>
    @endif

    @include('livewire.partials.popup-client-cin')
</div>
