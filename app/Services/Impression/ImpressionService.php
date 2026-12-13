<?php

namespace App\Services\Impression;

use App\Models\Impression;
use App\Models\ImpressionPoste;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * 🖨️ File d'impression automatique des fiches de pré-réservation.
 * Une nouvelle pré-réservation entre dans la file s'il existe au moins un PC d'impression actif
 * (sans PC, rien ne s'accumule : on n'imprimera pas tout l'historique le jour de l'installation).
 * Le PC prend les fiches (« en_cours »), les imprime, puis donne le résultat. Une fiche prise et restée
 * sans réponse (PC éteint en cours de route) revient dans la file après quelques minutes.
 */
class ImpressionService
{
    public const ESSAIS_MAX = 3;

    public const MINUTES_REPRISE = 10;

    /** Durée de validité du lien de la fiche donné au PC. */
    public const MINUTES_LIEN = 15;

    public static function actif(): bool
    {
        return ImpressionPoste::where('actif', true)->exists();
    }

    /** Un PC actif est en ligne avec son imprimante prête. */
    public static function pret(): bool
    {
        return ImpressionPoste::where('actif', true)->get()->contains->pret();
    }

    /** Nouvelle pré-réservation : dans la file, si l'impression automatique est en place. */
    public function nouvellePreReservation(Reservation $r): void
    {
        if ($r->estPreContrat() && self::actif()) {
            $this->ajouter($r, $r->ajoute_par);
        }
    }

    /** Demande une impression (ou une réimpression). Une demande déjà en attente n'est pas doublée. */
    public function ajouter(Reservation $r, ?string $par = null): Impression
    {
        $enFile = Impression::where('id_reservation', $r->id)->whereIn('etat', ['en_attente', 'en_cours'])->first();

        return $enFile ?? Impression::create(['id_reservation' => $r->id, 'etat' => 'en_attente', 'demandee_par' => $par]);
    }

    /** Fiche d'exemple pour vérifier un PC et son imprimante : seul ce PC la reçoit. */
    public function test(ImpressionPoste $poste, Utilisateur $par): Impression
    {
        return Impression::create(['id_reservation' => null, 'test' => true, 'etat' => 'en_attente', 'poste_id' => $poste->id, 'demandee_par' => $par->nom]);
    }

    public function reimprimer(Reservation $r, Utilisateur $par): Impression
    {
        return $this->ajouter($r, $par->nom);
    }

    /** Dernière impression d'une réservation (pour le badge « Imprimée le … »). */
    public static function derniere(Reservation $r): ?Impression
    {
        return Impression::where('id_reservation', $r->id)->latest('id')->first();
    }

    /**
     * Le PC prend les fiches à imprimer : en attente, ou prises depuis trop longtemps sans réponse.
     * Une pré-réservation annulée ou confirmée entre-temps est ignorée.
     *
     * @return Collection<int, Impression>
     */
    public function prendre(ImpressionPoste $poste, int $max = 10): Collection
    {
        return DB::transaction(function () use ($poste, $max) {
            $lot = Impression::with('reservation.salle')
                ->where(fn ($q) => $q->where('etat', 'en_attente')
                    ->orWhere(fn ($q) => $q->where('etat', 'en_cours')->where('prise_le', '<', now()->subMinutes(self::MINUTES_REPRISE))))
                ->where(fn ($q) => $q->where('test', false)->orWhere('poste_id', $poste->id)) // un test va à son PC seulement
                ->orderBy('id')->limit($max)->lockForUpdate()->get();

            return $lot->filter(function (Impression $i) use ($poste) {
                if ($i->test) {
                    $i->update(['etat' => 'en_cours', 'prise_le' => now()]);

                    return true;
                }
                $r = $i->reservation;
                if (! $r || $r->estAnnulee() || ! $r->estPreContrat()) {
                    $i->update(['etat' => 'ignoree', 'erreur' => ! $r ? 'Réservation supprimée.' : ($r->estAnnulee() ? 'Pré-réservation annulée.' : 'Déjà confirmée.')]);

                    return false;
                }
                $i->update(['etat' => 'en_cours', 'prise_le' => now(), 'poste_id' => $poste->id]);

                return true;
            })->values();
        });
    }

    /** Ce que le PC reçoit pour une fiche : de quoi l'imprimer et la nommer (la page est déjà au format de son papier). */
    public function pourPoste(Impression $i, ImpressionPoste $poste): array
    {
        $r = $i->test ? null : $i->reservation;

        return [
            'id' => $i->id,
            'reservation' => $r?->id,
            'numero' => $r ? ($r->numero ?? $r->id) : 'TEST',
            'service' => $r?->type_service ?? 'test',
            'fichier' => ($r ? 'pre-'.$r->type_service.'-'.($r->numero ?? $r->id) : 'test').'-'.$i->id.'.pdf',
            'papier' => $poste->papier,
            'url' => URL::temporarySignedRoute('impression.fiche', now()->addMinutes(self::MINUTES_LIEN), ['impression' => $i->id, 'papier' => $poste->papier]),
        ];
    }

    /** Résultat donné par le PC. Une erreur remet la fiche en file, jusqu'à ESSAIS_MAX essais. */
    public function resultat(Impression $i, ImpressionPoste $poste, bool $ok, ?string $erreur = null): Impression
    {
        if ($ok) {
            $i->update(['etat' => 'imprimee', 'imprimee_le' => now(), 'poste_id' => $poste->id, 'erreur' => null]);

            return $i;
        }
        $essais = $i->essais + 1;
        $i->update([
            'essais' => $essais,
            'etat' => $essais >= self::ESSAIS_MAX ? 'erreur' : 'en_attente',
            'erreur' => Str::limit(trim((string) $erreur) ?: 'Erreur inconnue.', 490),
            'poste_id' => $poste->id,
            'prise_le' => null,
        ]);

        return $i;
    }

    /** Nouveau PC : renvoie la clé en clair, montrée une seule fois. */
    public function creerPoste(string $nom, Utilisateur $par): array
    {
        $jeton = 'qp_'.Str::random(48);
        $poste = ImpressionPoste::create(['nom' => $nom, 'jeton_hash' => ImpressionPoste::hacher($jeton), 'cree_par' => $par->nom]);

        return [$poste, $jeton];
    }

    public function nouvelleCle(ImpressionPoste $poste): string
    {
        $jeton = 'qp_'.Str::random(48);
        $poste->update(['jeton_hash' => ImpressionPoste::hacher($jeton)]);

        return $jeton;
    }

    public static function posteDuJeton(?string $jeton): ?ImpressionPoste
    {
        if (! is_string($jeton) || strlen($jeton) < 20) {
            return null;
        }

        return ImpressionPoste::where('jeton_hash', ImpressionPoste::hacher($jeton))->where('actif', true)->first();
    }

    /** Ménage : les impressions terminées depuis plus de 90 jours. */
    public function nettoyer(): int
    {
        return Impression::whereIn('etat', ['imprimee', 'ignoree'])->where('updated_at', '<', now()->subDays(90))->delete();
    }
}
