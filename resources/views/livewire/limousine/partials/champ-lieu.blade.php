{{--
    Un lieu du trajet (toujours en Tunisie) : type, adresse, gouvernorat, ville, point sur la carte.
    Variables : $modele (« etapes.0 », « arrivee_lieu », « retour »), $cible (« etape.0 », « arrivee », « retour »),
    $lieu (valeurs actuelles), $id (préfixe des id), $libelle (pour les lecteurs d'écran), $exemple (adresse), $requis.
--}}
@php
    $types = config('queenpark.limousine.types_lieux');
    $villes = \App\Support\Tunisie::villes($lieu['gouvernorat'] ?? '');
    $jsLieu = '$wire.'.preg_replace('/\.(\d+)/', '[$1]', $modele);
@endphp
<div class="grid gap-2 sm:grid-cols-12">
    <div class="sm:col-span-3">
        <label for="{{ $id }}-type" class="sr-only">Type de lieu ({{ $libelle }})</label>
        <select wire:model.live="{{ $modele }}.type" id="{{ $id }}-type" class="qp-champ" @if ($requis) required @endif>
            <option value="">— Type de lieu —</option>
            @foreach ($types as $cle => $nom)<option value="{{ $cle }}">{{ $nom }}</option>@endforeach
        </select>
        @error("$modele.type") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-9">
        <label for="{{ $id }}-adresse" class="sr-only">Adresse ({{ $libelle }})</label>
        <div class="flex gap-2">
            {{-- Suggestions des lieux de la base : un clic remplit type, adresse, gouvernorat, ville et point --}}
            <div class="relative min-w-0 flex-1" x-data="{
                    res: [], i: -1, ouvert: false, n: 0,
                    async chercher(t) {
                        const n = ++this.n;
                        const type = this.$wire.get('{{ $modele }}.type') || '';
                        const r = (t.trim().length < 2 && !type) ? [] : await this.$wire.chercherLieux(t, type);
                        if (n !== this.n) return;
                        this.res = r; this.i = -1; this.ouvert = r.length > 0;
                    },
                    choisir(r) { this.ouvert = false; this.res = []; this.n++; this.$wire.choisirLieu('{{ $cible }}', r.id); },
                    bouger(d) { if (this.ouvert) this.i = (this.i + d + this.res.length) % this.res.length; },
                }" x-on:click.outside="ouvert = false">
                <input wire:model.blur="{{ $modele }}.adresse" id="{{ $id }}-adresse" maxlength="200" placeholder="{{ $exemple }}" class="qp-champ" autocomplete="off"
                    role="combobox" aria-autocomplete="list" :aria-expanded="ouvert" aria-controls="{{ $id }}-suggestions"
                    x-on:input.debounce.250ms="chercher($event.target.value)" x-on:focus="if (!$event.target.value.trim()) chercher('')"
                    x-on:keydown.down.prevent="bouger(1)" x-on:keydown.up.prevent="bouger(-1)"
                    x-on:keydown.enter="if (ouvert && i >= 0) { $event.preventDefault(); choisir(res[i]) }"
                    x-on:keydown.escape="ouvert = false" @if ($requis) required @endif>
                <ul x-cloak x-show="ouvert" x-transition.opacity id="{{ $id }}-suggestions" role="listbox"
                    class="absolute inset-x-0 top-full z-30 mt-1 max-h-72 overflow-y-auto rounded-xl border border-qp-100 bg-surface p-1 text-sm shadow-xl">
                    <template x-for="(r, k) in res" :key="r.id">
                        <li role="option" :aria-selected="i === k" x-on:mousedown.prevent="choisir(r)" x-on:mouseenter="i = k"
                            class="flex cursor-pointer items-start gap-2 rounded-lg px-2.5 py-2" :class="i === k ? 'bg-qp-50' : ''">
                            <i class="bi bi-pin-map-fill mt-0.5 text-qp-700"></i>
                            <span class="min-w-0"><span class="block truncate font-semibold text-gray-900" x-text="r.nom"></span>
                                <span class="block truncate text-xs text-gray-500" x-text="r.detail"></span></span>
                        </li>
                    </template>
                </ul>
            </div>
            <button type="button" class="qp-bouton-clair shrink-0 px-3" title="Choisir sur la carte" aria-label="Choisir sur la carte ({{ $libelle }})"
                    x-on:click="$dispatch('ouvrir-carte', { cible: '{{ $cible }}', nom: {{ $jsLieu }}.adresse, coords: {{ $jsLieu }}.coords })">
                <i class="bi bi-geo-alt"></i>
            </button>
        </div>
        @error("$modele.adresse") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-6">
        <label for="{{ $id }}-gouvernorat" class="sr-only">Gouvernorat ({{ $libelle }})</label>
        <select wire:model.live="{{ $modele }}.gouvernorat" id="{{ $id }}-gouvernorat" class="qp-champ" @if ($requis) required @endif>
            <option value="">— Gouvernorat —</option>
            @foreach (\App\Support\Tunisie::gouvernorats() as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach
        </select>
        @error("$modele.gouvernorat") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-6">
        <label for="{{ $id }}-ville" class="sr-only">Ville ({{ $libelle }})</label>
        <select wire:model.live="{{ $modele }}.ville" id="{{ $id }}-ville" class="qp-champ disabled:opacity-60" @disabled($villes === []) @if ($requis) required @endif>
            <option value="">{{ $villes === [] ? '— Choisissez d\'abord le gouvernorat —' : '— Ville —' }}</option>
            @foreach ($villes as $v)<option value="{{ $v }}">{{ $v }}</option>@endforeach
        </select>
        @error("$modele.ville") <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>
</div>
@if (\App\Support\Tunisie::contient($lieu['coords'] ?? ''))
    <p class="mt-1 text-xs text-emerald-700">
        <i class="bi bi-pin-map-fill"></i> Point placé sur la carte
        · <a href="{{ \App\Support\TrajetLimousine::lien($lieu['coords']) }}" target="_blank" rel="noopener" class="underline">voir</a>
        · <button type="button" wire:click="retirerPoint('{{ $cible }}')" class="underline">retirer</button>
    </p>
@endif
@error("$modele.coords") <p class="qp-erreur">{{ $message }}</p> @enderror
