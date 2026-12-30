<?php

namespace App\Services\Salles;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pré-réservations de salle : expiration, date limite, annulation, chiffres de la liste.
 * Reprend pre_reservations.php, modifier_pre_contrat.php et la mise à jour faite par l'ancien index.php.
 */
class PreReservationService
{
    public const MOTIF_EXPIRATION = 'Date limite de paiement dépassée.';

    public function __construct(private readonly Historique $historique) {}

    /**
     * Passe en « annule » les pré-réservations dont la date limite est passée (comme l'ancien index.php).
     * L'auteur reste vide : c'est ce qui distingue l'expiration d'une annulation à la main.
     */
    public function expirer(): int
    {
        return Reservation::preContrats()->actives()
            ->whereNotNull('date_limite')
            ->whereDate('date_limite', '<', today())
            ->update(['statut' => 'annule', 'motif_annulation' => self::MOTIF_EXPIRATION]);
    }

    /**
     * Une pré-réservation de limousine, troupe, artiste ou photographe devient une réservation ferme
     * (la salle a sa propre page de validation : PreReservations\Valider).
     *
     * @throws RegleMetier
     */
    public function confirmerService(Reservation $pre, Utilisateur $par): void
    {
        if ($pre->type_service === 'salle') {
            throw new RegleMetier('Une pré-réservation de salle se valide sur sa page de validation.');
        }
        $this->verifierOuverte($pre);
        $pre->forceFill(['type_contrat' => 'contrat', 'date_limite' => null])->save();
        $this->historique->noter($pre, $par, 'Pré-réservation confirmée : réservation ferme.');
        app(Activite::class)->reservation('pre_confirmee', $pre, $par, 'Pré-réservation confirmée');
    }

    /** @throws RegleMetier */
    public function changerDateLimite(Reservation $pre, string $date, Utilisateur $par): void
    {
        $this->verifierOuverte($pre);
        $nouvelle = Carbon::createFromFormat('!Y-m-d', $date);
        if ($nouvelle->lt(today()) || $nouvelle->gt($pre->date_reservation)) {
            throw new RegleMetier("La date limite doit être entre aujourd'hui et le jour de la fête (".$pre->date_reservation->format('d/m/Y').').', 'date_limite');
        }

        $ancienne = $pre->date_limite;
        $pre->forceFill(['date_limite' => $nouvelle->toDateString()])->save();
        $this->historique->noter($pre, $par, 'Date limite de la pré-réservation modifiée.',
            ['Date limite : '.($ancienne?->format('d/m/Y') ?? '—')],
            ['Date limite : '.$nouvelle->format('d/m/Y')]);
    }

    /**
     * Change le jour et l'horaire d'une pré-réservation encore ouverte (même salle), sans la valider.
     * La salle doit être libre ; les services liés suivent la nouvelle date ; une date limite après la fête est ramenée au jour de la fête.
     *
     * @throws RegleMetier
     */
    public function changerDate(Reservation $pre, string $date, string $debut, string $fin, Utilisateur $par): void
    {
        $this->verifierOuverte($pre);
        $jour = Carbon::createFromFormat('!Y-m-d', $date);
        if ($jour->lt(today())) {
            throw new RegleMetier('La fête ne peut pas être dans le passé.', 'date_reservation');
        }
        if ($fin <= $debut) {
            throw new RegleMetier("L'heure de fin doit être après l'heure de début (un événement ne passe pas minuit).", 'heure_fin');
        }
        $disponibilite = app(Disponibilite::class);

        $disponibilite->sousVerrou((int) $pre->service_id, $date, fn () => DB::transaction(function () use ($pre, $jour, $date, $debut, $fin, $par, $disponibilite) {
            $ligne = Reservation::whereKey($pre->id)->lockForUpdate()->firstOrFail();
            $this->verifierOuverte($ligne);
            $occupant = $disponibilite->conflit((int) $ligne->service_id, $date, $debut, $fin, $ligne->id);
            if ($occupant) {
                throw new SalleOccupee($occupant);
            }

            $avant = ['Date : '.$ligne->date_reservation?->format('d/m/Y').' de '.Format::heure($ligne->heure_debut).' à '.Format::heure($ligne->heure_fin)];
            $limite = $ligne->date_limite && $ligne->date_limite->gt($jour) ? $jour->toDateString() : $ligne->date_limite?->toDateString();
            $ligne->forceFill(['date_reservation' => $date, 'heure_debut' => $debut, 'heure_fin' => $fin, 'date_limite' => $limite])->save();
            Reservation::where('id_contrat_salle', $ligne->id)->update(['date_reservation' => $date]);

            $apres = ['Date : '.$jour->format('d/m/Y').' de '.Format::heure($debut).' à '.Format::heure($fin)];
            if ($limite !== $pre->date_limite?->toDateString()) {
                $apres[] = 'Date limite : '.$jour->format('d/m/Y');
            }
            $this->historique->noter($ligne, $par, 'Date de la pré-réservation modifiée.', $avant, $apres);
        }));
    }

