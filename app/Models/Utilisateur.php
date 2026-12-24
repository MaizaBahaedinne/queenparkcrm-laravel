<?php

namespace App\Models;

use App\Services\Equipe\PersonnelService;
use App\Support\Permissions;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Support\Facades\Storage;

/**
 * Compte du personnel (table historique `utilisateurs`).
 *
 * Rôles : super_admin, admin, serveur, femme_menage, securite, maintenance, animation, et les comptes partenaires
 * (troupe, photographe, prestation, limousine). Les pages ouvertes dépendent de `autorisations`
 * (et de l'ancienne colonne `permissions`, toujours lue).
 */
class Utilisateur extends Model implements AuthenticatableContract, AuthorizableContract
{
    use Authenticatable, Authorizable;

    protected $table = 'utilisateurs';

    /** Noms de personnes : première lettre de chaque mot en majuscule (Model::boot). */
    protected array $nomsPropres = ['nom'];

    protected $hidden = ['mot_de_passe', 'webauthn_id'];

    protected function casts(): array
    {
        return ['date_creation' => 'datetime'];
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe';
    }

    public function serveur(): HasOne
    {
        return $this->hasOne(Serveur::class, 'id_utilisateur');
    }

    public function estSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function estServeur(): bool
    {
        return $this->role === 'serveur';
    }

    /** Type de compte marqué « lecture_seule » : voit ses pages, ne peut rien modifier (middleware LectureSeule). */
    public function estLectureSeule(): bool
    {
        return (bool) config("queenpark.types_comptes.{$this->role}.lecture_seule", false);
    }

    /**
     * Liste des permissions du compte, en minuscules.
     * super_admin → ['all'] (les cases sont ignorées) ; les autres → les pages cochées.
     * Compte avec son propre écran (serveur…) : seulement les pages cochées dans la nouvelle application
     * (colonne autorisations), en plus de son écran.
     *
     * @return list<string>
     */
    public function listePermissions(): array
    {
        if ($this->estSuperAdmin()) {
            return [Permissions::TOUT];
        }
        if (config("queenpark.types_comptes.{$this->role}.propre_espace")) {
            return array_values(array_diff(Permissions::analyser($this->autorisations), [Permissions::TOUT, 'tout']));
        }

        return Permissions::analyser($this->autorisations.','.$this->permissions);
    }

    public function peutVoir(string $permission): bool
    {
        $mes = $this->listePermissions();

        return in_array(Permissions::TOUT, $mes, true)
            || in_array('tout', $mes, true)
            || in_array(mb_strtolower($permission), $mes, true);
    }

    /** @param list<string> $permissions */
    public function peutVoirUne(array $permissions): bool
    {
        foreach ($permissions as $p) {
            if ($this->peutVoir($p)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compte partenaire (troupe, photographe, limousine, prestation) : il voit seulement son planning.
     * Règle de l'ancien `qp_est_partenaire()`, mais sur les permissions exactes (corrige QA R02 :
     * `caisse_limousine` seul n'est plus pris pour un partenaire limousine).
     */
    public function estPartenaire(): bool
    {
        $mes = $this->listePermissions();
        if ($mes === [] || in_array(Permissions::TOUT, $mes, true) || $this->estServeur()) {
            return false;
        }
        if (in_array('salle', $mes, true) || in_array('dashboard', $mes, true)) {
            return false;
        }

        return array_intersect(Permissions::SERVICES_PARTENAIRES, $mes) !== [];
    }

    /** Infos de l'employé lié : lien par id_utilisateur, puis par nom pour les anciens comptes. */
    public function fichePersonnel(): ?Serveur
    {
        return $this->serveur ?? Serveur::where('nom', $this->nom)->first();
    }

    /**
     * Nom court enregistré dans `reservations.ajoute_par` : la partie de l'e-mail avant @, avec une majuscule
     * (ex. haythem@… → « Haythem »), comme l'ancienne application.
     */
    public function signature(): string
    {
        return ucfirst(explode('@', (string) $this->email)[0]);
    }

    /** Photo de profil (dossier uploads/avatars), ou null : on montre alors les initiales. */
    public function urlAvatar(): ?string
    {
        $f = basename((string) $this->photo);

        return $f !== '' && Storage::disk('avatars')->exists($f) ? asset('uploads/avatars/'.$f).'?v='.Storage::disk('avatars')->lastModified($f) : null;
    }

    /** Photo à afficher (barre du haut…) : celle du compte, sinon celle de la fiche du personnel. */
    public function urlAvatarAffiche(): ?string
    {
        return $this->urlAvatar() ?? ($this->serveur ? PersonnelService::urlPhoto($this->serveur->photo) : null);
    }

    /** Type du compte en clair (Administration, Serveur…). */
    public function libelleRole(): string
    {
        return $this->estSuperAdmin() ? 'Super administrateur' : (config('queenpark.types_comptes.'.$this->role.'.label') ?? ucfirst((string) $this->role));
    }

    public function getInitialesAttribute(): string
    {
        $mots = preg_split('/\s+/', trim((string) $this->nom)) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($m) => mb_substr($m, 0, 1), array_slice($mots, 0, 2)))) ?: '?';
    }
}
