@php $avatar = $u->urlAvatarAffiche(); $photoCompte = $u->urlAvatar(); @endphp
<div class="relative" x-data="{ ouvert: false }" x-on:click.outside="ouvert = false" x-on:keydown.escape.window="ouvert = false">
    <button type="button" x-on:click="ouvert = !ouvert" x-bind:aria-expanded="ouvert" aria-haspopup="menu"
        class="flex items-center gap-2 rounded-full py-1 pe-3 ps-1 transition hover:bg-qp-100/70">
        @if ($avatar)
            <img src="{{ $avatar }}" alt="" class="size-9 rounded-full object-cover ring-2 ring-qp-100">
        @else
            <span class="flex size-9 items-center justify-center rounded-full bg-marque-800 text-xs font-bold text-white ring-2 ring-qp-100">{{ $u->initiales }}</span>
        @endif
        <span class="hidden max-w-40 truncate text-sm font-semibold text-gray-800 capitalize sm:inline">{{ $u->nom }}</span>
        <i class="bi bi-chevron-down hidden text-xs text-gray-500 sm:inline"></i>
        <span class="sr-only">{{ __('Menu du compte') }}</span>
    </button>

    <div x-cloak x-show="ouvert" x-transition.origin.top.right role="menu" class="fixed inset-x-2 top-16 z-40 sm:absolute sm:inset-x-auto sm:top-auto sm:end-0 sm:mt-2 sm:w-72 rounded-xl border border-qp-100 bg-surface p-2 text-sm shadow-xl">
        <div class="flex items-center gap-3 border-b border-gray-100 px-2 pb-3 pt-1">
            @if ($avatar)
                <img src="{{ $avatar }}" alt="" class="size-12 rounded-full object-cover">
            @else
                <span class="flex size-12 items-center justify-center rounded-full bg-marque-800 font-bold text-white">{{ $u->initiales }}</span>
            @endif
            <div class="min-w-0">
                <p class="truncate font-bold capitalize">{{ $u->nom }}</p>
                <p class="truncate text-xs text-gray-500">{{ $u->email }}</p>
                <p class="mt-0.5 inline-block rounded-full bg-qp-100 px-2 text-xs font-semibold text-qp-800">{{ __($u->libelleRole()) }}</p>
            </div>
        </div>
        <button type="button" role="menuitem" x-on:click="ouvert = false" wire:click="ouvrir('profil')" class="mt-1 flex w-full items-center gap-3 rounded-lg px-2 py-2 text-start hover:bg-qp-50"><i class="bi bi-person-gear text-base text-qp-700"></i> {{ __('Mon profil') }}</button>
        <button type="button" role="menuitem" x-on:click="ouvert = false" wire:click="ouvrir('mot_de_passe')" class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-start hover:bg-qp-50"><i class="bi bi-key text-base text-qp-700"></i> {{ __('Mot de passe') }}</button>
        {{-- 🌗 Thème : clair, sombre ou comme le téléphone / l'ordinateur --}}
        <div x-data="choixTheme" class="mt-1 border-t border-gray-100 px-2 pb-1 pt-2">
            <p class="mb-1.5 flex items-center gap-3 text-gray-600"><i class="bi text-base text-qp-700" :class="icone()"></i> {{ __('Apparence') }}</p>
            <div class="grid grid-cols-3 gap-1 rounded-lg bg-qp-50 p-1" role="radiogroup" aria-label="{{ __('Thème') }}">
                <template x-for="[cle, libelle, ic] in choix" :key="cle">
                    <button type="button" role="radio" :aria-checked="theme === cle" x-on:click="choisir(cle)"
                        class="flex flex-col items-center gap-0.5 rounded-md px-1 py-1.5 text-xs transition"
                        :class="theme === cle ? 'bg-surface font-semibold text-qp-800 shadow-sm' : 'text-gray-600 hover:text-qp-800'">
                        <i class="bi text-base" :class="ic"></i><span x-text="libelle"></span>
                    </button>
                </template>
            </div>
        </div>
        @include('layouts.partials.changer-interface', ['style' => 'menu'])
        <form method="POST" action="{{ route('deconnexion') }}" class="mt-1 border-t border-gray-100 pt-1">
            @csrf
            <button type="submit" role="menuitem" class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-start text-red-700 hover:bg-red-50"><i class="bi bi-box-arrow-right text-base"></i> {{ __('Se déconnecter') }}</button>
        </form>
    </div>

    @if (session('succes-profil'))
        <div x-data="{ v: true }" x-init="setTimeout(() => v = false, 3000)" x-show="v" x-transition class="absolute end-0 z-40 mt-2 w-max rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-lg" role="status">
            <i class="bi bi-check-circle"></i> {{ session('succes-profil') }}
        </div>
    @endif

    {{-- Hors de la barre du haut (son flou enfermait la fenêtre) : attachée au corps de la page --}}
    @teleport('body')
    <div>
    @if ($fenetre)
        <div class="fixed inset-0 z-[60] flex items-start justify-center overflow-y-auto bg-marque-950/50 p-4 sm:py-16" x-on:keydown.escape.window="$wire.fermer()">
            <div class="qp-carte w-full max-w-md p-6 text-start" role="dialog" aria-modal="true" aria-labelledby="titre-profil">
                @if ($fenetre === 'profil')
                    <h2 id="titre-profil" class="text-lg font-bold text-qp-900"><i class="bi bi-person-gear"></i> {{ __('Mon profil') }}</h2>
                    <form wire:submit="enregistrerProfil" class="mt-4 space-y-4">
                        <div class="flex items-center gap-4">
                            @if ($photo && ! $errors->has('photo'))
                                <img src="{{ $photo->temporaryUrl() }}" alt="{{ __('Nouvelle photo') }}" class="size-20 rounded-full border-4 border-qp-100 object-cover">
                            @elseif ($avatar)
                                <img src="{{ $avatar }}" alt="{{ __('Photo actuelle') }}" class="size-20 rounded-full border-4 border-qp-100 object-cover">
                            @else
                                <span class="flex size-20 items-center justify-center rounded-full bg-marque-800 text-2xl font-bold text-white">{{ $u->initiales }}</span>
                            @endif
                            <div class="space-y-1">
                                <label class="qp-bouton-clair cursor-pointer py-1.5 text-sm"><i class="bi bi-camera"></i> {{ __('Choisir une photo') }}
                                    <input type="file" wire:model="photo" accept="image/*" class="sr-only"></label>
                                @if ($photoCompte && ! $photo)
                                    <button type="button" wire:click="retirerPhoto" wire:confirm="{{ __('Retirer la photo ?') }}" class="block text-xs font-semibold text-red-700 hover:underline">{{ __('Retirer la photo') }}</button>
                                @endif
                                <p wire:loading wire:target="photo" class="text-xs text-gray-500">{{ __('Envoi…') }}</p>
                            </div>
                        </div>
                        @error('photo') <p class="qp-erreur">{{ $message }}</p> @enderror
                        <div>
                            <label for="profil-nom" class="qp-label">{{ __('Nom') }}</label>
                            <input id="profil-nom" wire:model="nom" class="qp-champ" autocomplete="name">
                            @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <p class="text-xs text-gray-500">{{ __('Adresse de connexion :') }} <b><bdi dir="ltr">{{ $u->email }}</bdi></b> {{ __('(modifiable par un administrateur, page Équipe & accès).') }}</p>
                        <div class="flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">{{ __('Annuler') }}</button>
                            <button type="submit" wire:loading.attr="disabled" class="qp-bouton"><i class="bi bi-check-lg"></i> {{ __('Enregistrer') }}</button></div>
                    </form>
                @else
                    <h2 id="titre-profil" class="text-lg font-bold text-qp-900"><i class="bi bi-key"></i> {{ __('Changer mon mot de passe') }}</h2>
                    <form wire:submit="changerMotDePasse" class="mt-4 space-y-4">
                        <div>
                            <label for="mdp-actuel" class="qp-label">{{ __('Mot de passe actuel') }}</label>
                            <input id="mdp-actuel" type="password" wire:model="actuel" class="qp-champ" autocomplete="current-password">
                            @error('actuel') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="mdp-nouveau" class="qp-label">{{ __('Nouveau mot de passe') }} <span class="font-normal text-gray-500">{{ __('(8 caractères minimum)') }}</span></label>
                            <input id="mdp-nouveau" type="password" wire:model="nouveau" class="qp-champ" autocomplete="new-password">
                            @error('nouveau') <p class="qp-erreur">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="mdp-confirmation" class="qp-label">{{ __('Encore une fois') }}</label>
                            <input id="mdp-confirmation" type="password" wire:model="nouveau_confirmation" class="qp-champ" autocomplete="new-password">
                        </div>
                        <div class="flex justify-end gap-2"><button type="button" wire:click="fermer" class="qp-bouton-clair">{{ __('Annuler') }}</button>
                            <button type="submit" class="qp-bouton"><i class="bi bi-check-lg"></i> {{ __('Changer') }}</button></div>
                    </form>
                @endif
            </div>
        </div>
    @endif
    </div>
    @endteleport
</div>
