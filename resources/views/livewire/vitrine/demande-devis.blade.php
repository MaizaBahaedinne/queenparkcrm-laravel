@php
    $societe = config('queenpark.societe');
    $id = 'dd-'.$sujet.'-'.($cible ?? 0);
@endphp
{{-- Demande de devis dans la page (salle, artiste, photographe, limousine) --}}
<div class="relative">
    @if ($envoye)
        <div class="animate-monte py-8" role="status">
            <span class="v-romain block text-7xl">✓</span>
            <h3 class="v-titre mt-6">{{ __('vitrine.devis.merci_titre') }}</h3>
            <p class="v-texte mt-5 max-w-md">{{ __('vitrine.devis.merci_texte', ['tel' => $telephone ?: '—']) }}</p>
            <div class="mt-9 flex flex-wrap items-center gap-x-8 gap-y-4">
                <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-bouton"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                <button type="button" wire:click="nouvelle" class="v-lien">{{ __('vitrine.devis.nouvelle') }}</button>
            </div>
        </div>
    @else
        <form wire:submit="envoyer" class="grid gap-x-8 gap-y-8 sm:grid-cols-2" novalidate>
            {{-- Champ piège pour les robots : caché aux personnes et aux lecteurs d'écran --}}
            <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true" inert>
                <label for="{{ $id }}-site">Site web</label><input id="{{ $id }}-site" type="text" wire:model="site_web" tabindex="-1" autocomplete="off">
            </div>

            <div class="sm:col-span-2">
                <label for="{{ $id }}-nom" class="v-label">{{ __('vitrine.devis.nom') }} <span class="text-or-600">*</span></label>
                <input id="{{ $id }}-nom" wire:model="nom" autocomplete="name" class="v-champ" @error('nom') aria-invalid="true" aria-describedby="{{ $id }}-e-nom" @enderror>
                @error('nom') <p id="{{ $id }}-e-nom" class="v-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="{{ $id }}-tel" class="v-label">{{ __('vitrine.devis.telephone') }} <span class="text-or-600">*</span></label>
                <input id="{{ $id }}-tel" type="tel" wire:model="telephone" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="+216 …" class="v-champ" @error('telephone') aria-invalid="true" aria-describedby="{{ $id }}-e-tel" @enderror>
                @error('telephone') <p id="{{ $id }}-e-tel" class="v-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="{{ $id }}-email" class="v-label">{{ __('vitrine.devis.email') }}</label>
                <input id="{{ $id }}-email" type="email" wire:model="email" autocomplete="email" dir="ltr" class="v-champ" @error('email') aria-invalid="true" @enderror>
                @error('email') <p class="v-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="{{ $id }}-evt" class="v-label">{{ __('vitrine.devis.evenement') }}</label>
                <select id="{{ $id }}-evt" wire:model="evenement" class="v-champ">
                    @foreach (__('vitrine.devis.evenements') as $cle => $lib)<option value="{{ $cle }}">{{ $lib }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="{{ $id }}-date" class="v-label">{{ __('vitrine.devis.date') }}</label>
                <input id="{{ $id }}-date" type="date" wire:model="date" min="{{ today()->toDateString() }}" class="v-champ" @error('date') aria-invalid="true" @enderror>
                @error('date') <p class="v-erreur">{{ $message }}</p> @enderror
            </div>
            @if ($sujet === 'salle')
                <div class="sm:col-span-2">
                    <label for="{{ $id }}-inv" class="v-label">{{ __('vitrine.devis.invites') }}</label>
                    <input id="{{ $id }}-inv" type="number" min="1" max="5000" inputmode="numeric" wire:model="invites" class="v-champ" @error('invites') aria-invalid="true" @enderror>
                    @error('invites') <p class="v-erreur">{{ $message }}</p> @enderror
                </div>
            @endif
            <div class="sm:col-span-2">
                <label for="{{ $id }}-msg" class="v-label">{{ __('vitrine.devis.message') }}</label>
                <textarea id="{{ $id }}-msg" wire:model="message" rows="3" maxlength="1500" placeholder="{{ __('vitrine.demande.message_aide') }}" class="v-champ"></textarea>
                @error('message') <p class="v-erreur">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="v-bouton-or w-full" wire:loading.attr="disabled" wire:target="envoyer">
                    <span wire:loading.remove wire:target="envoyer"><i class="bi bi-send"></i> {{ __('vitrine.devis.envoyer') }}</span>
                    <span wire:loading wire:target="envoyer"><i class="bi bi-arrow-repeat inline-block animate-spin"></i> {{ __('vitrine.devis.envoi') }}</span>
                </button>
                <p class="mt-4 text-xs text-marque-950/45"><i class="bi bi-shield-lock"></i> {{ __('vitrine.devis.confidentialite') }}</p>
            </div>
        </form>
    @endif
</div>
