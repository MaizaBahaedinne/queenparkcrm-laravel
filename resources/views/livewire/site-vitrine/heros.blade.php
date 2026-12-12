@php
    $langues = \App\Livewire\SiteVitrine\Page::LANGUES;
    $voileApercu = ['leger' => 'opacity-60', 'moyen' => 'opacity-35', 'fort' => 'opacity-20'][$form['voile'] ?? 'moyen'] ?? 'opacity-35';
@endphp
<div class="grid gap-5 lg:grid-cols-[15rem_1fr]">
    <nav class="qp-carte h-max p-2" aria-label="Pages du site">
        @foreach ($pages as $cle => [$libelle, $icone])
            <button type="button" wire:click="choisir('{{ $cle }}')" wire:key="hero-nav-{{ $cle }}" @if ($page === $cle) aria-current="true" @endif
                class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2.5 text-start text-sm font-semibold transition {{ $page === $cle ? 'bg-qp-50 text-qp-900' : 'text-gray-700 hover:bg-gray-50 hover:text-qp-800' }}">
                <i class="bi {{ $icone }} text-qp-500"></i>
                <span class="flex-1 truncate">{{ $libelle }}</span>
                @if (in_array($cle, $personnalises, true))<span class="size-2 rounded-full bg-emerald-500" title="Personnalisé"></span>@endif
            </button>
        @endforeach
    </nav>

    <div class="space-y-5">
        @if (session('succes'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status"><i class="bi bi-check-circle me-1"></i> {{ session('succes') }}</div>
        @endif

        {{-- Aperçu --}}
        <div class="qp-carte overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-2.5">
                <p class="text-sm font-bold text-qp-900"><i class="bi bi-eye text-qp-500"></i> Aperçu</p>
                <div class="flex items-center gap-2">
                    <div class="inline-flex rounded-lg bg-gray-100 p-0.5 text-xs font-semibold">
                        @foreach (['fr' => 'FR', 'ar' => 'ع', 'en' => 'EN'] as $l => $code)
                            <button type="button" wire:click="$set('apercu', '{{ $l }}')" class="rounded-md px-2.5 py-1 {{ $apercu === $l ? 'bg-surface text-qp-800 shadow-sm' : 'text-gray-500' }}">{{ $code }}</button>
                        @endforeach
                    </div>
                    <a href="{{ $lienPage }}" target="_blank" rel="noopener" class="text-xs font-semibold text-qp-700 hover:underline"><i class="bi bi-box-arrow-up-right"></i> Voir la page</a>
                </div>
            </div>
            <div class="relative isolate overflow-hidden bg-marque-950 px-6 py-14 text-center text-white" dir="{{ $apercu === 'ar' ? 'rtl' : 'ltr' }}">
                @if ($apercuPhoto)
                    <img src="{{ $apercuPhoto }}" alt="" class="absolute inset-0 -z-10 size-full object-cover {{ $voileApercu }}">
                @endif
                <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgb(135_82_157/0.55),transparent_60%),radial-gradient(ellipse_at_bottom_right,rgb(201_161_59/0.25),transparent_55%)]"></div>
                <p class="text-[0.7rem] font-semibold tracking-[0.3em] text-[#e6cd85] uppercase">{{ $apercuTextes['surtitre'] }}</p>
                <p class="mx-auto mt-3 max-w-2xl font-serif text-3xl leading-tight sm:text-4xl">{{ $apercuTextes['titre'] }}</p>
                <div class="mx-auto mt-4 h-px w-16 bg-[#d9b65a]"></div>
                @if ($apercuTextes['intro'])<p class="mx-auto mt-4 max-w-xl text-sm text-white/80">{{ $apercuTextes['intro'] }}</p>@endif
                @unless ($apercuPhoto)<p class="mt-5 text-[0.7rem] text-white/50"><i class="bi bi-image"></i> Photo par défaut de la page (ou fond violet)</p>@endunless
            </div>
        </div>

        <form wire:submit="enregistrer" class="qp-carte p-5" wire:key="hero-form-{{ $page }}">
            {{-- Photo et voile --}}
            <div class="grid gap-5 md:grid-cols-[1fr_16rem]">
                <div>
                    <p class="qp-label">Photo de fond</p>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($apercuPhoto)
                            <img src="{{ $apercuPhoto }}" alt="" class="h-16 w-28 rounded-lg object-cover ring-1 ring-gray-200">
                        @endif
                        <label class="qp-bouton-clair cursor-pointer">
                            <i class="bi bi-upload"></i> {{ $apercuPhoto ? 'Changer la photo' : 'Choisir une photo' }}
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        @if ($apercuPhoto)
                            <button type="button" wire:click="retirerPhoto" wire:confirm="Retirer la photo de fond ? La page reprend sa photo par défaut." class="text-sm font-semibold text-red-600 hover:underline"><i class="bi bi-trash"></i> Retirer</button>
                        @endif
                        <span wire:loading wire:target="photo" class="text-sm text-gray-500"><i class="bi bi-arrow-repeat animate-spin"></i> Envoi…</span>
                    </div>
                    @error('photo')<p class="qp-erreur">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-gray-500">Paysage, au moins 1600 px de large. Elle est réduite et allégée automatiquement.</p>
                </div>
                <div>
                    <label for="hero-voile" class="qp-label">Voile sur la photo</label>
                    <select id="hero-voile" wire:model.live="form.voile" class="qp-champ">
                        @foreach ($voiles as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                    </select>
                </div>
            </div>

            {{-- Textes --}}
            <div class="mt-6 mb-2 flex items-center justify-between gap-2">
                <p class="text-sm text-gray-500"><i class="bi bi-info-circle"></i> Champ vide = texte par défaut (en gris). Le français sert si une traduction manque.</p>
                <button type="button" wire:click="textesParDefaut" class="text-xs font-semibold text-gray-500 hover:text-qp-700"><i class="bi bi-arrow-counterclockwise"></i> Textes par défaut</button>
            </div>
            <div class="grid gap-4 xl:grid-cols-3">
                @foreach ($langues as $l => $nomLangue)
                    <fieldset class="rounded-xl border border-gray-200 p-4" dir="{{ $l === 'ar' ? 'rtl' : 'ltr' }}">
                        <legend class="px-1 text-sm font-bold text-qp-800" dir="ltr">{{ $nomLangue }}</legend>
                        <label for="h-s-{{ $l }}" class="qp-label">Surtitre</label>
                        <input id="h-s-{{ $l }}" type="text" wire:model.live.debounce.400ms="form.surtitre_{{ $l }}" maxlength="120" class="qp-champ" placeholder="{{ $defauts[$l]['surtitre'] }}">
                        @error('form.surtitre_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                        <label for="h-t-{{ $l }}" class="qp-label mt-3">Titre</label>
                        <input id="h-t-{{ $l }}" type="text" wire:model.live.debounce.400ms="form.titre_{{ $l }}" maxlength="200" class="qp-champ" placeholder="{{ $defauts[$l]['titre'] }}">
                        @error('form.titre_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                        <label for="h-i-{{ $l }}" class="qp-label mt-3">Introduction</label>
                        <textarea id="h-i-{{ $l }}" wire:model.live.debounce.400ms="form.intro_{{ $l }}" rows="3" maxlength="600" class="qp-champ" placeholder="{{ $defauts[$l]['intro'] }}"></textarea>
                        @error('form.intro_'.$l)<p class="qp-erreur">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
            </div>

            <div class="mt-5 flex justify-end">
                <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrer"><i class="bi bi-check2"></i> Enregistrer l'en-tête</button>
            </div>
        </form>
    </div>
</div>
