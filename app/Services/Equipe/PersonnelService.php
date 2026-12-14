<?php

namespace App\Services\Equipe;

use App\Exceptions\RegleMetier;
use App\Models\Departement;
use App\Models\Serveur;
use App\Models\Utilisateur;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Personnel & serveurs (ancien service.php) : chaque employé a sa fiche (table serveurs), avec ou sans compte pour se connecter.
 * Le compte « serveur » de l'équipe de service peut se créer ici (e-mail fabriqué à partir du nom) ; les autres comptes
 * (administration, directeur…) se créent dans « Comptes & accès » et se relient à leur fiche.
 *  - payé par jour (type_employe = serveur) ou par mois (type_employe = personnel, avec un salaire fixe) ;
 *  - occasionnel (voit les fêtes où il est affecté) ou chef d'équipe (type_acces = permanent : voit tout, affecte l'équipe) ;
 *  - « il fait quoi ? » (poste) : un des types de compte.
 * Photos dans public/uploads/serveurs (même dossier que l'ancienne application).
 */
class PersonnelService
{
    /** Le compte se crée ici seulement pour l'équipe de service (poste vide = ancien serveur). */
    public static function compteIci(?string $poste): bool
    {
        return (string) $poste === '' || in_array($poste, config('queenpark.equipe_service'), true);
    }

    /**
     * @param  array{nom: string, poste: string, type_employe: string, type_acces: string, salaire: float|string|null, mot_de_passe: ?string, avec_compte?: bool}  $d
     * @return array{0: Serveur, 1: ?string} la fiche, et l'e-mail de connexion créé (null : sans compte)
     */
    public function ajouter(array $d, ?UploadedFile $photo = null): array
    {
        $nom = trim($d['nom']);
        $valeurs = $this->valeurs($d);
        $fichier = $photo ? $this->enregistrerPhoto($photo) : null;

        try {
            return DB::transaction(function () use ($nom, $valeurs, $fichier, $d) {
                $fiche = Serveur::create(['nom' => $nom, 'photo' => $fichier ?? 'default.png'] + $valeurs);
                $email = ($d['avec_compte'] ?? true) && self::compteIci($fiche->poste) ? $this->creerCompte($fiche, $d['mot_de_passe']) : null;

                return [$fiche, $email];
            });
        } catch (\Throwable $e) {
            $this->supprimerPhoto($fichier);
            throw $e;
        }
    }

    /** @param array{nom: string, poste: ?string, type_employe: string, type_acces: string, salaire: float|string|null, mot_de_passe: ?string, avec_compte?: bool} $d */
    public function modifier(Serveur $fiche, array $d, ?UploadedFile $photo = null): Serveur
    {
        $nom = trim($d['nom']);
        $valeurs = $this->valeurs($d);
        // « Il fait quoi ? » vide : on garde l'ancien.
        $valeurs['poste'] ??= array_key_exists((string) $fiche->poste, ComptesService::types()) ? $fiche->poste : null;
        $fichier = $photo ? $this->enregistrerPhoto($photo) : null;
        $anciennePhoto = $fiche->photo;

        DB::transaction(function () use ($fiche, $nom, $valeurs, $fichier, $d) {
            $fiche->update(['nom' => $nom] + $valeurs + ($fichier ? ['photo' => $fichier] : []));
            // jamais son propre manager
            (int) $fiche->id_manager === (int) $fiche->id && $fiche->update(['id_manager' => null]);
            // Le compte de connexion suit (nom, mot de passe), seulement un compte « serveur ».
            $compte = $fiche->id_utilisateur ? Utilisateur::find($fiche->id_utilisateur) : null;
            if (! $compte && ($d['avec_compte'] ?? false) && self::compteIci($fiche->poste)) {
                $this->creerCompte($fiche, (string) $d['mot_de_passe']);
            } elseif ($compte?->estServeur()) {
                $compte->forceFill(['nom' => $nom]);
                if (($d['mot_de_passe'] ?? '') !== '') {
                    $compte->forceFill(['mot_de_passe' => Hash::make($d['mot_de_passe'])]);
                }
                $compte->save();
            }
        });
        if ($fichier) {
            $this->supprimerPhoto($anciennePhoto);
        }

        return $fiche;
    }

    /** Compte « serveur » de la fiche (e-mail fabriqué à partir du nom) ; renvoie l'e-mail. */
    private function creerCompte(Serveur $fiche, string $motDePasse): string
    {
        $email = $this->emailLibre($fiche->nom);
        $compte = new Utilisateur;
        $compte->forceFill([
            'nom' => $fiche->nom, 'email' => $email, 'mot_de_passe' => Hash::make($motDePasse),
            'role' => 'serveur', 'permissions' => json_encode(['service']),
        ])->save();
        $fiche->update(['id_utilisateur' => $compte->id]);

        return $email;
    }

    /** Supprime la fiche, et son compte s'il s'agit d'un compte « serveur » (jamais un compte admin, ni le sien). */
    public function supprimer(Serveur $fiche, Utilisateur $moi): void
    {
        DB::transaction(function () use ($fiche, $moi) {
            $compte = $fiche->id_utilisateur ? Utilisateur::find($fiche->id_utilisateur) : null;
            $fiche->delete();
            if ($compte?->estServeur() && ! $compte->is($moi)) {
                $compte->delete();
            }
        });
        $this->supprimerPhoto($fiche->photo);
    }

    /** E-mail proposé à partir du nom : « Mohamed Ali » → mohamedali@queenpark.tn (sans doublon). */
    public function emailLibre(string $nom): string
    {
        $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', Str::ascii($nom))) ?: 'employe';
        for ($i = 1; $i <= 100; $i++) {
            $email = $base.($i === 1 ? '' : $i).'@queenpark.tn';
            if (! Utilisateur::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return $email;
            }
        }

        return $base.bin2hex(random_bytes(3)).'@queenpark.tn';
    }

    public static function urlPhoto(?string $fichier): ?string
    {
        $f = basename((string) $fichier);

        return $f !== '' && $f !== 'default.png' && Storage::disk('serveurs')->exists($f) ? asset('uploads/serveurs/'.$f) : null;
    }

    private function valeurs(array $d): array
    {
        $parMois = $d['type_employe'] === 'personnel';
        $poste = (string) ($d['poste'] ?? '');

        return [
            'poste' => array_key_exists($poste, ComptesService::types()) ? $poste : null,
            'type_employe' => $parMois ? 'personnel' : 'serveur',
            'type_acces' => $d['type_acces'] === 'permanent' ? 'permanent' : 'affecte',
            'salaire' => $parMois ? max(0, round((float) ($d['salaire'] ?? 0), 3)) : 0,
        ] + self::valeursRh($d['rh'] ?? null) + self::valeurManager($d);
    }

    /** « Son manager » (n'importe quelle autre fiche) et département. Absents de $d : on ne touche à rien. */
    private static function valeurManager(array $d): array
    {
        $v = [];
        if (array_key_exists('id_manager', $d)) {
            $id = (int) $d['id_manager'];
            $v['id_manager'] = $id > 0 && Serveur::whereKey($id)->exists() ? $id : null;
        }
        if (array_key_exists('id_departement', $d)) {
            $id = (int) $d['id_departement'];
            $v['id_departement'] = $id > 0 && Departement::whereKey($id)->exists() ? $id : null;
        }

        return $v;
    }

    /** Informations RH nettoyées (vide → null). Absentes ($rh null) : on ne touche à rien. */
    private static function valeursRh(?array $rh): array
    {
        if ($rh === null) {
            return [];
        }
        $v = [];
        foreach (Serveur::CHAMPS_RH as $champ) {
            $texte = trim((string) ($rh[$champ] ?? ''));
            $v[$champ] = $texte === '' ? null : match ($champ) {
                'telephone', 'urgence_telephone', 'rib' => preg_replace('/[^0-9+]/', '', $texte),
                'contrat' => array_key_exists($texte, Serveur::CONTRATS) ? $texte : null,
                default => $texte,
            };
        }

        return $v;
    }

    private function enregistrerPhoto(UploadedFile $photo): string
    {
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];
        $info = @getimagesize((string) $photo->getRealPath());
        if (! $info || ! isset($types[$info[2]])) {
            throw new RegleMetier('Format non autorisé (JPG, PNG, GIF, WEBP uniquement).', 'photo');
        }
        $nom = bin2hex(random_bytes(12)).'.'.$types[$info[2]];
        Storage::disk('serveurs')->putFileAs('', $photo, $nom);

        return $nom;
    }

    private function supprimerPhoto(?string $fichier): void
    {
        $f = basename((string) $fichier);
        if (preg_match('/^[a-f0-9]{24}\.(jpg|png|gif|webp)$/', $f)) {
            Storage::disk('serveurs')->delete($f);
        }
    }
}
