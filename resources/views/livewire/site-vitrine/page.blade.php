@php
    use App\Livewire\SiteVitrine\Page;
    use App\Services\Vitrine\SiteVitrine;
    $langues = Page::LANGUES;
@endphp
<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="qp-titre"><i class="bi bi-globe2 text-qp-600"></i> Site vitrine</h1>
            <p class="text-sm text-gray-500">Ce que voient les visiteurs du site : fiches des salles, photos, textes et FAQ, en français, arabe et anglais ; et ses connecteurs Google et Bing. Les prix ne sont jamais affichés (« sur devis »).</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ $urlSite }}" target="_blank" rel="noopener" class="qp-bouton"><i class="bi bi-box-arrow-up-right"></i> Voir le site</a>
                @can('crm')
                    <a href="{{ route('crm.prospects') }}" class="qp-bouton-clair"><i class="bi bi-person-plus"></i> Demandes reçues (prospects « Site web »)</a>
                @endcan
            </div>
        </div>
        <div class="qp-carte min-w-44 px-4 py-2.5">
            <p class="text-xl font-bold text-qp-900 tabular-nums">{{ $demandes }}</p>
            <p class="text-xs text-gray-500">Demandes de devis du site (30 jours)</p>
        </div>
    </div>

    @if (session('succes'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
    @endif

    <div class="mb-5"><div class="inline-flex flex-wrap rounded-xl border border-qp-100 bg-surface p-1 shadow-sm" role="tablist" aria-label="Vue">
        @foreach (Page::ONGLETS as $cle => [$libelle, $icone])
            <button type="button" wire:click="choisirOnglet('{{ $cle }}')" role="tab" aria-selected="{{ $onglet === $cle ? 'true' : 'false' }}"
                class="rounded-lg px-5 py-2 text-sm font-semibold transition {{ $onglet === $cle ? 'bg-marque-800 text-white' : 'text-qp-800 hover:bg-qp-50' }}">
                <i class="bi {{ $icone }}"></i> {{ $libelle }}
            </button>
        @endforeach
    </div></div>

    @if ($onglet === 'salles')
        <div class="grid gap-5 lg:grid-cols-[18rem_1fr]">
            <nav class="qp-carte h-max p-2" aria-label="Salles">
                @forelse ($fiches as $f)
                    <div wire:key="fiche-{{ $f->id_salle }}" class="flex items-center gap-2 rounded-lg {{ $f->id_salle === $ouverte ? 'bg-qp-50' : '' }}">
                        <button type="button" wire:click="ouvrir({{ $f->id_salle }})" class="flex min-w-0 flex-1 items-center gap-2 px-3 py-2.5 text-start text-sm font-semibold {{ $f->id_salle === $ouverte ? 'text-qp-900' : 'text-gray-700 hover:text-qp-800' }}" @if ($f->id_salle === $ouverte) aria-current="true" @endif>
                            <i class="bi bi-building text-qp-500"></i>
                            <span class="truncate">{{ $f->salle?->nom }}</span>
                            <span class="ms-auto rounded-full bg-surface px-2 py-0.5 text-xs font-medium text-gray-500 tabular-nums" title="Photos">{{ $comptes[$f->id_salle] ?? 0 }} <i class="bi bi-image"></i></span>
                        </button>
                        <button type="button" wire:click="basculerVisible({{ $f->id_salle }})" class="qp-bouton-icone me-1 {{ $f->visible ? 'text-emerald-600' : 'text-gray-400' }}"
                            title="{{ $f->visible ? 'Visible sur le site : cliquer pour masquer' : 'Masquée : cliquer pour afficher' }}" aria-label="{{ $f->visible ? 'Masquer' : 'Afficher' }} {{ $f->salle?->nom }}">
                            <i class="bi {{ $f->visible ? 'bi-eye-fill' : 'bi-eye-slash' }}"></i>
                        </button>
                    </div>
                @empty
                    <p class="p-3 text-sm text-gray-500">Aucune salle active.</p>
                @endforelse
            </nav>

            @if ($ouverteFiche)
                <div class="space-y-5">
                    <form wire:submit="enregistrerFiche" class="qp-carte p-5" wire:key="form-{{ $ouverte }}">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-bold text-qp-900"><i class="bi bi-building text-qp-500"></i> {{ $ouverteFiche->salle?->nom }}</h2>
                            @if ($ouverteFiche->visible)
                                <a href="{{ route('vitrine.salle', ['langue' => 'fr', 'slug' => $ouverteFiche->slug]) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-box-arrow-up-right"></i> Voir la page</a>
                            @else
                                <span class="qp-badge bg-gray-100 text-gray-600"><i class="bi bi-eye-slash"></i> Masquée sur le site</span>
                            @endif
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-[1fr_9rem_12rem_7rem]">
                            <div>
                                <label for="f-slug" class="qp-label">Adresse de la page</label>
                                <div class="flex items-center rounded-lg"><span class="me-1 text-sm whitespace-nowrap text-gray-400">…/salles/</span><input id="f-slug" type="text" wire:model="fiche.slug" class="qp-champ" dir="ltr"></div>
                                @error('fiche.slug')<p class="qp-erreur">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="f-cap" class="qp-label">Capacité (invités)</label>
                                <input id="f-cap" type="number" min="1" wire:model="fiche.capacite" class="qp-champ" placeholder="—">
                                @error('fiche.capacite')<p class="qp-erreur">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="f-espace" class="qp-label">Espace</label>
                                <select id="f-espace" wire:model="fiche.espace" class="qp-champ">
                                    <option value="">Non précisé</option>
                                    @foreach (Page::ESPACES as $cle => $lib)<option value="{{ $cle }}">{{ $lib }}</option>@endforeach
                                </select>
                                @error('fiche.espace')<p class="qp-erreur">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="f-ordre" class="qp-label">Ordre</label>
                                <input id="f-ordre" type="number" min="0" wire:model="fiche.ordre" class="qp-champ">
                                @error('fiche.ordre')<p class="qp-erreur">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <label class="mt-3 inline-flex items-center gap-2 text-sm font-medium text-gray-700"><input type="checkbox" wire:model="fiche.visible" class="rounded text-qp-700"> Visible sur le site</label>

                        <div class="mt-5 grid gap-4 xl:grid-cols-3">
                            @foreach ($langues as $l => $nomLangue)
                                <fieldset class="rounded-xl border border-gray-200 p-4" dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}">
                                    <legend class="px-1 text-sm font-bold text-qp-800" dir="ltr">{{ $nomLangue }} @if ($l === 'fr')<span class="font-normal text-gray-400">(utilisé si une langue est vide)</span>@endif</legend>
                                    <label for="f-acc-{{ $l }}" class="qp-label">Accroche</label>
                                    <input id="f-acc-{{ $l }}" type="text" wire:model="fiche.accroche_{{ $l }}" maxlength="160" class="qp-champ">
                                    @error('fiche.accroche_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                                    <label for="f-desc-{{ $l }}" class="qp-label mt-3">Description</label>
                                    <textarea id="f-desc-{{ $l }}" wire:model="fiche.description_{{ $l }}" rows="6" maxlength="4000" class="qp-champ"></textarea>
                                    @error('fiche.description_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                                </fieldset>
                            @endforeach
                        </div>

                        <div class="mt-5 flex justify-end">
                            <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerFiche"><i class="bi bi-check2"></i> Enregistrer la fiche</button>
                        </div>
                    </form>

                    @include('livewire.site-vitrine.photos', ['galerie' => false])
                </div>
            @endif
        </div>
    @elseif ($onglet === 'galerie')
        @include('livewire.site-vitrine.photos', ['galerie' => true])
    @elseif ($onglet === 'artistes')
        <livewire:site-vitrine.artistes :key="'vitrine-artistes'" />
    @elseif ($onglet === 'prestations')
        <div class="grid gap-5 xl:grid-cols-2">
            @foreach (\App\Services\Vitrine\MediasVitrine::PAGES as $pagePrestation)
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-qp-900"><i class="bi {{ $pagePrestation === 'photographe' ? 'bi-camera-fill' : 'bi-car-front-fill' }} text-qp-500"></i> Page {{ $pagePrestation === 'photographe' ? 'Photographe' : 'Limousine' }}</h2>
                        <a href="{{ route('vitrine.'.$pagePrestation, ['langue' => 'fr']) }}" target="_blank" rel="noopener" class="text-sm font-semibold text-qp-700 hover:underline"><i class="bi bi-box-arrow-up-right"></i> Voir la page</a>
                    </div>
                    <p class="text-xs text-gray-500">Le texte de présentation se modifie dans « Textes du site » ({{ $pagePrestation === 'photographe' ? 'Service : photographe' : 'Service : limousine' }}).@if ($pagePrestation === 'photographe') Les packs viennent de « Tarifs & artistes ».@endif</p>
                    <livewire:site-vitrine.medias :cible="$pagePrestation" :key="'medias-'.$pagePrestation" />
                </div>
            @endforeach
        </div>
    @elseif ($onglet === 'heros')
        <livewire:site-vitrine.heros :key="'vitrine-heros'" />
    @elseif ($onglet === 'faq')
        <livewire:site-vitrine.faq :key="'vitrine-faq'" />
    @elseif ($onglet === 'connecteurs')
        <livewire:site-vitrine.connecteurs :key="'vitrine-connecteurs'" />
    @else
        <form wire:submit="enregistrerTextes" class="space-y-4">
            <p class="text-sm text-gray-500"><i class="bi bi-info-circle"></i> Un champ laissé vide affiche le texte par défaut (en gris). Le français est utilisé si une traduction manque.</p>
            @foreach (SiteVitrine::TEXTES as $cle => [$libelle, $long])
                <div class="qp-carte p-5" wire:key="texte-{{ $cle }}">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-bold text-qp-900">{{ $libelle }}</h2>
                        <button type="button" wire:click="textesParDefaut('{{ $cle }}')" class="text-xs font-semibold text-gray-500 hover:text-qp-700"><i class="bi bi-arrow-counterclockwise"></i> Texte par défaut</button>
                    </div>
                    <div class="grid gap-3 xl:grid-cols-3">
                        @foreach ($langues as $l => $nomLangue)
                            <div dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}">
                                <label for="t-{{ $cle }}-{{ $l }}" class="qp-label" dir="ltr">{{ $nomLangue }}</label>
                                @if ($long)
                                    <textarea id="t-{{ $cle }}-{{ $l }}" wire:model="textes.{{ $cle }}.{{ $l }}" rows="3" maxlength="2000" class="qp-champ" placeholder="{{ trans('vitrine.defauts.'.$cle, [], $l) }}"></textarea>
                                @else
                                    <input id="t-{{ $cle }}-{{ $l }}" type="text" wire:model="textes.{{ $cle }}.{{ $l }}" maxlength="2000" class="qp-champ" placeholder="{{ trans('vitrine.defauts.'.$cle, [], $l) }}">
                                @endif
                                @error('textes.'.$cle.'.'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <div class="sticky bottom-4 flex justify-end">
                <button type="submit" class="qp-bouton shadow-lg" wire:loading.attr="disabled" wire:target="enregistrerTextes"><i class="bi bi-check2"></i> Enregistrer les textes</button>
            </div>
        </form>
    @endif
</div>
