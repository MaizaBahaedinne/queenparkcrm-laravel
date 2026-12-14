<?php

namespace App\Livewire\Equipe;

use App\Exceptions\RegleMetier;
use App\Models\Departement;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Services\Equipe\ComptesService;
use App\Services\Equipe\PersonnelService;
use App\Support\Permissions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Équipe & accès (ancien equipe.php) : deux vues sur une page.
 *  - Personnel & serveurs (permission « service ») : fiches des employés et leur compte serveur ;
 *  - Comptes & accès (permission « utilisateur », comptes admin) : comptes de connexion et pages autorisées.
 */
#[Title('Équipe & accès')]
class Page extends Component
{
    use WithFileUploads;

    #[Url]
    public string $vue = '';

    /** Personnel : « tous » (par défaut), serveurs | personnel. Comptes : « tous » (par défaut) ou un type de compte. */
    #[Url(except: '')]
    public string $onglet = '';

    /** Personnel : un seul département (son numéro), « sans » ou vide = tous. */
    #[Url(as: 'dep', except: '')]
    public string $departement = '';

    /** Recherche par nom, e-mail ou poste (personnel et comptes). */
    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    /** Formulaire ouvert : employe | compte, et la fiche / le compte modifié (null = ajout). */
    #[Locked]
    public ?string $formulaire = null;

    #[Locked]
    public ?int $editionId = null;

    // Employé
    public string $nom = '';

    public string $poste = '';

    /** « Son manager » : id d'une autre fiche, ou vide. */
    public string $id_manager = '';

    /** Département de la fiche : son numéro, ou vide. */
    public string $id_departement = '';

    /** Gestion des départements : nom du nouveau, et noms modifiés (numéro → nom). @var array<int|string, string> */
    public string $nouveau_departement = '';

    public array $noms_departements = [];

    public string $type_employe = 'serveur';

    public string $type_acces = 'affecte';

    public string $salaire = '';

    public string $mot_de_passe = '';

    /** Employé : lui créer un compte (équipe de service). */
    public bool $avec_compte = true;

    /** Informations RH de la fiche (Serveur::CHAMPS_RH). @var array<string, string> */
    public array $rh = [];

    /** Employé sans compte : le relier à un compte qui existe déjà (numéro du compte, vide = non). Réservé à « Comptes & accès ». */
    public string $compte_existant = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    // Compte
    public string $email = '';

    public string $role = 'admin';

    /** @var list<string> */
    public array $pages = [];

    /** Compte du personnel : sa personne (« nouvelle », numéro d'une fiche sans compte, ou vide = la laisser sans fiche). */
    public string $personne = '';

