<?php

namespace App\Services\ServicesLies;

use App\Exceptions\RegleMetier;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Services\Paiements\PaiementService;
use App\Services\Salles\Disponibilite;
use App\Support\DetailsService;
use App\Support\Format;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Réservation d'une troupe, d'un artiste (prestation) ou d'un photographe
 * (anciens ajouter_troupe/prestation/photographe.php, voir_*.php et ajouts depuis voir_contrat.php).
 *
 * Heures : troupe = début et fin (la fin peut passer minuit) ; artiste = heure d'entrée ; photographe = aucune (00:00).
 * Pas de blocage de créneau (comme avant) : les autres réservations du jour sont seulement montrées.
 */
class ServiceLieService
{
    public const TYPES = ['troupe', 'prestation', 'photographe'];

    public function __construct(
        private readonly PaiementService $paiements,
        private readonly Historique $historique,
    ) {}

    /**
     * @param  array<string, mixed>  $d  details (DetailsService), heure_debut, heure_fin, prix_total, avance,
     *                                   et pour un client externe : date_reservation, noms_maries, nom_client…,
     *                                   type_contrat « pre_contrat » + date_limite (pré-réservation : pas d'avance)
     *
     * @throws RegleMetier
     */
    public function creer(string $type, array $d, Utilisateur $par, ?Reservation $contrat = null): Reservation
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $pre = ! $contrat && ($d['type_contrat'] ?? null) === 'pre_contrat';
        $prix = round((float) $d['prix_total'], 3);
        $avance = $pre ? 0.0 : round((float) ($d['avance'] ?? 0), 3);
        if ($prix < 0 || $avance < 0 || round($avance - $prix, 3) > 0) {
            throw new RegleMetier("L'avance (".Format::montant($avance).') ne peut pas dépasser le prix total ('.Format::montant($prix).').', 'avance');
        }
        if ($contrat) {
            if ($contrat->type_service !== 'salle' || $contrat->estAnnulee()) {
                throw new RegleMetier("On ne peut pas ajouter ce service à ce contrat (il n'est pas actif).");
            }
            if (! config("queenpark.services_lies.$type.plusieurs_par_contrat")
                && $contrat->services()->deType($type)->actives()->exists()) {
                throw new RegleMetier(['troupe' => 'Ce contrat a déjà une troupe musicale : modifiez-la plutôt.', 'photographe' => 'Ce contrat a déjà un photographe : modifiez-le plutôt.'][$type]
                    ?? 'Ce contrat a déjà ce service : modifiez-le plutôt.');
            }
        }
        [$debut, $fin] = $this->heures($type, $d);

