<?php

namespace App\Services\Sav;

use App\Exceptions\RegleMetier;
use App\Models\Reservation;
use App\Models\SavDemande;
use Illuminate\Support\Facades\DB;

/** Service après-vente : demandes ouvertes par les clients, réponses de l'équipe, statuts. */
class SavService
{
    public const LONGUEUR = 2000;

    public function ouvrir(Reservation $contrat, string $telephone, string $categorie, string $sujet, string $texte): SavDemande
    {
        if (! array_key_exists($categorie, SavDemande::CATEGORIES)) {
            throw new RegleMetier('Choisissez le type de demande.', 'categorie');
        }
        $sujet = trim($sujet);
        $texte = $this->texte($texte, 'message');
        if ($sujet === '' || mb_strlen($sujet) > 150) {
            throw new RegleMetier('Indiquez un sujet (150 caractères au plus).', 'sujet');
        }
        if (SavDemande::where('telephone', $telephone)->where('created_at', '>=', now()->subDay())->count() >= 10) {
            throw new RegleMetier('Vous avez déjà ouvert beaucoup de demandes aujourd\'hui. Écrivez dans une demande existante.', 'sujet');
        }

        return DB::transaction(function () use ($contrat, $telephone, $categorie, $sujet, $texte) {
            $d = SavDemande::create(['id_reservation' => $contrat->id, 'telephone' => $telephone, 'categorie' => $categorie, 'sujet' => $sujet,
                'statut' => 'ouverte', 'lu_equipe' => false, 'lu_client' => true]);
            $d->messages()->create(['auteur' => 'client', 'texte' => $texte, 'created_at' => now()]);

            return $d;
        });
    }

    public function repondreClient(SavDemande $d, string $texte): void
    {
        if ($d->statut === 'fermee') {
            throw new RegleMetier('Cette demande est fermée. Ouvrez une nouvelle demande.', 'reponse');
        }
        $texte = $this->texte($texte, 'reponse');
        DB::transaction(function () use ($d, $texte) {
            $d->messages()->create(['auteur' => 'client', 'texte' => $texte, 'created_at' => now()]);
            // Le client relance une demande résolue : elle se rouvre
            $d->update(['lu_equipe' => false, 'lu_client' => true, 'statut' => $d->statut === 'resolue' ? 'ouverte' : $d->statut]);
        });
    }

    public function repondreEquipe(SavDemande $d, string $texte, string $auteur): void
    {
        $texte = $this->texte($texte, 'reponse');
        DB::transaction(function () use ($d, $texte, $auteur) {
            $d->messages()->create(['auteur' => 'equipe', 'auteur_nom' => mb_substr($auteur, 0, 100), 'texte' => $texte, 'created_at' => now()]);
            $d->update(['lu_equipe' => true, 'lu_client' => false, 'statut' => $d->statut === 'ouverte' ? 'en_cours' : $d->statut]);
        });
    }

    public function changerStatut(SavDemande $d, string $statut): void
    {
        if (! array_key_exists($statut, SavDemande::STATUTS)) {
            throw new RegleMetier('Statut inconnu.', 'statut');
        }
        $d->update(['statut' => $statut, 'ferme_a' => in_array($statut, ['resolue', 'fermee'], true) ? ($d->ferme_a ?? now()) : null, 'lu_client' => $d->statut === $statut ? $d->lu_client : false]);
    }

    public static function nombreNonLus(): int
    {
        return SavDemande::where('lu_equipe', false)->whereNotIn('statut', ['fermee'])->count();
    }

    private function texte(string $texte, string $champ): string
    {
        $texte = trim(str_replace("\r\n", "\n", $texte));
        if ($texte === '') {
            throw new RegleMetier('Écrivez votre message.', $champ);
        }
        if (mb_strlen($texte) > self::LONGUEUR) {
            throw new RegleMetier('Le message est trop long ('.self::LONGUEUR.' caractères au plus).', $champ);
        }

        return $texte;
    }
}
