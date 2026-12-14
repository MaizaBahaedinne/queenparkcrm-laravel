@php
    $fiche = $editionId ? \App\Models\Serveur::find($editionId) : null;
    $compteFiche = $fiche?->id_utilisateur ? \App\Models\Utilisateur::find($fiche->id_utilisateur) : null;
    $etape = 'mb-2 text-xs font-semibold tracking-wide text-gray-500 uppercase';
    $choix = fn ($actif) => 'flex-1 cursor-pointer rounded-xl border p-3 text-sm transition '.($actif ? 'border-marque-700 bg-qp-50 ring-1 ring-marque-700' : 'border-gray-300 bg-surface hover:border-qp-300');
@endphp
<h2 id="titre-formulaire" class="text-lg font-bold text-qp-900">{{ $fiche ? 'Modifier : '.$fiche->nom : 'Nouvel employé' }}</h2>
<form wire:submit="enregistrerEmploye" class="mt-5 space-y-6" autocomplete="off">
    <fieldset>
        <legend class="{{ $etape }}">1. Payé comment ?</legend>
        <div class="flex gap-3">
            <label class="{{ $choix($type_employe === 'serveur') }}"><input type="radio" wire:model.live="type_employe" value="serveur" class="sr-only">
                <span class="block font-semibold text-gray-900"><i class="bi bi-clock-history"></i> Par jour</span><span class="text-xs text-gray-500">Serveur payé par soirée</span></label>
            <label class="{{ $choix($type_employe === 'personnel') }}"><input type="radio" wire:model.live="type_employe" value="personnel" class="sr-only">
                <span class="block font-semibold text-gray-900"><i class="bi bi-calendar-check"></i> Par mois</span><span class="text-xs text-gray-500">Salarié avec salaire fixe</span></label>
        </div>
        @if ($type_employe === 'personnel')
            <div class="mt-3 sm:max-w-xs">
                <label for="f-salaire" class="qp-label">Salaire mensuel (TND)</label>
                <input wire:model="salaire" id="f-salaire" type="number" step="0.001" min="0" required class="qp-champ">
                @error('salaire') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        @endif
    </fieldset>

    <fieldset class="space-y-3">
        <legend class="{{ $etape }}">2. La personne</legend>
        <div>
            <label for="f-nom" class="qp-label">Nom et prénom</label>
            <input wire:model="nom" id="f-nom" maxlength="255" required class="qp-champ">
            @error('nom') <p class="qp-erreur">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="f-poste" class="qp-label"><i class="bi bi-briefcase"></i> Il fait quoi ?</label>
                <select wire:model.live="poste" id="f-poste" @unless ($fiche) required @endunless class="qp-champ">
                    <option value="">— Choisir —</option>
                    @foreach (\App\Services\Equipe\ComptesService::types() as $cle => $t)<option value="{{ $cle }}">{{ $t['label'] }}</option>@endforeach
                </select>
                @error('poste') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            @php
                $responsables = \App\Models\Serveur::when($fiche, fn ($q) => $q->whereKeyNot($fiche->id))->orderBy('nom')->get(['id', 'nom', 'poste']);
                $typesPostes = \App\Services\Equipe\ComptesService::types();
                $departementsListe = \App\Models\Departement::orderBy('nom')->get(['id', 'nom']);
            @endphp
            <div>
                <label for="f-manager" class="qp-label"><i class="bi bi-diagram-3"></i> Son manager</label>
                <select wire:model="id_manager" id="f-manager" class="qp-champ">
                    <option value="">— Pas de manager —</option>
                    @foreach ($responsables as $m)<option value="{{ $m->id }}">{{ $m->nom }}{{ isset($typesPostes[$m->poste]) ? ' · '.$typesPostes[$m->poste]['label'] : '' }}</option>@endforeach
                </select>
                @error('id_manager') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="f-departement" class="qp-label"><i class="bi bi-building"></i> Département</label>
                <select wire:model="id_departement" id="f-departement" class="qp-champ">
                    <option value="">{{ $departementsListe->isEmpty() ? 'Aucun département pour l\'instant' : '— Sans département —' }}</option>
                    @foreach ($departementsListe as $dep)<option value="{{ $dep->id }}">{{ $dep->nom }}</option>@endforeach
                </select>
                @if ($departementsListe->isEmpty())<p class="mt-1 text-xs text-gray-500">Créez-les avec le bouton « Départements » de la page Personnel.</p>@endif
                @error('id_departement') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="f-acces" class="qp-label">Ce qu'il voit</label>
                <select wire:model="type_acces" id="f-acces" class="qp-champ">
                    <option value="affecte">Occasionnel : seulement les fêtes où il est affecté</option>
                    <option value="permanent">Chef d'équipe : toutes les fêtes, il affecte l'équipe</option>
                </select>
            </div>
        </div>
    </fieldset>

    @php
        $compteIci = \App\Services\Equipe\PersonnelService::compteIci($this->poste !== '' ? $this->poste : $fiche?->poste);
        $moiSuper = $compteFiche && auth()->user()->estSuperAdmin();
    @endphp
    @if ($compteFiche && ! $compteFiche->estServeur())
        <fieldset>
            <legend class="{{ $etape }}">3. Son compte</legend>
            @if ($moiSuper)
                <div class="mb-3 sm:max-w-md">
                    <label for="f-email-compte" class="qp-label"><i class="bi bi-key"></i> E-mail de connexion <span class="font-normal text-gray-400">(super admin)</span></label>
                    <input wire:model="email" id="f-email-compte" type="email" maxlength="255" required class="qp-champ">
                    @error('email') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            @else
            <p class="text-sm text-gray-600"><i class="bi bi-key"></i> {{ $compteFiche->email }} · {{ $compteFiche->libelleRole() }} <span class="text-gray-400">(se gère dans « Comptes & accès »)</span></p>
            @endif
        </fieldset>
    @elseif (! $compteFiche)
        <fieldset x-data="{ voir: false }">
            <legend class="{{ $etape }}">3. Son compte</legend>
            @if ($this->peutComptes())
                <div class="mb-3 sm:max-w-md">
                    <label for="f-compte-existant" class="qp-label"><i class="bi bi-link-45deg"></i> Il a déjà un compte ? Le relier</label>
                    <select wire:model.live="compte_existant" id="f-compte-existant" class="qp-champ">
                        <option value="">— Non —</option>
                        @foreach (\App\Services\Equipe\ComptesService::comptesAReliers(auth()->user()) as $cpt)
                            <option value="{{ $cpt->id }}">{{ $cpt->nom }} · {{ $cpt->email }}{{ $cpt->fiche_actuelle ? ' (relié à « '.$cpt->fiche_actuelle.' »)' : '' }}</option>
                        @endforeach
                    </select>
                    @error('compte_existant') <p class="qp-erreur">{{ $message }}</p> @enderror
                    @if ($compte_existant !== '' && ($actuelle = \App\Models\Serveur::where('id_utilisateur', (int) $compte_existant)->value('nom')))
                        <p class="mt-1 text-xs text-amber-700"><i class="bi bi-exclamation-triangle"></i> Ce compte est relié à « {{ $actuelle }} » : cette fiche restera dans le personnel, sans compte (supprimez-la si c'est un doublon).</p>
                    @endif
                </div>
            @endif
            @if ($compte_existant !== '')
                <p class="text-xs text-gray-500">Il se connectera avec ce compte (même e-mail, même mot de passe).</p>
            @elseif (! $compteIci)
                <p class="text-sm text-gray-600"><i class="bi bi-info-circle"></i> Pas de compte. Pour qu'il se connecte, créez son compte dans <b>« Comptes & accès »</b> et choisissez cette personne.</p>
            @else
            <label class="mb-3 flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-800">
                <input type="checkbox" wire:model.live="avec_compte" class="size-4 rounded border-gray-300 text-marque-700">
                {{ $fiche ? 'Lui créer un nouveau compte pour se connecter' : 'Il se connecte à l\'application (créer son compte)' }}
            </label>
            @if ($avec_compte)
            <label for="f-mdp" class="qp-label">Mot de passe <span class="font-normal text-gray-400">(6 caractères minimum)</span></label>
            <div class="flex gap-2 sm:max-w-md">
                <input wire:model="mot_de_passe" id="f-mdp" :type="voir ? 'text' : 'password'" minlength="6" required autocomplete="new-password" class="qp-champ">
                <button type="button" x-on:click="voir = !voir" class="qp-bouton-clair px-3" :aria-label="voir ? 'Cacher le mot de passe' : 'Afficher le mot de passe'"><i class="bi" :class="voir ? 'bi-eye-slash' : 'bi-eye'"></i></button>
            </div>
            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
            <p class="mt-1 text-xs text-gray-500">L'e-mail de connexion est créé tout seul à partir du nom.</p>
            @else
            <p class="text-xs text-gray-500">Il reste dans le personnel (fêtes, salaire) sans se connecter.</p>
            @endif
            @endif
        </fieldset>
    @else
        <fieldset x-data="{ voir: false }">
            <legend class="{{ $etape }}">3. Son compte</legend>
            @if ($moiSuper)
                <div class="mb-3 sm:max-w-md">
                    <label for="f-email-compte" class="qp-label"><i class="bi bi-key"></i> E-mail de connexion <span class="font-normal text-gray-400">(super admin)</span></label>
                    <input wire:model="email" id="f-email-compte" type="email" maxlength="255" required class="qp-champ">
                    @error('email') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            @else
            <p class="mb-1 text-sm text-gray-500"><i class="bi bi-key"></i> {{ $compteFiche->email }}</p>
            @endif
            <label for="f-mdp" class="qp-label">Nouveau mot de passe <span class="font-normal text-gray-400">(vide = on garde l'ancien)</span></label>
            <div class="flex gap-2 sm:max-w-md">
                <input wire:model="mot_de_passe" id="f-mdp" :type="voir ? 'text' : 'password'" minlength="6" autocomplete="new-password" class="qp-champ">
                <button type="button" x-on:click="voir = !voir" class="qp-bouton-clair px-3" :aria-label="voir ? 'Cacher le mot de passe' : 'Afficher le mot de passe'"><i class="bi" :class="voir ? 'bi-eye-slash' : 'bi-eye'"></i></button>
            </div>
            @error('mot_de_passe') <p class="qp-erreur">{{ $message }}</p> @enderror
        </fieldset>
    @endif

    @php
        $rhRempli = collect($rh)->filter(fn ($v) => trim((string) $v) !== '')->isNotEmpty();
    @endphp
    <details class="group rounded-xl border border-gray-200 p-4" @if ($rhRempli || $errors->has('rh.*')) open @endif>
        <summary class="cursor-pointer list-none text-xs font-semibold tracking-wide text-gray-500 uppercase">
            <i class="bi bi-chevron-right inline-block transition group-open:rotate-90"></i> 4. Informations RH <span class="font-normal normal-case text-gray-400">(facultatif : contact, contrat, CNSS, RIB…)</span>
        </summary>
        <div class="mt-4 space-y-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="rh-tel" class="qp-label"><i class="bi bi-telephone"></i> Téléphone</label>
                    <input wire:model="rh.telephone" id="rh-tel" type="tel" inputmode="tel" maxlength="20" placeholder="22 123 456" class="qp-champ">
                    @error('rh.telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rh-cin" class="qp-label"><i class="bi bi-person-vcard"></i> N° CIN</label>
                    <input wire:model="rh.cin" id="rh-cin" maxlength="20" placeholder="12345678" class="qp-champ">
                    @error('rh.cin') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rh-naissance" class="qp-label">Date de naissance</label>
                    <input wire:model="rh.date_naissance" id="rh-naissance" type="date" class="qp-champ">
                    @error('rh.date_naissance') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rh-adresse" class="qp-label">Adresse</label>
                    <input wire:model="rh.adresse" id="rh-adresse" maxlength="255" class="qp-champ">
                    @error('rh.adresse') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="rh-contrat" class="qp-label"><i class="bi bi-file-earmark-text"></i> Contrat</label>
                    <select wire:model.live="rh.contrat" id="rh-contrat" class="qp-champ">
                        <option value="">—</option>
                        @foreach (\App\Models\Serveur::CONTRATS as $cle => $libelle)<option value="{{ $cle }}">{{ $libelle }}</option>@endforeach
                    </select>
                    @error('rh.contrat') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rh-embauche" class="qp-label">Date d'embauche</label>
                    <input wire:model="rh.date_embauche" id="rh-embauche" type="date" class="qp-champ">
                    @error('rh.date_embauche') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                @if (in_array($rh['contrat'] ?? '', ['cdd', 'sivp', 'saisonnier', 'stage'], true))
                    <div>
                        <label for="rh-fin" class="qp-label">Fin du contrat</label>
                        <input wire:model="rh.date_fin_contrat" id="rh-fin" type="date" class="qp-champ">
                        @error('rh.date_fin_contrat') <p class="qp-erreur">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="rh-cnss" class="qp-label"><i class="bi bi-shield-plus"></i> N° CNSS</label>
                    <input wire:model="rh.cnss" id="rh-cnss" maxlength="30" class="qp-champ">
                    @error('rh.cnss') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rh-rib" class="qp-label"><i class="bi bi-bank"></i> RIB <span class="font-normal text-gray-400">(20 chiffres)</span></label>
                    <input wire:model="rh.rib" id="rh-rib" inputmode="numeric" maxlength="30" class="qp-champ font-mono">
                    @error('rh.rib') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="rh-urgence" class="qp-label"><i class="bi bi-heart-pulse"></i> Personne à prévenir</label>
                    <input wire:model="rh.urgence_nom" id="rh-urgence" maxlength="255" placeholder="Nom et lien (ex. : sa mère)" class="qp-champ">
                    @error('rh.urgence_nom') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rh-urgence-tel" class="qp-label">Son téléphone</label>
                    <input wire:model="rh.urgence_telephone" id="rh-urgence-tel" type="tel" inputmode="tel" maxlength="20" class="qp-champ">
                    @error('rh.urgence_telephone') <p class="qp-erreur">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="rh-notes" class="qp-label">Notes RH</label>
                <textarea wire:model="rh.notes_rh" id="rh-notes" rows="2" maxlength="2000" class="qp-champ"></textarea>
                @error('rh.notes_rh') <p class="qp-erreur">{{ $message }}</p> @enderror
            </div>
        </div>
    </details>

    <fieldset x-data="appareilPhoto('photo')">
        <legend class="{{ $etape }}">Photo <span class="font-normal normal-case text-gray-400">(facultatif)</span></legend>
        <div class="flex flex-wrap items-center gap-3">
            @if ($photo && ! $errors->has('photo'))
                <img src="{{ $photo->temporaryUrl() }}" alt="Nouvelle photo" class="size-16 rounded-full object-cover shadow">
            @elseif ($fiche && ($url = \App\Services\Equipe\PersonnelService::urlPhoto($fiche->photo)))
                <img src="{{ $url }}" alt="Photo actuelle" class="size-16 rounded-full object-cover shadow">
            @endif
            <label class="qp-bouton-clair cursor-pointer py-1.5"><i class="bi bi-upload"></i> Importer
                <input type="file" wire:model="photo" accept="image/*" class="sr-only"></label>
            <button type="button" x-on:click="ouvrir()" x-show="!ouverte" class="qp-bouton-clair py-1.5"><i class="bi bi-camera"></i> Appareil photo</button>
            <span wire:loading wire:target="photo" class="text-sm text-gray-500">Envoi…</span>
        </div>
        <p x-show="erreur" x-text="erreur" class="qp-erreur" x-cloak></p>
        <div x-show="ouverte" x-cloak class="mt-3 max-w-sm text-center">
            <video x-ref="video" autoplay playsinline class="w-full rounded-lg bg-gray-900"></video>
            <canvas x-ref="canvas" class="hidden"></canvas>
            <div class="mt-2 flex justify-center gap-2">
                <button type="button" x-on:click="prendre()" class="qp-bouton py-1.5"><i class="bi bi-camera"></i> Prendre la photo</button>
                <button type="button" x-on:click="arreter()" class="qp-bouton-clair py-1.5">Fermer</button>
            </div>
        </div>
        @error('photo') <p class="qp-erreur">{{ $message }}</p> @enderror
    </fieldset>

    <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
        <button type="button" wire:click="fermer" class="qp-bouton-clair">Annuler</button>
        <button type="submit" class="qp-bouton" wire:loading.attr="disabled" wire:target="enregistrerEmploye, photo"><i class="bi bi-check-lg"></i> {{ $fiche ? 'Enregistrer' : "Enregistrer l'employé" }}</button>
    </div>
</form>
