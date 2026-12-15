@php
    $l = app()->getLocale();
    $societe = config('queenpark.societe');
    $icones = ['troupe' => 'bi-music-note-beamed', 'artistes' => 'bi-mic-fill', 'photographe' => 'bi-camera-fill', 'limousine' => 'bi-car-front-fill'];
@endphp
<div>
    <x-vitrine.bandeau page="devis" :surtitre="__('vitrine.menu.devis')" :titre="__('vitrine.devis.titre')" :intro="__('vitrine.devis.intro')" />

    <section class="py-16">
        <div class="v-conteneur grid gap-10 lg:grid-cols-[1fr_360px]">
            <div class="v-carte p-6 sm:p-10">
                @if ($envoye)
                    <div class="animate-monte py-10 text-center" role="status">
                        <span class="mx-auto flex size-20 items-center justify-center rounded-full bg-emerald-50 text-4xl text-emerald-600"><i class="bi bi-check2-circle"></i></span>
                        <h2 class="mt-6 font-titre text-3xl text-marque-900">{{ __('vitrine.devis.merci_titre') }}</h2>
                        <p class="mx-auto mt-4 max-w-md text-slate-600">{{ __('vitrine.devis.merci_texte', ['tel' => $telephone ?: '—']) }}</p>
                        <div class="mt-8 flex flex-wrap justify-center gap-3">
                            <a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="v-bouton !bg-[#25d366] hover:!bg-[#1ebe5a]"><i class="bi bi-whatsapp"></i> {{ __('vitrine.contact.whatsapp') }}</a>
                            <button type="button" wire:click="nouvelle" class="v-bouton-clair">{{ __('vitrine.devis.nouvelle') }}</button>
                        </div>
                    </div>
                @else
                    <form wire:submit="envoyer" class="grid gap-5 sm:grid-cols-2" novalidate>
                        {{-- Champ piège pour les robots : caché aux personnes et aux lecteurs d'écran --}}
                        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true" inert>
                            <label for="site_web">Site web</label><input id="site_web" type="text" wire:model="site_web" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="d-nom" class="v-label">{{ __('vitrine.devis.nom') }} <span class="text-red-500">*</span></label>
                            <input id="d-nom" wire:model="nom" autocomplete="name" class="v-champ" @error('nom') aria-invalid="true" aria-describedby="e-nom" @enderror>
                            @error('nom') <p id="e-nom" class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-tel" class="v-label">{{ __('vitrine.devis.telephone') }} <span class="text-red-500">*</span></label>
                            <input id="d-tel" type="tel" wire:model="telephone" autocomplete="tel" inputmode="tel" dir="ltr" placeholder="+216 …" class="v-champ" @error('telephone') aria-invalid="true" aria-describedby="e-tel" @enderror>
                            @error('telephone') <p id="e-tel" class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-email" class="v-label">{{ __('vitrine.devis.email') }}</label>
                            <input id="d-email" type="email" wire:model="email" autocomplete="email" dir="ltr" class="v-champ" @error('email') aria-invalid="true" @enderror>
                            @error('email') <p class="v-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="d-evenement" class="v-label">{{ __('vitrine.devis.evenement') }} <span class="text-red-500">*</span></label>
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
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Livewire\Vitrine\Devis::SERVICES as $s)
                                    <label class="cursor-pointer rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition select-none has-checked:border-marque-700 has-checked:bg-marque-800 has-checked:text-white has-focus-visible:ring-4 has-focus-visible:ring-marque-200">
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
                            <p class="mt-3 text-xs text-slate-400"><i class="bi bi-shield-lock"></i> {{ __('vitrine.devis.confidentialite') }}</p>
                        </div>
                    </form>
                @endif
            </div>

            <aside class="space-y-6">
                <div class="v-carte p-8">
                    <h2 class="font-titre text-2xl text-marque-900">{{ __('vitrine.contact.titre') }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">{{ app(\App\Services\Vitrine\SiteVitrine::class)->texte('devis_texte', $l) }}</p>
                    <ul class="mt-6 space-y-4 text-sm">
                        @foreach ($societe['telephones'] as $tel)
                            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $tel) }}" class="flex items-center gap-3 font-semibold text-marque-800 hover:text-or-600"><span class="flex size-10 items-center justify-center rounded-full bg-marque-50"><i class="bi bi-telephone-fill"></i></span> <span dir="ltr">{{ $tel }}</span></a></li>
                        @endforeach
                        <li><a href="https://wa.me/{{ $societe['whatsapp'] }}" target="_blank" rel="noopener" class="flex items-center gap-3 font-semibold text-emerald-700 hover:text-emerald-800"><span class="flex size-10 items-center justify-center rounded-full bg-emerald-50"><i class="bi bi-whatsapp"></i></span> {{ __('vitrine.contact.whatsapp') }}</a></li>
                        <li><a href="#" data-m="{{ strrev((string) $societe['email']) }}" x-data x-init="const m = $el.dataset.m.split('').reverse().join(''); $el.href = 'mailto:' + m; $el.querySelector('span[data-t]').textContent = m" class="flex items-center gap-3 break-all text-slate-600 hover:text-marque-800"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-marque-50 text-marque-800"><i class="bi bi-envelope-fill"></i></span> <span data-t>{{ __('vitrine.contact.ecrire') }}</span></a></li>
                        <li class="flex items-start gap-3 text-slate-600"><span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-marque-50 text-marque-800"><i class="bi bi-geo-alt-fill"></i></span> <span>{{ $societe['adresse'] }}<br><a href="{{ config('queenpark.limousine.lien_queen_park') }}" target="_blank" rel="noopener" class="font-semibold text-marque-800 hover:text-or-600">{{ __('vitrine.contact.itineraire') }} <i class="bi bi-box-arrow-up-right"></i></a></span></li>
                    </ul>
                </div>
                <div class="overflow-hidden rounded-3xl shadow-lg">
                    <iframe src="{{ config('queenpark.vitrine.carte') }}" title="Queen Park — {{ __('vitrine.contact.adresse') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="h-64 w-full border-0"></iframe>
                </div>
            </aside>
        </div>
    </section>
</div>