    public function mount(): void
    {
        abort_unless($this->peutPersonnel() || $this->peutComptes(), 403);
        $this->choisirVue($this->vue);
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    public function peutPersonnel(): bool
    {
        return $this->moi()->peutVoir('service');
    }

    /** Comme avant : permission « Comptes & accès » et un compte de l'administration. */
    public function peutComptes(): bool
    {
        return $this->moi()->peutVoir('utilisateur') && in_array($this->moi()->role, ['admin', 'super_admin'], true);
    }

    public function choisirVue(string $vue): void
    {
        $vue = in_array($vue, ['personnel', 'acces'], true) ? $vue : ($this->peutPersonnel() ? 'personnel' : 'acces');
        if ($vue === 'personnel' && ! $this->peutPersonnel()) {
            $vue = 'acces';
        }
        if ($vue === 'acces' && ! $this->peutComptes()) {
            $vue = 'personnel';
        }
        if ($vue !== $this->vue) {
            $this->onglet = '';
        }
        $this->vue = $vue;
        $valides = $vue === 'personnel' ? ['tous', 'serveurs', 'personnel'] : ['tous', ...array_keys(ComptesService::types())];
        $this->onglet = in_array($this->onglet, $valides, true) ? $this->onglet : $valides[0];
        $this->fermer();
    }

    public function choisirOnglet(string $onglet): void
    {
        $valides = $this->vue === 'personnel' ? ['tous', 'serveurs', 'personnel'] : ['tous', ...array_keys(ComptesService::types())];
        $this->onglet = in_array($onglet, $valides, true) ? $onglet : $valides[0];
    }

    #[Computed]
    public function chiffres(): array
    {
        return [
            'serveurs' => Serveur::where(fn ($q) => $q->whereNull('type_employe')->orWhere('type_employe', '<>', 'personnel'))->count(),
            'chefs' => Serveur::where('type_acces', 'permanent')->count(),
            'salaries' => Serveur::where('type_employe', 'personnel')->count(),
            'masse' => (float) Serveur::where('type_employe', 'personnel')->sum('salaire'),
            'comptes' => Utilisateur::count(),
            'sans_fiche' => Utilisateur::whereNotIn('id', Serveur::whereNotNull('id_utilisateur')->select('id_utilisateur'))->get()
                ->filter(fn ($u) => ComptesService::doitAvoirFiche($u))->count(),
            'sans_compte' => Serveur::whereNull('id_utilisateur')->count(),
        ];

    }

    #[Computed]
    public function employes()
    {
        $emails = Utilisateur::pluck('email', 'id');

        $types = ComptesService::types();

        $fiches = Serveur::orderByRaw("type_acces = 'permanent' DESC")->orderBy('nom')->get();
        $noms = $fiches->pluck('nom', 'id');
        $departements = Departement::pluck('nom', 'id');
        $equipes = $fiches->whereNotNull('id_manager')->countBy('id_manager');

        return $fiches
            ->each(fn ($e) => $e->setAttribute('email_compte', $e->id_utilisateur ? ($emails[$e->id_utilisateur] ?? null) : null)
                ->setAttribute('nom_manager', $e->id_manager ? ($noms[$e->id_manager] ?? null) : null)
                ->setAttribute('taille_equipe', $equipes[$e->id] ?? 0)
                ->setAttribute('nom_departement', $e->id_departement ? ($departements[$e->id_departement] ?? null) : null))
            ->filter(fn ($e) => match ($this->departement) {
                '' => true,
                'sans' => $e->id_departement === null,
                default => (int) $e->id_departement === (int) $this->departement,
            })
            ->filter(fn ($e) => $this->correspond([$e->nom, $e->email_compte, $e->telephone, $e->cin, $e->nom_manager, $e->nom_departement, $types[$e->poste]['label'] ?? ($e->poste === null || $e->poste === '' ? '' : $e->poste)]))
            ->groupBy(fn ($e) => $e->type_employe === 'personnel' ? 'personnel' : 'serveurs');
    }

    #[Computed]
    public function comptes()
    {
        $types = ComptesService::types();

        $fiches = Serveur::whereNotNull('id_utilisateur')->get(['id', 'nom', 'photo', 'id_utilisateur'])->keyBy('id_utilisateur');

        return Utilisateur::orderByRaw("role = 'super_admin' DESC")->orderBy('nom')->get()
            ->each(fn ($u) => $u->setRelation('serveur', $fiches[$u->id] ?? null))
            ->filter(fn ($u) => $this->correspond([$u->nom, $u->email, $types[$u->role]['label'] ?? '']))
            ->groupBy(fn ($u) => array_key_exists((string) $u->role, $types) ? $u->role : 'admin');
    }

    /** La recherche (sans accents ni majuscules) se trouve dans un de ces textes. */
    private function correspond(array $textes): bool
    {
        $cherche = Str::lower(Str::ascii(trim($this->recherche)));

        return $cherche === '' || collect($textes)->contains(fn ($t) => str_contains(Str::lower(Str::ascii((string) $t)), $cherche));
    }

    public function updatedRecherche(): void
    {
        // Une recherche cherche dans tout le personnel / tous les types de comptes.
        if (trim($this->recherche) !== '') {
            $this->onglet = 'tous';
        }
        unset($this->employes, $this->comptes);
    }

    // ───────────── Personnel ─────────────

    public function nouvelEmploye(): void
    {
        abort_unless($this->peutPersonnel(), 403);
        $this->fermer();
        $this->formulaire = 'employe';
        $this->type_employe = $this->onglet === 'personnel' ? 'personnel' : 'serveur';
    }

    public function modifierEmploye(int $id): void
    {
        abort_unless($this->peutPersonnel(), 403);
        $e = Serveur::findOrFail($id);
        $this->fermer();
        $this->formulaire = 'employe';
        $this->editionId = $e->id;
        $this->nom = (string) $e->nom;
        $this->poste = (string) $e->poste;
        $this->id_manager = $e->id_manager ? (string) $e->id_manager : '';
        $this->id_departement = $e->id_departement ? (string) $e->id_departement : '';
        $this->type_employe = $e->type_employe === 'personnel' ? 'personnel' : 'serveur';
        $this->type_acces = $e->type_acces === 'permanent' ? 'permanent' : 'affecte';
        $this->salaire = $e->type_employe === 'personnel' ? (string) (float) $e->salaire : '';
        $this->avec_compte = false;
        foreach (Serveur::CHAMPS_RH as $champ) {
            $v = $e->{$champ};
            $this->rh[$champ] = $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (string) $v;
        }
        // Super admin : il peut changer l'e-mail de connexion du compte relié.
        $this->email = $this->moi()->estSuperAdmin() && $e->id_utilisateur ? (string) Utilisateur::whereKey($e->id_utilisateur)->value('email') : '';
    }

    public function enregistrerEmploye(PersonnelService $personnel): void
    {
        abort_unless($this->peutPersonnel() && $this->formulaire === 'employe', 403);
        $ajout = $this->editionId === null;
        $fiche = $ajout ? null : Serveur::findOrFail($this->editionId);
        // Mot de passe obligatoire quand on crée le compte : nouvel employé, ou fiche sans compte.
        $relier = $this->compte_existant !== '' && $this->peutComptes() && ($ajout || $fiche->id_utilisateur === null);
        $nouveauCompte = ! $relier && $this->avec_compte && ($ajout || $fiche->id_utilisateur === null)
            && PersonnelService::compteIci($this->poste !== '' ? $this->poste : $fiche?->poste);
        $d = $this->validate([
            'nom' => ['required', 'string', 'max:255'],
            'avec_compte' => ['boolean'],
            'compte_existant' => ['nullable', 'regex:/^\d+$/'],
            'poste' => [$ajout ? 'required' : 'nullable', Rule::in(array_keys(ComptesService::types()))],
            'type_employe' => ['required', Rule::in(['serveur', 'personnel'])],
            'type_acces' => ['required', Rule::in(['affecte', 'permanent'])],
            'id_manager' => ['nullable', 'integer', Rule::exists('serveurs', 'id'), Rule::notIn([$this->editionId ?? 0]),
                function ($attribut, $valeur, $echec) {
                    // pas de boucle : la personne choisie ne doit pas être, plus haut, sous les ordres de celle-ci
                    $vus = [];
                    for ($id = (int) $valeur; $id && ! isset($vus[$id]); $id = (int) Serveur::whereKey($id)->value('id_manager')) {
                        if ($this->editionId && $id === $this->editionId) {
                            $echec('Cette personne fait déjà partie de son équipe (directement ou plus bas).');

                            return;
                        }
                        $vus[$id] = true;
                    }
                }],
            'id_departement' => ['nullable', 'integer', Rule::exists('departements', 'id')],
            'salaire' => [$this->type_employe === 'personnel' ? 'required' : 'nullable', 'numeric', 'min:0', 'max:999999'],
            'mot_de_passe' => [$nouveauCompte ? 'required' : 'nullable', 'string', 'min:'.ComptesService::MOT_DE_PASSE_MIN, 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'rh' => ['array'],
            'rh.telephone' => ['nullable', 'string', 'regex:/^[+0-9 .\-]{8,20}$/'],
            'rh.urgence_telephone' => ['nullable', 'string', 'regex:/^[+0-9 .\-]{8,20}$/'],
            'rh.cin' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9]+$/'],
            'rh.date_naissance' => ['nullable', 'date', 'before:-14 years', 'after:1900-01-01'],
            'rh.adresse' => ['nullable', 'string', 'max:255'],
            'rh.date_embauche' => ['nullable', 'date', 'after:1950-01-01'],
            'rh.date_fin_contrat' => ['nullable', 'date', 'after_or_equal:rh.date_embauche'],
            'rh.contrat' => ['nullable', Rule::in(array_keys(Serveur::CONTRATS))],
            'rh.cnss' => ['nullable', 'string', 'max:30'],
            'rh.rib' => ['nullable', 'string', 'regex:/^(\d\s*){20}$/'],
            'rh.urgence_nom' => ['nullable', 'string', 'max:255'],
            'rh.notes_rh' => ['nullable', 'string', 'max:2000'],
        ], ['poste.required' => "Choisissez ce que fait l'employé (« Il fait quoi ? »).", 'photo.max' => 'Image trop volumineuse (5 Mo maximum).'],
            ['poste' => 'il fait quoi', 'id_manager' => 'son manager', 'id_departement' => 'département', 'mot_de_passe' => 'mot de passe', 'type_acces' => 'accès',
                'rh.telephone' => 'téléphone', 'rh.urgence_telephone' => 'téléphone à prévenir', 'rh.cin' => 'CIN', 'rh.date_naissance' => 'date de naissance',
                'rh.date_embauche' => "date d'embauche", 'rh.date_fin_contrat' => 'fin de contrat', 'rh.rib' => 'RIB', 'rh.cnss' => 'n° CNSS']);
        $d['rh'] ??= [];
        $d['id_manager'] ??= null;
        $d['id_departement'] ??= null;

        $d['avec_compte'] = $nouveauCompte;
        try {
            if ($relier) {
                // Vérifié avant d'enregistrer la fiche : un compte refusé ne laisse pas un employé à moitié créé.
                $compte = Utilisateur::find((int) $this->compte_existant);
                if (! $compte || ! ComptesService::doitAvoirFiche($compte) || ! ComptesService::peutGerer($this->moi(), $compte)) {
                    throw new RegleMetier('Ce compte ne peut pas être relié.', 'compte_existant');
                }
            }
            if ($ajout) {
                [$e, $email] = $personnel->ajouter($d, $this->photo ?: null);
                $message = "« {$e->nom} » est ajouté.".($email ? " Son compte pour se connecter : $email (avec le mot de passe choisi)." : ' Il n\'a pas de compte pour se connecter.');
            } else {
                $avant = $fiche->id_utilisateur;
                $emailChange = $this->changerEmailCompte($fiche);
                $e = $personnel->modifier($fiche, $d, $this->photo ?: null);
                $email = ! $avant && $e->id_utilisateur ? Utilisateur::find($e->id_utilisateur)?->email : null;
                $message = "« {$e->nom} » est modifié.".($email ? " Son compte pour se connecter : $email (avec le mot de passe choisi)." : ($d['mot_de_passe'] ? ' Nouveau mot de passe enregistré.' : ''))
                    .($emailChange ? " Nouvel e-mail de connexion : $emailChange." : '');
            }
            if ($relier) {
                $ancienne = app(ComptesService::class)->relierCompte($e->fresh(), (int) $this->compte_existant, $this->moi());
                $message .= " Relié au compte {$compte->email}."
                    .($ancienne && $ancienne !== $e->nom ? " L'ancienne fiche « {$ancienne} » reste dans le personnel, sans compte (vous pouvez la supprimer si c'est un doublon)." : '');
            }
        } catch (RegleMetier $ex) {
            $this->addError($ex->champ === 'general' ? 'nom' : $ex->champ, $ex->getMessage());

            return;
        }
        if ($this->onglet !== 'tous') {
            $this->onglet = $e->type_employe === 'personnel' ? 'personnel' : 'serveurs';
        }
        $this->apres($message);
    }

    /**
     * Super admin seulement : nouvel e-mail de connexion pour le compte relié à la fiche. Renvoie le nouvel e-mail, ou null s'il n'a pas changé.
     *
     * @throws RegleMetier
     */
    private function changerEmailCompte(Serveur $fiche): ?string
    {
        if (! $this->moi()->estSuperAdmin() || ! $fiche->id_utilisateur) {
            return null;
        }
        $compte = Utilisateur::findOrFail($fiche->id_utilisateur);
        $this->validate(['email' => ['required', 'email', 'max:255']], [], ['email' => 'e-mail']);
        $email = trim($this->email);
        if (mb_strtolower($email) === mb_strtolower((string) $compte->email)) {
            return null;
        }
        if (app(ComptesService::class)->emailPris($email, $compte->id)) {
            throw new RegleMetier("L'e-mail « {$email} » est déjà utilisé par un autre compte.", 'email');
        }
        $compte->forceFill(['email' => $email])->save();

        return $email;
    }

    public function supprimerEmploye(int $id, PersonnelService $personnel): void
    {
        abort_unless($this->peutPersonnel(), 403);
        $e = Serveur::findOrFail($id);
        $personnel->supprimer($e, $this->moi());
        $this->apres("« {$e->nom} » est supprimé, avec son compte.");
    }

    // ───────────── Comptes ─────────────

    public function nouveauCompte(): void
    {
        abort_unless($this->peutComptes(), 403);
        $this->fermer();
        $this->formulaire = 'compte';
        $this->role = array_key_exists($this->onglet, ComptesService::typesPour($this->moi())) ? $this->onglet : 'admin';
        $this->pages = ComptesService::pagesParDefaut($this->role);
        $this->personne = 'nouvelle';
    }

    public function modifierCompte(int $id): void
    {
        abort_unless($this->peutComptes(), 403);
        $u = Utilisateur::findOrFail($id);
        abort_unless(ComptesService::peutGerer($this->moi(), $u), 403);
        $this->fermer();
        $this->formulaire = 'compte';
        $this->editionId = $u->id;
        $this->nom = (string) $u->nom;
        $this->email = (string) $u->email;
        $this->role = ComptesService::roleValide($u->role);
        $this->pages = array_values(array_intersect(Permissions::cles(), Permissions::analyser($u->autorisations)));
        $this->personne = '';
    }

    /** Personne choisie pour un nouveau compte : son nom remplit le compte s'il est vide. */
    public function updatedPersonne(): void
    {
        if ($this->formulaire === 'compte' && $this->editionId === null && ctype_digit($this->personne) && trim($this->nom) === '') {
            $this->nom = (string) Serveur::whereKey((int) $this->personne)->value('nom');
        }
    }

    /** Nouveau nom : on propose la fiche sans compte du même nom, s'il y en a une. */
    public function updatedNom(): void
    {
        if ($this->formulaire !== 'compte' || $this->editionId !== null || $this->personne !== 'nouvelle') {
            return;
        }
        if ($meme = Serveur::whereNull('id_utilisateur')->where('nom', trim($this->nom))->value('id')) {
            $this->personne = (string) $meme;
        }
    }

    /** Nouveau type de compte : on coche les pages proposées pour ce type. */
    public function updatedRole(): void
    {
        $this->role = ComptesService::roleValide($this->role);
        if (! array_key_exists($this->role, ComptesService::typesPour($this->moi()))) {
            $this->role = 'admin';
        }
        $this->pages = ComptesService::pagesParDefaut($this->role);
    }

    public function enregistrerCompte(ComptesService $comptes): void
    {
        abort_unless($this->peutComptes() && $this->formulaire === 'compte', 403);
        $ajout = $this->editionId === null;
        $d = $this->validate([
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'mot_de_passe' => [$ajout ? 'required' : 'nullable', 'string', 'min:'.ComptesService::MOT_DE_PASSE_MIN, 'max:255'],
            'role' => ['required', Rule::in(array_keys($ajout || ! Utilisateur::find($this->editionId)?->is($this->moi()) ? ComptesService::typesPour($this->moi()) : ComptesService::types()))],
            'pages' => ['array'],
            'pages.*' => [Rule::in(Permissions::cles())],
            'personne' => ['nullable', 'regex:/^(nouvelle|\d+)$/'],
        ], [], ['mot_de_passe' => 'mot de passe', 'role' => 'type de compte', 'email' => 'e-mail', 'personne' => 'personne']);
        if ($ajout && ComptesService::estPersonnel($d['role']) && ($d['personne'] ?? '') === '') {
            $d['personne'] = 'nouvelle'; // un nouveau compte du personnel appartient toujours à une personne
        }

        try {
            if ($ajout) {
                $u = $comptes->creer($d, $this->moi());
                $message = "Le compte « {$u->nom} » est créé.".(ComptesService::estPersonnel($u->role) ? ' Il est relié à sa fiche dans « Personnel & serveurs ».' : '');
            } else {
                $u = $comptes->modifier(Utilisateur::findOrFail($this->editionId), $d, $this->moi());
                $message = "Le compte « {$u->nom} » est modifié.".($d['mot_de_passe'] ? ' Nouveau mot de passe enregistré.' : '');
            }
        } catch (RegleMetier $ex) {
            $this->addError($ex->champ === 'general' ? 'nom' : $ex->champ, $ex->getMessage());

            return;
        }
        if ($this->onglet !== 'tous') {
            $this->onglet = ComptesService::roleValide($u->role);
        }
        $this->apres($message);
    }

    /**
     * Super admin : enlève tous les liens personne ↔ compte (fiches et comptes restent), pour les refaire un par un.
     * Un serveur garde l'accès à son écran : sa fiche est retrouvée par le nom en attendant.
     */
    public function delierTout(): void
    {
        abort_unless($this->peutComptes() && $this->moi()->estSuperAdmin(), 403);
        $n = Serveur::whereNotNull('id_utilisateur')->update(['id_utilisateur' => null]);
        $this->apres($n > 0
            ? "{$n} ".($n > 1 ? 'liens enlevés' : 'lien enlevé').' : les personnes et les comptes sont gardés. Reliez-les maintenant (« Modifier » sur la fiche ou sur le compte).'
            : 'Aucun lien à enlever.');
    }

    public function supprimerCompte(int $id, ComptesService $comptes): void
    {
        abort_unless($this->peutComptes(), 403);
        $u = Utilisateur::findOrFail($id);
        $personne = Serveur::where('id_utilisateur', $u->id)->value('nom');
        try {
            $comptes->supprimer($u, $this->moi());
        } catch (RegleMetier $ex) {
            session()->flash('erreur', $ex->getMessage());

            return;
        }
        $this->apres("Le compte « {$u->nom} » est supprimé.".($personne ? " « {$personne} » reste dans le personnel, sans compte." : ''));
    }

    // ─────────────

    #[Computed]
    public function departements()
    {
        return Departement::withCount('personnel')->orderBy('nom')->get();
    }

    public function gererDepartements(): void
    {
        abort_unless($this->peutPersonnel(), 403);
        $this->fermer();
        $this->formulaire = 'departements';
        $this->noms_departements = Departement::orderBy('nom')->pluck('nom', 'id')->map(fn ($n) => (string) $n)->all();
    }

    public function ajouterDepartement(): void
    {
        abort_unless($this->peutPersonnel() && $this->formulaire === 'departements', 403);
        $this->nouveau_departement = trim((string) preg_replace('/\s+/u', ' ', $this->nouveau_departement));
        $this->validate(['nouveau_departement' => ['required', 'string', 'max:100', Rule::unique('departements', 'nom')]],
            ['nouveau_departement.unique' => 'Ce département existe déjà.'], ['nouveau_departement' => 'nom du département']);
        $d = Departement::create(['nom' => $this->nouveau_departement]);
        $this->noms_departements[$d->id] = $d->nom;
        $this->nouveau_departement = '';
        unset($this->departements, $this->employes);
    }

    public function renommerDepartement(int $id): void
    {
        abort_unless($this->peutPersonnel() && $this->formulaire === 'departements', 403);
        $dep = Departement::findOrFail($id);
        $nom = trim((string) preg_replace('/\s+/u', ' ', (string) ($this->noms_departements[$id] ?? '')));
        $this->noms_departements[$id] = $nom;
        $this->validate(["noms_departements.$id" => ['required', 'string', 'max:100', Rule::unique('departements', 'nom')->ignore($id)]],
            ["noms_departements.$id.unique" => 'Ce département existe déjà.'], ["noms_departements.$id" => 'nom du département']);
        $dep->update(['nom' => $nom]);
        unset($this->departements, $this->employes);
    }

    /** Le département disparaît ; ses personnes restent, sans département. */
    public function supprimerDepartement(int $id): void
    {
        abort_unless($this->peutPersonnel() && $this->formulaire === 'departements', 403);
        Departement::findOrFail($id)->delete();
        unset($this->noms_departements[$id], $this->departements, $this->employes);
        if ($this->departement === (string) $id) {
            $this->departement = '';
        }
    }

    public function fermer(): void
    {
        $this->reset('formulaire', 'editionId', 'nom', 'poste', 'id_manager', 'id_departement', 'nouveau_departement', 'noms_departements', 'type_employe', 'type_acces', 'salaire', 'mot_de_passe', 'avec_compte', 'compte_existant', 'rh', 'photo', 'email', 'role', 'pages', 'personne');
        $this->resetValidation();
    }

    private function apres(string $message): void
    {
        $this->fermer();
        unset($this->employes, $this->comptes, $this->chiffres);
        session()->flash('succes', $message);
    }

    public function render()
    {
        return view('livewire.equipe.page');
    }
}
