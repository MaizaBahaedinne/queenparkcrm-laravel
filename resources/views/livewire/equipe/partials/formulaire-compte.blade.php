@php
    use App\Services\Equipe\ComptesService;
    use App\Support\Permissions;
    $types = ComptesService::types();
    $compte = $editionId ? \App\Models\Utilisateur::find($editionId) : null;
    $soi = $compte?->is(auth()->user());
    $ficheLiee = $compte ? \App\Models\Serveur::where('id_utilisateur', $compte->id)->first() : null;
    $personnel = ComptesService::estPersonnel($role) && (! $compte || $compte->role !== $role || ComptesService::doitAvoirFiche($compte));
    $etape = 'mb-2 text-xs font-semibold tracking-wide text-gray-500 uppercase';
@endphp
<h2 id="titre-formulaire" class="text-lg font-bold text-qp-900">{{ $compte ? 'Modifier : '.$compte->nom : 'Nouveau compte' }}</h2>
<form wire:submit="enregistrerCompte" class="mt-5 space-y-6" autocomplete="off">
    <div>
        <label for="f-role" class="{{ $etape }} block">1. Type de compte</label>
        <select wire:model.live="role" id="f-role" @disabled($soi) class="qp-champ font-semibold sm:max-w-sm">
            @foreach ($soi ? $types : ComptesService::typesPour(auth()->user()) as $cle => $t)<option value="{{ $cle }}">{{ $t['label'] }}</option>@endforeach
        </select>
        @if ($soi)<p class="mt-1 text-xs text-gray-500">Vous ne pouvez pas changer le type de votre propre compte.</p>@endif
        @error('role') <p class="qp-erreur">{{ $message }}</p> @enderror
    </div>

    <fieldset class="space-y-3" x-data="{ voir: false }">
        <legend class="{{ $etape }}">2. La personne</legend>
        @if ($personnel)
            @if ($ficheLiee)
                <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800"><i class="bi bi-person-vcard"></i> Fiche dans « Personnel & serveurs » : <b>{{ $ficheLiee->nom }}</b></p>
            @else
                <div>
                    <label for="f-personne" class="qp-label"><i class="bi bi-person-vcard"></i> Fiche dans « Personnel & serveurs »</label>
                    <select wire:model.live="personne" id="f-personne" class="qp-champ sm:max-w-md">
                        @if ($compte)<option value="">— Laisser sans fiche pour l'instant —</option>@endif
                        <option value="nouvelle">Créer sa fiche (nouvelle personne)</option>
                        @foreach (ComptesService::personnesSansCompte() as $p)
                            <option value="{{ $p->id }}">{{ $p->nom }}{{ isset($types[$p->poste]) ? ' · '.$types[$p->poste]['label'] : '' }} (sans compte)</option>
                        @endforeach
                    </select>
                    @if ($compte && $personne === '')<p class="mt-1 text-xs text-amber-700"><i class="bi bi-exclamation-triangle"></i> Ce compte n'est relié à aucune personne du personnel.</p>@endif
                    @error('personne') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            @endif
        @endif
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="f-nom" class="qp-label">Nom et prénom</label>
                <input wire:model.blur="nom" id="f-nom" maxlength="255" required class="qp-champ">
                @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="f-email" class="qp-label">E-mail de connexion</label>
                <input wire:model="email" id="f-email" type="email" maxlength="255" required class="qp-champ">
                @error('email') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <label for="f-mdp" class="qp-label">{{ $compte ? 'Nouveau mot de passe' : 'Mot de passe' }} <span class="font-normal text-gray-400">({{ $compte ? "vide = on garde l'ancien" : '6 caractères minimum' }})</span></label>
            <div class="flex gap-2 sm:max-w-md">
                <input wire:model="mot_de_passe" id="f-mdp" :type="voir ? 'text' : 'password'" minlength="6" @unless ($compte) required @endunless autocomplete="new-password" class="qp-champ">
                <button type="button" x-on:click="voir = !voir" class="qp-bouton-clair px-3" :aria-label="voir ? 'Cacher le mot de passe' : 'Afficher le mot de passe'"><i class="bi" :class="voir ? 'bi-eye-slash' : 'bi-eye'"></i></button>
            </div>
            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
    </fieldset>

    <fieldset>
        <legend class="{{ $etape }}">3. Pages autorisées</legend>
        @php $tout = ! empty($types[$role]['toutes_pages']); @endphp
        @if ($tout)
            <p class="mb-3 rounded-lg border border-dashed border-red-400 bg-red-50 px-3 py-2.5 text-sm text-red-800"><i class="bi bi-shield-fill-check"></i> Un super admin voit toujours toutes les pages : les cases ne changent rien pour lui.</p>
        @elseif (! empty($types[$role]['lecture_seule']))
            <p class="mb-3 rounded-lg border border-dashed border-teal-500 bg-teal-50 px-3 py-2.5 text-sm text-teal-800"><i class="bi bi-eye-fill"></i> Ce compte voit les pages cochées mais ne peut rien y modifier.</p>
        @elseif ($types[$role]['propre_espace'])
            <p class="mb-3 rounded-lg border border-dashed border-emerald-500 bg-emerald-50 px-3 py-2.5 text-sm text-emerald-800"><i class="bi bi-info-circle-fill"></i> Ce compte a son propre écran. Les pages cochées s'ajoutent à son écran.</p>
        @endif
            <div class="space-y-3">
                @foreach (Permissions::GROUPES as $groupe => $mods)
                    <div>
                        <p class="mb-1 text-xs font-semibold text-gray-500">{{ $groupe }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($mods as $cle => [$label, $icone])
                                @php $coche = $tout || in_array($cle, $pages, true); $sensible = $cle === 'utilisateur'; @endphp
                                <label wire:key="page-{{ $cle }}" class="{{ $tout ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }} rounded-full border px-3 py-1 text-xs font-medium transition has-focus-visible:ring-2 has-focus-visible:ring-qp-300
                                    {{ $coche ? ($sensible ? 'border-red-600 bg-red-600 text-white' : 'border-marque-800 bg-marque-800 text-white') : 'border-gray-300 bg-surface text-gray-700 hover:border-qp-400' }}">
                                    <input type="checkbox" wire:model.live="pages" value="{{ $cle }}" @disabled($tout) class="sr-only"> <i class="bi {{ $icone }}"></i> {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($soi && ! $tout)<p class="mt-2 text-xs text-gray-500">« Comptes & accès » reste sur votre compte, pour ne pas vous bloquer.</p>@endif
    </fieldset>

    <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
        <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerCompte"><i class="bi bi-check-lg"></i> {{ $compte ? 'Enregistrer' : 'Créer le compte' }}</button>
    </div>
</form>
