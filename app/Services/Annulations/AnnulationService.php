<?php

namespace App\Services\Annulations;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Models\HistoriqueModification;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Services\Salles\Disponibilite;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Annulations : contrat de salle (avec ou sans ses services), service seul, et reprogrammation d'un contrat annulé.
 * Reprend voir_contrat.php (annuler_contrat), config/annulation.php et reprogrammer.php.
 *
 * Les textes d'historique sont ceux de l'ancienne application : elle s'en sert pour retrouver
 * la date d'annulation (« Annulation du contrat… ») et les services gardés (« Service maintenu #ID »).
 */
class AnnulationService
{
    public const ACTION_ANNULATION = 'Annulation du contrat. Raison: ';

    public function __construct(
        private readonly Historique $historique,
        private readonly Disponibilite $disponibilite,
    ) {}

    /**
     * Motif enregistré : le motif choisi (+ « : détails »), ou le texte écrit si « Autre ». Vide si rien.
     */
    public static function motif(string $choix, string $details, string $type = 'salle'): string
    {
        $details = trim($details);
        $motif = in_array($choix, self::motifs($type), true) ? $choix.($details !== '' ? ' : '.$details : '') : $details;

        return mb_substr($motif, 0, 500);
    }

    /** @return list<string> */
    public static function motifs(string $type = 'salle'): array
    {
        return config('queenpark.motifs_annulation.'.($type === 'troupe' ? 'troupe' : 'salle'));
    }

    /**
     * Annule un contrat de salle. Les services cochés sont annulés avec lui ; les autres sont gardés :
     * détachés de la salle, ils reçoivent les coordonnées du client et deviennent des contrats séparés.
     * Envoyé deux fois, le second envoi ne fait rien.
     *
     * @param  list<int>  $servicesAAnnuler
     *
     * @throws RegleMetier
     */
    public function annulerContrat(Reservation $contrat, Utilisateur $par, string $motif, array $servicesAAnnuler): Reservation
    {
        if ($contrat->type_service !== 'salle') {
            throw new RegleMetier("Ce n'est pas un contrat de salle.");
        }
        if ($contrat->estPreContrat()) {
            throw new RegleMetier("Une pré-réservation s'annule depuis la page des pré-réservations.");
        }
        if (trim($motif) === '') {
            throw new RegleMetier("Le motif de l'annulation est obligatoire.", 'motif_choix');
        }

        return DB::transaction(function () use ($contrat, $par, $motif, $servicesAAnnuler) {
            $ligne = Reservation::whereKey($contrat->id)->lockForUpdate()->firstOrFail();
            if ($ligne->estAnnulee()) {
                return $ligne; // déjà annulé (double envoi)
            }

            $annulation = ['statut' => 'annule', 'motif_annulation' => $motif, 'annule_par' => $par->nom];
            $ligne->forceFill($annulation)->save();

            $aAnnuler = array_map('intval', $servicesAAnnuler);
            foreach ($ligne->services()->actives()->get() as $service) {
                if (in_array($service->id, $aAnnuler, true)) {
                    $service->forceFill($annulation)->save();
                    app(Activite::class)->fetePartenaire('annulation', $service, null, $par);

                    continue;
                }
                // Gardé : il ne lira plus les infos du client sur la salle.
                $service->forceFill([
                    'cin' => $ligne->cin, 'date_delivrance' => $ligne->date_delivrance, 'nom_client' => $ligne->nom_client,
                    'prenom_client' => $ligne->prenom_client, 'adresse' => $ligne->adresse, 'telephone' => $ligne->telephone,
                    'telephone2' => $ligne->telephone2, 'telephone3' => $ligne->telephone3, 'whatsapp' => $ligne->whatsapp,
                    'noms_maries' => $ligne->noms_maries, 'id_contrat_salle' => null,
                ])->save();
                $this->historique->noter($ligne, $par, "Service maintenu #{$service->id} ({$service->type_service}) : détaché de la salle annulée");
                $this->historique->noter($service, $par, "Détaché du contrat salle #{$ligne->id} (salle annulée) : devient un contrat séparé");
            }

            $this->historique->noter($ligne, $par, self::ACTION_ANNULATION.$motif);
            $ligne->refresh();
            app(Activite::class)->reservation('annulation', $ligne, $par, 'Contrat annulé', 'Motif : '.$motif);

            return $ligne;
        });
    }

