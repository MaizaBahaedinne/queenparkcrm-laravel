{{-- Photos et vidéos d'une page du site (artiste, photographe, limousine) --}}
<section class="qp-carte p-5" aria-label="Photos et vidéos">
    @if (session('succes-medias-'.$cible))
        <p class="mb-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle"></i> {{ session('succes-medias-'.$cible) }}</p>
    @endif
    <div class="grid gap-4 lg:grid-cols-2">
        <div>
            <p class="qp-label">Photos</p>
            <label class="qp-bouton w-full cursor-pointer justify-center" wire:loading.class="pointer-events-none opacity-60" wire:target="photos">
                <i class="bi bi-cloud-arrow-up" wire:loading.remove wire:target="photos"></i>
                <i class="bi bi-arrow-repeat animate-spin" wire:loading wire:target="photos"></i>
                Ajouter des photos
                <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
            </label>
            <p class="mt-1 text-xs text-gray-500">JPG, PNG ou WEBP, 12 Mo max ; réduites automatiquement.</p>
            @error('photos')<p class="qp-erreur">{{ $message }}</p>@enderror
            @error('photos.*')<p class="qp-erreur">{{ $message }}</p>@enderror
        </div>
        <form wire:submit="ajouterVideo">
            <label for="lien-{{ $cible }}" class="qp-label">Vidéo Instagram, TikTok, Facebook ou YouTube</label>
            <div class="flex gap-2">
                <input id="lien-{{ $cible }}" type="url" wire:model="lien" class="qp-champ" placeholder="https://www.instagram.com/reel/…" dir="ltr">
                <button type="submit" class="qp-bouton shrink-0" wire:loading.attr="disabled" wire:target="ajouterVideo"><i class="bi bi-plus-lg"></i> Ajouter</button>
            </div>
            <p class="mt-1 text-xs text-gray-500">Sur la publication : « Partager » → « Copier le lien », puis collez-le ici. La vidéo est lue dans la page du site.</p>
            @error('lien')<p class="qp-erreur">{{ $message }}</p>@enderror
        </form>
    </div>

    @if ($medias->isEmpty())
        <div class="mt-4 rounded-xl border-2 border-dashed border-gray-200 px-6 py-10 text-center text-sm text-gray-500">
            <i class="bi bi-collection-play text-3xl text-gray-300"></i>
            <p class="mt-2">Aucune photo ni vidéo pour l'instant.</p>
        </div>
    @else
        <ul class="mt-5 grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
            @foreach ($medias as $m)
                @php $v = $m->video(); @endphp
                <li wire:key="media-{{ $m->id }}" class="overflow-hidden rounded-xl border border-gray-200 bg-surface">
                    <div class="relative aspect-[4/3] bg-gray-100">
                        @if ($v)
                            <a href="{{ $v['lien'] }}" target="_blank" rel="noopener" class="flex size-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-marque-800 to-marque-950 text-white">
                                <i class="bi {{ \App\Support\VideoSociale::RESEAUX[$v['reseau']][1] }} text-3xl"></i>
                                <span class="text-sm font-semibold">{{ \App\Support\VideoSociale::RESEAUX[$v['reseau']][0] }} {{ $v['vertical'] ? '· format vertical' : '' }}</span>
                                <span class="max-w-full truncate px-3 text-xs text-white/60" dir="ltr">{{ $v['lien'] }}</span>
                            </a>
                        @elseif ($m->urlPhoto())
                            <img src="{{ $m->urlPhoto() }}" alt="" loading="lazy" class="size-full object-cover">
                        @endif
                    </div>
                    <div class="flex items-center gap-1 p-2">
                        <button type="button" wire:click="deplacer({{ $m->id }}, -1)" class="qp-bouton-icone" @disabled($loop->first) title="Avancer" aria-label="Avancer {{ $loop->iteration }}"><i class="bi bi-arrow-left"></i></button>
                        <button type="button" wire:click="deplacer({{ $m->id }}, 1)" class="qp-bouton-icone" @disabled($loop->last) title="Reculer" aria-label="Reculer {{ $loop->iteration }}"><i class="bi bi-arrow-right"></i></button>
                        <span class="ms-1 text-xs text-gray-400"><i class="bi {{ $v ? 'bi-play-btn' : 'bi-image' }}"></i> n° {{ $loop->iteration }}</span>
                        <button type="button" wire:click="supprimer({{ $m->id }})" wire:confirm="Retirer {{ $v ? 'cette vidéo' : 'cette photo' }} du site ?" class="qp-bouton-icone ms-auto text-red-600 hover:bg-red-50" title="Supprimer" aria-label="Supprimer {{ $loop->iteration }}"><i class="bi bi-trash"></i></button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
