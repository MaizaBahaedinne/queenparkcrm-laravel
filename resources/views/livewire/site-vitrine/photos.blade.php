{{-- Photos d'une salle (onglet Salles) ou de la galerie générale : envoi multiple, ordre, suppression, légendes (galerie). --}}
<section class="qp-carte p-5" aria-labelledby="titre-photos">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="titre-photos" class="text-lg font-bold text-qp-900"><i class="bi bi-images text-qp-500"></i> {{ $galerie ? 'Galerie du site' : 'Photos de la salle' }} <span class="text-sm font-medium text-gray-400">({{ $album->count() }})</span></h2>
            <p class="text-xs text-gray-500">{{ $galerie ? 'Montrées sur la page Galerie ; la 1re sert aussi de fond à l\'accueil.' : 'La 1re photo sert de couverture dans la liste des salles.' }} JPG, PNG ou WEBP, 12 Mo max ; elles sont réduites automatiquement.</p>
        </div>
        <label class="qp-bouton cursor-pointer" wire:loading.class="pointer-events-none opacity-60" wire:target="photos">
            <i class="bi bi-cloud-arrow-up" wire:loading.remove wire:target="photos"></i>
            <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="photos"></i>
            Ajouter des photos
            <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
        </label>
    </div>
    @error('photos')<p class="qp-erreur mb-3">{{ $message }}</p>@enderror
    @error('photos.*')<p class="qp-erreur mb-3">{{ $message }}</p>@enderror

    @if ($album->isEmpty())
        <div class="rounded-xl border-2 border-dashed border-gray-200 px-6 py-12 text-center text-sm text-gray-500">
            <i class="bi bi-image text-3xl text-gray-300"></i>
            <p class="mt-2">Aucune photo pour l'instant. Le site affiche un visuel Queen Park en attendant.</p>
        </div>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
            @foreach ($album as $p)
                <li wire:key="photo-{{ $p->id }}" class="overflow-hidden rounded-xl border border-gray-200 bg-surface">
                    <div class="relative aspect-[4/3] bg-gray-100">
                        <img src="{{ $p->url() }}" alt="" loading="lazy" class="size-full object-cover">
                        @if ($loop->first)<span class="absolute top-2 start-2 rounded-full bg-marque-800/90 px-2 py-0.5 text-xs font-semibold text-white"><i class="bi bi-star-fill"></i> Couverture</span>@endif
                    </div>
                    <div class="flex items-center gap-1 p-2">
                        <button type="button" wire:click="deplacerPhoto({{ $p->id }}, -1)" class="qp-bouton-icone" @disabled($loop->first) title="Avancer" aria-label="Avancer la photo {{ $loop->iteration }}"><i class="bi bi-arrow-left"></i></button>
                        <button type="button" wire:click="deplacerPhoto({{ $p->id }}, 1)" class="qp-bouton-icone" @disabled($loop->last) title="Reculer" aria-label="Reculer la photo {{ $loop->iteration }}"><i class="bi bi-arrow-right"></i></button>
                        <span class="ms-1 text-xs text-gray-400 tabular-nums">n° {{ $loop->iteration }}</span>
                        <button type="button" wire:click="supprimerPhoto({{ $p->id }})" wire:confirm="Supprimer cette photo du site ?" class="qp-bouton-icone ms-auto text-red-600 hover:bg-red-50" title="Supprimer" aria-label="Supprimer la photo {{ $loop->iteration }}"><i class="bi bi-trash"></i></button>
                    </div>
                    @if ($galerie)
                        <div class="space-y-1.5 border-t border-gray-100 p-2">
                            @foreach ($langues as $l => $nomLangue)
                                <input type="text" wire:model="legendes.{{ $p->id }}.{{ $l }}" maxlength="160" dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}" class="qp-champ py-1.5 text-sm" placeholder="Légende — {{ $nomLangue }}" aria-label="Légende {{ $nomLangue }}, photo {{ $loop->parent->iteration }}">
                            @endforeach
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($galerie)
            <div class="mt-4 flex justify-end">
                <button type="button" wire:click="enregistrerLegendes" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerLegendes"><i class="bi bi-check2"></i> Enregistrer les légendes</button>
            </div>
        @endif
    @endif
</section>
