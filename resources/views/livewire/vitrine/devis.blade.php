@php
    $l = app()->getLocale();
    $societe = config('queenpark.societe');
    $icones = ['troupe' => 'bi-music-note-beamed', 'artistes' => 'bi-mic-fill', 'photographe' => 'bi-camera-fill', 'limousine' => 'bi-car-front-fill'];
@endphp
<div>
    <x-vitrine.bandeau page="devis" :surtitre="__('vitrine.menu.devis')" :titre="__('vitrine.devis.titre')" :intro="__('vitrine.devis.intro')" />

    <section class="py-20 lg:py-28">
        <div class="v-conteneur grid gap-16 lg:grid-cols-12">
            <div class="lg:col-span-7">
                @if ($envoye)
                    <div class="animate-monte py-10" role="status">
                        <span class="v-romain block text-7xl">✓</span>
                        <h2 class="v-titre mt-6">{{ __('vitrine.devis.merci_titre') }}</h2>
                        <p class="v-texte mt-6 max-w-md">{{ __('vitrine.devis.merci_texte', ['tel' => $telephone ?: '—']) }}</p>
                        <div class="mt-10 flex flex-wrap items-center gap-x-8 gap-y-4">
                            <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-bouton"><i class="bi bi-whatsapp"></i> {{ __('vitrine.contact.whatsapp') }}</a>
                            <button type="button" wire:click="nouvelle" class="v-lien">{{ __('vitrine.devis.nouvelle') }}</button>
                        </div>
                    </div>
                @else
                    <p class="v-surtitre">{{ __('vitrine.demande.titre') }}</p>
                    <form wire:submit="envoyer" class="mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2" novalidate>
                        {{-- Champ piège pour les robots : caché aux personnes et aux lecteurs d'écran --}}
                        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true" inert>
                            <label for="site_web">Site web</label><input id="site_web" type="text" wire:model="site_web" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="d-nom" class="v-label">{{ __('vitrine.devis.nom') }} <span class="text-or-700">*</span></label>
                            <input id="d-nom" wire:model="nom" autocomplete="name" class="v-champ" @error('nom') aria-invalid="true" aria-describedby="e-nom" @enderror>
                            @error('nom') <p id="e-nom" class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-tel" class="v-label">{{ __('vitrine.devis.telephone') }} <span class="text-or-700">*</span></label>
                            <input id="d-tel" type="tel" wire:model="telephone" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="+216 …" class="v-champ" @error('telephone') aria-invalid="true" aria-describedby="e-tel" @enderror>
                            @error('telephone') <p id="e-tel" class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-email" class="v-label">{{ __('vitrine.devis.email') }}</label>
                            <input id="d-email" type="email" wire:model="email" autocomplete="email" dir="ltr" class="v-champ" @error('email') aria-invalid="true" @enderror>
                            @error('email') <p class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-evenement" class="v-label">{{ __('vitrine.devis.evenement') }} <span class="text-or-700">*</span></label>
                            <select id="d-evenement" wire:model="evenement" class="v-champ">
                                @foreach (__('vitrine.devis.evenements') as $cle => $lib)<option value="{{ $cle }}">{{ $lib }}</option>@endforeach
                            </select>
                            @error('evenement') <p class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-date" class="v-label">{{ __('vitrine.devis.date') }}</label>
                            <input id="d-date" type="date" wire:model="date" min="{{ today()->toDateString() }}" class="v-champ">
                            @error('date') <p class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-salle" class="v-label">{{ __('vitrine.devis.salle') }}</label>
                            <select id="d-salle" wire:model="salle" class="v-champ">
                                <option value="">{{ __('vitrine.devis.salle_indifferente') }}</option>
                                @foreach ($salles as $s)<option value="{{ $s->id_salle }}">{{ $s->salle->nom }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label for="d-invites" class="v-label">{{ __('vitrine.devis.invites') }}</label>
                            <input id="d-invites" type="number" min="1" max="5000" inputmode="numeric" wire:model="invites" class="v-champ">
                            @error('invites') <p class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <fieldset class="sm:col-span-2">
                            <legend class="v-label">{{ __('vitrine.devis.services') }}</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach (\App\Livewire\Vitrine\Devis::SERVICES as $s)
                                    <label class="cursor-pointer border border-marque-950/15 px-4 py-2.5 text-sm text-marque-950/70 transition select-none hover:border-marque-800 has-checked:border-marque-800 has-checked:bg-marque-800 has-checked:text-perle has-focus-visible:ring-2 has-focus-visible:ring-or-400">
                                        <input type="checkbox" wire:model="services" value="{{ $s }}" class="sr-only"> <i class="bi {{ $icones[$s] }}"></i> {{ __("vitrine.services.$s") }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="sm:col-span-2">
                            <label for="d-message" class="v-label">{{ __('vitrine.devis.message') }}</label>
                            <textarea id="d-message" wire:model="message" rows="4" maxlength="1500" class="v-champ"></textarea>
                            @error('message') <p class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="v-bouton w-full sm:w-auto" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="envoyer"><i class="bi bi-send"></i> {{ __('vitrine.devis.envoyer') }}</span>
                                <span wire:loading wire:target="envoyer"><i class="bi bi-arrow-repeat inline-block animate-spin"></i> {{ __('vitrine.devis.envoi') }}</span>
                            </button>
                            <p class="mt-4 text-xs text-marque-950/45"><i class="bi bi-shield-lock"></i> {{ __('vitrine.devis.confidentialite') }}</p>
                        </div>
                    </form>
                @endif
            </div>

            <aside class="lg:col-span-4 lg:col-start-9">
                <div class="v-sombre bg-nuit p-8 text-perle sm:p-10 lg:sticky lg:top-28">
                    <p class="v-surtitre">{{ __('vitrine.contact.titre') }}</p>
                    <p class="v-texte mt-6">{{ app(\App\Services\Vitrine\SiteVitrine::class)->texte('devis_texte', $l) }}</p>
                    <ul class="mt-8 border-t border-perle/15 text-sm">
                        @foreach ($societe['telephones'] as $tel)
                            <li class="border-b border-perle/15 py-4"><a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="flex items-center gap-4 font-titre text-2xl transition hover:text-or-300"><i class="bi bi-telephone text-base text-or-400"></i> <span dir="ltr">{{ $tel }}</span></a></li>
                        @endforeach
                        <li class="border-b border-perle/15 py-4"><a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="flex items-center gap-4 transition hover:text-or-300"><i class="bi bi-whatsapp text-or-400"></i> {{ __('vitrine.contact.whatsapp') }}</a></li>
                        <li class="border-b border-perle/15 py-4"><a href="#" data-m="{{ strrev((string) $societe['email']) }}" x-data x-init="const m = $el.dataset.m.split('').reverse().join(''); $el.href = 'mailto:' + m; $el.querySelector('span[data-t]').textContent = m" class="flex items-center gap-4 break-all transition hover:text-or-300"><i class="bi bi-envelope text-or-400"></i> <span data-t>{{ __('vitrine.contact.ecrire') }}</span></a></li>
                        <li class="flex items-start gap-4 py-4 text-perle/80"><i class="bi bi-geo-alt text-or-400"></i> <span>{{ $societe['adresse'] }}<br><a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="v-lien mt-3 !text-perle">{{ __('vitrine.contact.itineraire') }} <i class="bi bi-arrow-right rtl:rotate-180"></i></a></span></li>
                    </ul>
                </div>
            </aside>
        </div>
    </section>

    <iframe src="{{ config('queenpark.vitrine.carte') }}" title="Queen Park — {{ __('vitrine.contact.adresse') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="block h-96 w-full border-0 bg-ivoire grayscale-[60%]"></iframe>
</div>