    /**
     * Annule un service seul (limousine, troupe, artiste, photographe). Le contrat de salle reste valable.
     *
     * @throws RegleMetier
     */
    public function annulerService(Reservation $service, Utilisateur $par, string $motif): Reservation
    {
        if ($service->type_service === 'salle') {
            throw new RegleMetier("Un contrat de salle s'annule avec « Annuler le contrat ».");
        }
        if (trim($motif) === '') {
            throw new RegleMetier("Le motif de l'annulation est obligatoire.", 'motif_choix');
        }

        return DB::transaction(function () use ($service, $par, $motif) {
            $ligne = Reservation::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($ligne->estAnnulee()) {
                return $ligne;
            }
            $ligne->forceFill(['statut' => 'annule', 'motif_annulation' => $motif, 'annule_par' => $par->nom])->save();

            $this->historique->noter($ligne, $par, self::ACTION_ANNULATION.$motif);
            if ($ligne->id_contrat_salle) {
                $this->historique->noter($ligne->id_contrat_salle, $par, 'Annulation du service : '.$ligne->libelleService().'. Raison: '.$motif);
            }
            $ligne->refresh();
            app(Activite::class)->reservation('annulation', $ligne, $par, 'Service annulé', 'Motif : '.$motif);

            return $ligne;
        });
    }

