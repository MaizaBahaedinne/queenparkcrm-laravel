@php use App\Livewire\SiteVitrine\Artistes; @endphp
{{-- Site vitrine → Artistes : page publique de chaque artiste --}}
<div class="grid gap-5 lg:grid-cols-[18rem_1fr]">
    <nav class="qp-carte h-max p-2" aria-label="Artistes">
        @forelse ($fiches as $f)
            <div wire:key="art-{{ $f->id_artiste }}" class="flex items-center gap-2 rounded-lg {{ $f->id_artiste === $ouvert ? 'bg-qp-50' : '' }}">
                <button type="button" wire:click="ouvrir({{ $f->id_artiste }})" class="flex min-w-0 flex-1 items-center gap-2 px-3 py-2.5 text-start text-sm font-semibold {{ $f->id_artiste === $ouvert ? 'text-qp-900' : 'text-gray-700 hover:text-qp-800' }}" @if ($f->id_artiste === $ouvert) aria-current="true" @endif>
                    <i class="bi bi-mic text-qp-500"></i>
                    <span class="truncate">{{ $f->artiste->nom }}</span>
                </button>
                <button type="button" wire:click="basculerVisible({{ $f->id_artiste }})" class="qp-bouton-icone me-1 {{ $f->visible ? 'text-emerald-600' : 'text-gray-400' }}"
                    title="{{ $f->visible ? 'Visible sur le site : cliquer pour masquer' : 'Masqué : cliquer pour afficher' }}" aria-label="{{ $f->visible ? 'Masquer' : 'Afficher' }} {{ $f->artiste->nom }}">
                    <i class="bi {{ $f->visible ? 'bi-eye-fill' : 'bi-eye-slash' }}"></i>
                </button>
            </div>
        @empty
            <p class="p-3 text-sm text-gray-500">Aucun artiste : ajoutez-les dans « Tarifs & artistes ».</p>
        @endforelse
    </nav>

    @if ($ouverte)
        <div class="space-y-5">
            <form wire:submit="enregistrer" class="qp-carte p-5" wire:key="form-art-{{ $ouvert }}">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if ($portrait)<img src="{{ $portrait }}" alt="" class="size-12 rounded-full object-cover">@else<span class="flex size-12 items-center justify-center rounded-full bg-qp-50 text-qp-500"><i class="bi bi-person"></i></span>@endif
                        <div>
                            <h2 class="text-lg font-bold text-qp-900">{{ $ouverte->artiste->nom }}</h2>
                            <p class="text-xs text-gray-500">Le portrait vient de « Tarifs & artistes ». Le prix n'est jamais montré sur le site.</p>
                        </div>
                    </div>
                    @if ($ouverte->visible)
                        <a href="{{ route('vitrine.artiste', ['langue' => 'fr', 'slug' => $ouverte->slug]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-box-arrow-up-right"></i> Voir la page</a>
                    @else
                        <span class="qp-badge bg-gray-100 text-gray-600"><i class="bi bi-eye-slash"></i> Masqué sur le site</span>
                    @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-[1fr_7rem]">
                    <div>
                        <label for="a-slug" class="qp-label">Adresse de la page</label>
                        <div class="flex items-center"><span class="me-1 text-sm whitespace-nowrap text-gray-400">…/artistes/</span><input id="a-slug" type="text" wire:model="fiche.slug" class="qp-champ" dir="ltr"></div>
                        @error('fiche.slug')<p class="qp-erreur">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="a-ordre" class="qp-label">Ordre</label>
                        <input id="a-ordre" type="number" min="0" wire:model="fiche.ordre" class="qp-champ">
                        @error('fiche.ordre')<p class="qp-erreur">{{ $message }}</p>@enderror
                    </div>
                </div>
                <label class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-gray-700"><input type="checkbox" wire:model="fiche.visible" class="rounded text-qp-700"> Visible sur le site</label>

                <div class="mt-5 grid gap-4 xl:grid-cols-3">
                    @foreach (Artistes::LANGUES as $l => $nomLangue)
                        <fieldset class="rounded-xl border border-gray-200 p-4" dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}">
                            <legend class="px-1 text-sm font-bold text-qp-800" dir="ltr">{{ $nomLangue }} @if ($l === 'fr')<span class="font-normal text-gray-400">(utilisé si une langue est vide)</span>@endif</legend>
                            <label for="a-style-{{ $l }}" class="qp-label">Style</label>
                            <input id="a-style-{{ $l }}" type="text" wire:model="fiche.style_{{ $l }}" maxlength="120" class="qp-champ" placeholder="{{ $l === 'fr' ? 'DJ · oriental, chaâbi, moderne' : '' }}">
                            @error('fiche.style_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                            <label for="a-desc-{{ $l }}" class="qp-label mt-3">Description</label>
                            <textarea id="a-desc-{{ $l }}" wire:model="fiche.description_{{ $l }}" rows="6" maxlength="4000" class="qp-champ"></textarea>
                            @error('fiche.description_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                        </fieldset>
                    @endforeach
                </div>

                <div class="mt-5 flex justify-end">
                    <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check2"></i> Enregistrer la page</button>
                </div>
            </form>

            <livewire:site-vitrine.medias :cible="$ouverte->cible()" :key="'medias-'.$ouverte->cible()" />
        </div>
    @endif
</div>