        return DB::transaction(function () use ($type, $d, $par, $contrat, $prix, $avance, $debut, $fin, $pre) {
            /** @var DetailsService $details */
            $details = $d['details'];
            $client = $contrat
                ? ['nom_client' => $contrat->nom_client, 'prenom_client' => $contrat->prenom_client, 'telephone' => $contrat->telephone, 'noms_maries' => $contrat->noms_maries]
                : collect($d)->only(ClientService::CHAMPS)->map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v)->all();

            $service = Reservation::create($client + [
                'type_service' => $type,
                'id_contrat_salle' => $contrat?->id,
                'date_reservation' => $contrat ? $contrat->date_reservation->toDateString() : $d['date_reservation'],
                'heure_debut' => $debut,
                'heure_fin' => $fin,
                'options_choisies' => $details->json(),
                'prix_total' => $prix,
                'avance' => $avance,
                'reste' => max(0, round($prix - $avance, 3)),
                'type_contrat' => $contrat ? null : ($pre ? 'pre_contrat' : 'contrat'),
                'date_limite' => $pre ? $d['date_limite'] : null,
                'statut' => 'valide',
                'ajoute_par' => $par->nom,
                'date_creation' => now(),
            ]);

            if ($avance > 0) {
                Paiement::create([
                    'id_reservation' => $service->id, 'type_service' => PaiementService::libelle($type), 'montant' => $avance,
                    'recu_par' => $par->nom, 'date_paiement' => now(),
                ]);
            }
            if ($contrat) {
                $this->historique->noter($contrat, $par, match ($type) {
                    'troupe' => "Ajout d'une réservation Troupe Musicale ({$details->resume()}), ".Format::montant($prix).'.',
                    'prestation' => "Ajout d'une Prestation (Artiste : {$details->artiste}), ".Format::montant($prix).'.',
                    default => "Ajout d'un Pack Photographe ({$details->pack}), ".Format::montant($prix).'.',
                });
            }

            $service->refresh();
            app(Activite::class)->reservation('service_nouveau', $service, $par, 'Nouveau service', 'Prix : '.Format::montant($prix));

            return $service;
        });
    }

    /**
     * Modifie date (client externe seulement), heures, détails et prix.
     *
     * @param  array<string, mixed>  $d
     *
     * @throws RegleMetier
     */
    public function modifier(Reservation $service, array $d, Utilisateur $par): void
    {
        if ($service->estAnnulee()) {
            throw new RegleMetier('Cette réservation est annulée.');
        }
        [$debut, $fin] = $this->heures($service->type_service, $d);

        DB::transaction(function () use ($service, $d, $par, $debut, $fin) {
            $ancien = $this->resumeHistorique($service);
            $avant = Activite::instantane($service);
            /** @var DetailsService $details */
            $details = $d['details'];

            $service->forceFill([
                'date_reservation' => $service->id_contrat_salle ? $service->date_reservation->toDateString() : $d['date_reservation'],
                'heure_debut' => $debut,
                'heure_fin' => $fin,
                'options_choisies' => $details->json(),
            ])->save();

            if (round((float) $d['prix_total'] - (float) $service->prix_total, 3) != 0) {
                $this->paiements->changerPrix($service, (float) $d['prix_total']);
            }

            $nouveau = $this->resumeHistorique($service->refresh());
            $diff = array_keys(array_diff_assoc($ancien, $nouveau));
            if ($diff) {
                $this->historique->noter($service, $par, Format::service($service->type_service).' modifié(e).',
                    array_values(array_intersect_key($ancien, array_flip($diff))), array_values(array_intersect_key($nouveau, array_flip($diff))));
                app(Activite::class)->reservation('reservation_modifiee', $service, $par, 'Service modifié', implode(' · ', array_intersect_key($nouveau, array_flip($diff))), $avant);
            }
        });
    }

    /** Autres réservations actives du même service ce jour-là (aide, pas de blocage). */
    public function autresDuJour(string $type, string $date, ?int $exclure = null): Collection
    {
        return Reservation::deType($type)->actives()->with('contratSalle.salle')
            ->whereDate('date_reservation', $date)
            ->when($exclure, fn ($q) => $q->where('id', '!=', $exclure))
            ->orderBy('heure_debut')->get();
    }

    /** @return array{0: string, 1: string} */
    private function heures(string $type, array $d): array
    {
        return match (config("queenpark.services_lies.$type.heures")) {
            'debut_fin' => $this->debutFin($d),
            'debut' => [Disponibilite::heure($d['heure_debut']), Disponibilite::heure($d['heure_debut'])],
            default => ['00:00:00', '00:00:00'],
        };
    }

    /** @return array{0: string, 1: string} fin avant le début = après minuit (permis, comme avant) */
    private function debutFin(array $d): array
    {
        $debut = Disponibilite::heure($d['heure_debut']);
        $fin = Disponibilite::heure($d['heure_fin']);
        if ($debut === $fin) {
            throw new RegleMetier("L'heure de fin ne peut pas être la même que l'heure de début.", 'heure_fin');
        }

        return [$debut, $fin];
    }

    /** @return list<string> */
    private function resumeHistorique(Reservation $s): array
    {
        $d = DetailsService::depuis($s);

        return [
            'Date : '.$s->date_reservation->format('d/m/Y'),
            'Heure : '.Format::heure($s->heure_debut).($s->heure_fin !== $s->heure_debut ? ' – '.Format::heure($s->heure_fin) : ''),
            'Détails : '.$d->resume(),
            'Lieu : '.($d->lieu ?: '—'),
            'Prix : '.Format::montant($s->prix_total),
        ];
    }
}