    /**
     * Réactive un contrat annulé sur une nouvelle date (ancien reprogrammer.php).
     * La salle doit être libre (sous verrou, QA R03) ; le nouveau prix ne descend pas sous ce qui est déjà encaissé.
     * Seuls les services annulés en même temps que la salle sont réactivés (avant : tous, même ceux annulés à part).
     *
     * @param  array<string, mixed>  $d  service_id, date_reservation, heure_debut, heure_fin, prix_total, type_evenement, options
     *
     * @throws SalleOccupee|RegleMetier
     */
    public function reprogrammer(Reservation $contrat, array $d, Utilisateur $par): Reservation
    {
        if ($contrat->type_service !== 'salle' || ! $contrat->estAnnulee() || $contrat->estPreContrat()) {
            throw new RegleMetier('Seul un contrat de salle annulé peut être reprogrammé.');
        }
        $prix = round((float) $d['prix_total'], 3);
        $encaisse = round($contrat->totalEncaisse(), 3);
        if ($prix < $encaisse) {
            throw new RegleMetier('Le nouveau prix ('.Format::montant($prix).') ne peut pas être inférieur au montant déjà encaissé ('.Format::montant($encaisse).').', 'prix_total');
        }
        if ((int) $d['service_id'] !== (int) $contrat->service_id && ! Salle::whereKey($d['service_id'])->where('active', true)->exists()) {
            throw new RegleMetier("Cette salle n'est plus proposée.", 'service_id');
        }

        return $this->disponibilite->sousVerrou((int) $d['service_id'], $d['date_reservation'], function () use ($contrat, $d, $par, $prix, $encaisse) {
            return DB::transaction(function () use ($contrat, $d, $par, $prix, $encaisse) {
                $ligne = Reservation::whereKey($contrat->id)->lockForUpdate()->firstOrFail();
                if (! $ligne->estAnnulee()) {
                    return $ligne; // déjà reprogrammé (double envoi)
                }
                $occupant = $this->disponibilite->conflit((int) $d['service_id'], $d['date_reservation'], $d['heure_debut'], $d['heure_fin'], $ligne->id);
                if ($occupant) {
                    throw new SalleOccupee($occupant);
                }

                $servicesAvec = $this->servicesAnnulesAvec($ligne);
                $reprogrammes = [];
                $ancienneDate = $ligne->date_reservation;

                $ligne->forceFill([
                    'service_id' => (int) $d['service_id'],
                    'date_reservation' => $d['date_reservation'],
                    'heure_debut' => Disponibilite::heure($d['heure_debut']),
                    'heure_fin' => Disponibilite::heure($d['heure_fin']),
                    'type_evenement' => $d['type_evenement'],
                    'options_choisies' => implode(',', $d['options'] ?? []),
                    'prix_total' => $prix,
                    'avance' => $encaisse,
                    'reste' => max(0, round($prix - $encaisse, 3)),
                    'statut' => 'valide',
                    'motif_annulation' => null,
                    'annule_par' => null,
                ])->save();

                foreach ($servicesAvec as $service) {
                    $feteAvant = Activite::instantane($service);
                    $service->forceFill([
                        'date_reservation' => $d['date_reservation'], 'statut' => 'valide', 'motif_annulation' => null, 'annule_par' => null,
                    ])->save();
                    $this->historique->noter($service, $par, 'Réactivé avec le contrat salle #'.$ligne->id.' (reprogrammation).');
                    $reprogrammes[] = [$service, $feteAvant];
                }

                $date = Carbon::parse($d['date_reservation'])->format('d/m/Y');
                $this->historique->noter($ligne, $par, 'Contrat réactivé et reprogrammé au : '.$date,
                    ['Date : '.$ancienneDate?->format('d/m/Y')],
                    array_filter(['Date : '.$date, 'Prix : '.Format::montant($prix), $servicesAvec->isNotEmpty() ? 'Services réactivés : '.$servicesAvec->map->libelleService()->join(', ') : null]));
                $ligne->refresh();
                app(Activite::class)->reservation('reservation_reportee', $ligne, $par, 'Fête reprogrammée', 'Ancienne date : '.($ancienneDate?->format('d/m/Y') ?? '—'));
                foreach ($reprogrammes as [$service, $feteAvant]) {
                    app(Activite::class)->fetePartenaire('date', $service->refresh(), $feteAvant, $par, 'Fête reprogrammée');
                }

                return $ligne;
            });
        });
    }

    /**
     * Services annulés en même temps que le contrat (même motif, même auteur).
     *
     * @return Collection<int, Reservation>
     */
    public function servicesAnnulesAvec(Reservation $contrat): Collection
    {
        if (! $contrat->estAnnulee()) {
            return collect();
        }

        return $contrat->services()->where('statut', 'like', 'annul%')
            ->where('motif_annulation', $contrat->motif_annulation)
            ->where('annule_par', $contrat->annule_par)
            ->orderByRaw("FIELD(type_service, 'limousine', 'troupe', 'prestation', 'photographe')")->orderBy('id')
            ->get();
    }

    /**
     * Services gardés lors de l'annulation de la salle (retrouvés par l'historique, comme avant), encore actifs.
     *
     * @return Collection<int, Reservation>
     */
    public function servicesGardes(Reservation $contrat): Collection
    {
        $ids = HistoriqueModification::where('id_reservation', $contrat->id)->where('action', 'like', 'Service maintenu #%')
            ->pluck('action')
            ->map(fn ($a) => preg_match('/#(\d+)/', $a, $m) ? (int) $m[1] : null)
            ->filter()->unique()->values();

        return $ids->isEmpty() ? collect() : Reservation::whereIn('id', $ids)->actives()->get();
    }

    /** Moment de l'annulation : la dernière ligne « Annulation du contrat » de l'historique. */
    public function dateAnnulation(Reservation $r): ?Carbon
    {
        $date = HistoriqueModification::where('id_reservation', $r->id)->where('action', 'like', 'Annulation du contrat%')
            ->orderByDesc('date_modification')->orderByDesc('id')->value('date_modification');

        return $date ? Carbon::parse($date) : null;
    }
}