    /**
     * Annule la pré-réservation et ses services liés. La salle est libérée tout de suite.
     * (L'ancien bouton était un lien GET alors que la page attendait un POST : il ne faisait rien.)
     *
     * @throws RegleMetier
     */
    public function annuler(Reservation $pre, Utilisateur $par, ?string $motif = null): void
    {
        $this->verifierOuverte($pre);
        $motif = trim((string) $motif) ?: 'Pré-réservation annulée.';

        DB::transaction(function () use ($pre, $par, $motif) {
            Reservation::where('id', $pre->id)->orWhere('id_contrat_salle', $pre->id)
                ->update(['statut' => 'annule', 'annule_par' => $par->nom, 'motif_annulation' => $motif]);
            $this->historique->noter($pre, $par, 'Pré-réservation annulée.', [], ['Motif : '.$motif]);
            app(Activite::class)->reservation('annulation', $pre, $par, 'Pré-réservation annulée', 'Motif : '.$motif);
        });
    }

    /**
     * Pré-réservations d'un état donné (en_cours, depasse, annule_manuel ; autre valeur = toutes).
     * Mêmes règles que Reservation::etatPreReservation(), en SQL.
     */
    public function filtrer(Builder $q, string $etat): Builder
    {
        $aujourdhui = today()->toDateString();
        $limitePassee = fn (Builder $q) => $q->whereNotNull('date_limite')->whereDate('date_limite', '<', $aujourdhui);
        $limiteValable = fn (Builder $q) => $q->whereNull('date_limite')->orWhereDate('date_limite', '>=', $aujourdhui);
        $sansAuteur = fn (Builder $q) => $q->whereNull('annule_par')->orWhere('annule_par', '');
        $avecAuteur = fn (Builder $q) => $q->whereNotNull('annule_par')->where('annule_par', '!=', '');

        return match ($etat) {
            // pas annulée, date limite pas encore passée
            'en_cours' => $q->actives()->where($limiteValable),
            // date limite passée, et pas annulée à la main
            'depasse' => $q->where($limitePassee)->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->actives())
                ->orWhere($sansAuteur)),
            // annulée, par quelqu'un, ou avant la date limite
            'annule_manuel' => $q->where('statut', 'like', 'annul%')->where(fn (Builder $q) => $q
                ->where($avecAuteur)
                ->orWhere($limiteValable)),
            default => $q,
        };
    }

    /**
     * Nombre de pré-réservations par état, pour une année de fête (null = toutes).
     *
     * @return array{tout: int, en_cours: int, depasse: int, annule_manuel: int}
     */
    public function chiffres(?int $annee, ?int $depuis = null): array
    {
        $base = fn () => Reservation::preContrats()->when($annee, fn ($q) => $q->whereYear('date_reservation', $annee))
            ->when($depuis, fn ($q) => $q->whereYear('date_reservation', '>=', $depuis));

        return [
            'tout' => $base()->count(),
            'en_cours' => $this->filtrer($base(), 'en_cours')->count(),
            'depasse' => $this->filtrer($base(), 'depasse')->count(),
            'annule_manuel' => $this->filtrer($base(), 'annule_manuel')->count(),
        ];
    }

    /** @return list<int> */
    public function annees(): array
    {
        return Reservation::preContrats()->whereNotNull('date_reservation')
            ->selectRaw('DISTINCT YEAR(date_reservation) AS annee')->orderByDesc('annee')
            ->pluck('annee')->map(fn ($a) => (int) $a)->all();
    }

    /** Texte court pour l'état « en cours » : « Aujourd'hui », « Demain », « Encore 5 jours ». */
    public static function delaiRestant(Reservation $pre): ?string
    {
        if (! $pre->date_limite) {
            return null;
        }
        $jours = (int) today()->diffInDays($pre->date_limite, false);

        return match (true) {
            $jours < 0 => 'Dépassée',
            $jours === 0 => "Dernier jour aujourd'hui",
            $jours === 1 => 'Dernier jour demain',
            default => "Encore {$jours} jours",
        };
    }

    /** @throws RegleMetier */
    private function verifierOuverte(Reservation $pre): void
    {
        if (! $pre->estPreContrat()) {
            throw new RegleMetier("Ce n'est plus une pré-réservation : elle a déjà été validée en contrat.");
        }
        if ($pre->estAnnulee() || $pre->delaiDepasse()) {
            throw new RegleMetier('Cette pré-réservation est clôturée (annulée ou date limite passée).');
        }
    }
}
