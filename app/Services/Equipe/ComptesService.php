<?php

namespace App\Services\Equipe;

use App\Exceptions\RegleMetier;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Support\Permissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Comptes de connexion du personnel (ancien utilisateurs.php) : créer, modifier, supprimer.
 * Règles reprises de l'ancienne application :
 *  - un compte super admin ne se crée, ne se modifie et ne se supprime que par un super admin
 *    (Administration le voit avec un cadenas) ;
 *  - Directeur : pages cochées, toutes sauf Comptes & accès par défaut ;
 *  - serveur, femme de ménage, sécurité : leur écran, plus les pages cochées ;
 *  - on ne change pas le type de son propre compte et on ne s'enlève pas « Comptes & accès » (sinon on se bloque) ;
 *  - on ne supprime ni son propre compte, ni le seul compte ;
 *  - un compte « serveur » est relié à sa fiche dans le personnel (créée si besoin) ;
 *  - un nouveau nom suit dans les réservations et paiements déjà faits (statistiques par compte).
 */
class ComptesService
{
    public const MOT_DE_PASSE_MIN = 6;

    /** @return array<string, array{label: string, icone: string, couleur: string, defaut: list<string>, propre_espace: bool}> */
    public static function types(): array
    {
        return config('queenpark.types_comptes');
    }

    /** Les types que ce compte peut donner : « Super admin » seulement par un super admin. */
    public static function typesPour(Utilisateur $moi): array
    {
        return array_filter(self::types(), fn (array $t) => empty($t['reserve_super_admin']) || $moi->estSuperAdmin());
    }

    public static function roleValide(?string $role): string
    {
        return array_key_exists((string) $role, self::types()) ? (string) $role : 'admin';
    }

    /** Ce compte peut-il être modifié ou supprimé par moi ? (un super admin : seulement par un super admin) */
    public static function peutGerer(Utilisateur $moi, Utilisateur $compte): bool
    {
        return ! $compte->estSuperAdmin() || $moi->estSuperAdmin();
    }

    private function verifierType(string $role, Utilisateur $moi): void
    {
        if (! array_key_exists($role, self::typesPour($moi))) {
            throw new RegleMetier('Seul un super admin peut donner ce type de compte.', 'role');
        }
    }

    /** Pages cochées par défaut pour un type de compte. */
    public static function pagesParDefaut(string $role): array
    {
        $defaut = self::types()[self::roleValide($role)]['defaut'];

        return $defaut === 'toutes_sauf_comptes' ? array_values(array_diff(Permissions::cles(), ['utilisateur'])) : $defaut;
    }

    /** Pages connues seulement ; rien pour un super admin (il voit tout, les cases sont ignorées). */
    public static function autorisations(string $role, array $pages): string
    {
        if (! empty(self::types()[$role]['toutes_pages'])) {
            return '';
        }

        return implode(',', array_values(array_intersect(Permissions::cles(), array_map('strval', $pages))));
    }

    public function emailPris(string $email, int $sauf = 0): bool
    {
        return Utilisateur::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->whereKeyNot($sauf)->exists();
    }

    /** @param array{nom: string, email: string, mot_de_passe: string, role: string, pages: list<string>} $d */
    public function creer(array $d, Utilisateur $moi): Utilisateur
    {
        $role = self::roleValide($d['role']);
        $this->verifierType($role, $moi);
        if ($this->emailPris($d['email'])) {
            throw new RegleMetier("L'e-mail « {$d['email']} » est déjà utilisé par un autre compte.", 'email');
        }

        return DB::transaction(function () use ($d, $role) {
            $u = new Utilisateur;
            $u->forceFill([
                'nom' => trim($d['nom']), 'email' => trim($d['email']), 'mot_de_passe' => Hash::make($d['mot_de_passe']),
                'role' => $role, 'autorisations' => self::autorisations($role, $d['pages']),
            ])->save();
            if ($role === 'serveur') {
                $this->lierServeur($u);
            }

            return $u;
        });
    }

    /** @param array{nom: string, email: string, mot_de_passe: ?string, role: string, pages: list<string>} $d */
    public function modifier(Utilisateur $u, array $d, Utilisateur $moi): Utilisateur
    {
        if (! self::peutGerer($moi, $u)) {
            throw new RegleMetier('Ce compte est protégé : seul un super admin peut le modifier.');
        }
        $role = self::roleValide($d['role']);
        $pages = $d['pages'];
        if ($u->is($moi)) {
            $role = $u->role; // pas de changement de type sur son propre compte
            $pages[] = 'utilisateur'; // « Comptes & accès » reste, pour ne pas se bloquer
        } else {
            $this->verifierType($role, $moi);
        }
        if ($this->emailPris($d['email'], $u->id)) {
            throw new RegleMetier("L'e-mail « {$d['email']} » est déjà utilisé par un autre compte.", 'email');
        }

        return DB::transaction(function () use ($u, $d, $role, $pages) {
            $ancienNom = (string) $u->nom;
            $ancienRole = $u->role;
            $nom = trim($d['nom']);
            $u->forceFill(['nom' => $nom, 'email' => trim($d['email']), 'role' => $role, 'autorisations' => self::autorisations($role, $pages)]);
            if (($d['mot_de_passe'] ?? '') !== '') {
                $u->forceFill(['mot_de_passe' => Hash::make($d['mot_de_passe'])]);
            }
            $u->save();

            if ($nom !== $ancienNom) {
                DB::table('reservations')->where('ajoute_par', $ancienNom)->update(['ajoute_par' => $nom]);
                DB::table('paiements')->where('recu_par', $ancienNom)->update(['recu_par' => $nom]);
                Serveur::where('id_utilisateur', $u->id)->update(['nom' => $nom]);
            }
            if ($role === 'serveur' && $ancienRole !== 'serveur') {
                $this->lierServeur($u);
            }

            return $u;
        });
    }

    public function supprimer(Utilisateur $u, Utilisateur $moi): void
    {
        if (! self::peutGerer($moi, $u) || $u->is($moi)) {
            throw new RegleMetier('Ce compte ne peut pas être supprimé.');
        }
        if (Utilisateur::count() <= 1) {
            throw new RegleMetier("Impossible de supprimer le seul compte de l'application.");
        }
        DB::transaction(function () use ($u) {
            if ($u->estServeur()) {
                // Par le numéro du compte, puis par le nom pour les anciens serveurs non reliés (affectations : suppression en cascade).
                Serveur::where('id_utilisateur', $u->id)->orWhere(fn ($q) => $q->whereNull('id_utilisateur')->where('nom', $u->nom))->delete();
            }
            $u->delete();
        });
    }

    /** Relie le compte à sa fiche du personnel : par numéro du compte, sinon par le nom, sinon une nouvelle fiche. */
    public function lierServeur(Utilisateur $u): void
    {
        if (Serveur::where('id_utilisateur', $u->id)->exists()) {
            return;
        }
        $fiche = Serveur::whereNull('id_utilisateur')->where('nom', $u->nom)->first();
        if ($fiche) {
            $fiche->update(['id_utilisateur' => $u->id]);
        } else {
            Serveur::create(['nom' => $u->nom, 'id_utilisateur' => $u->id]);
        }
    }
}
