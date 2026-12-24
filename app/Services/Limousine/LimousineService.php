<?php

namespace App\Services\Limousine;

use App\Exceptions\RegleMetier;
use App\Models\DemandeLimousine;
use App\Models\Paiement;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Services\Paiements\PaiementService;
use App\Services\Salles\Disponibilite;
use App\Services\ServicesLies\ClientService;
use App\Support\Format;
use App\Support\TrajetLimousine;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Réservations de la limousine (ajouter_limousine.php, voir_limousine.php, ajout depuis voir_contrat.php).
 *
 * Il n'y a qu'une voiture : deux courses le même jour doivent être espacées d'au moins 2 heures.
 * La vérification se fait sous un verrou par date, à la création ET à la modification
 * (l'ancienne page de modification ne vérifiait rien).
 */
class LimousineService
{
    public function __construct(
        private readonly PaiementService $paiements,
        private readonly Historique $historique,
    ) {}

    /** Course déjà prévue à moins de 2 heures de cette heure de départ, le même jour. */
    public function conflit(string $date, string $heure, ?int $exclure = null): ?Reservation
    {
        $ecart = (int) config('queenpark.limousine.ecart_minutes') * 60;

        return Reservation::deType('limousine')->actives()
            ->whereDate('date_reservation', $date)
            ->whereRaw('ABS(TIME_TO_SEC(TIMEDIFF(heure_debut, ?))) < ?', [Disponibilite::heure($heure), $ecart])
            ->when($exclure, fn ($q) => $q->where('id', '!=', $exclure))
            ->orderBy('heure_debut')
            ->first();
    }

    /**
     * Nouvelle réservation. Liée à un contrat de salle : date, client et arrivée viennent du contrat.
     *
     * @param  array<string, mixed>  $d  heure_debut, trajet (TrajetLimousine), prix_total, avance, et pour un client externe :
     *                                   date_reservation, nom_client, prenom_client, cin, date_delivrance, adresse, noms_maries, telephone…, whatsapp,
     *                                   type_contrat « pre_contrat » + date_limite (pré-réservation : pas d'avance),
     *                                   express (dernière minute : passager seulement, à compléter, pas de contrat),
     *                                   id_apporteur + paye_par (passager | partenaire) : commandé par un partenaire
     *
     * @throws RegleMetier
     */
    public function creer(array $d, Utilisateur $par, ?Reservation $contrat = null): Reservation
    {
        $pre = ! $contrat && ($d['type_contrat'] ?? null) === 'pre_contrat';
        // express : seulement sans contrat de salle (avec un contrat, c'est une réservation normale)
        $express = ! $contrat && ! $pre && ! empty($d['express']);
        $apporteur = $contrat ? null : (isset($d['id_apporteur']) && $d['id_apporteur'] ? PartenaireApporteur::find($d['id_apporteur']) : null);
        if (! $contrat && ! empty($d['id_apporteur']) && ! $apporteur) {
            throw new RegleMetier("Ce partenaire n'existe pas.", 'id_apporteur');
        }
        $prix = round((float) $d['prix_total'], 3);
        $avance = $pre ? 0.0 : round((float) ($d['avance'] ?? 0), 3);
        if ($prix < 0 || $avance < 0 || round($avance - $prix, 3) > 0) {
            throw new RegleMetier("L'avance (".Format::montant($avance).') ne peut pas dépasser le prix total ('.Format::montant($prix).').', 'avance');
        }
        if ($contrat) {
            if ($contrat->type_service !== 'salle' || $contrat->estAnnulee()) {
                throw new RegleMetier("On ne peut pas ajouter de limousine à ce contrat (il n'est pas actif).");
            }
            if ($contrat->services()->deType('limousine')->actives()->exists()) {
                throw new RegleMetier('Ce contrat a déjà une limousine : modifiez-la plutôt.');
            }
        }

        $date = $contrat ? $contrat->date_reservation->toDateString() : $d['date_reservation'];

        return $this->sousVerrou($date, function () use ($d, $par, $contrat, $date, $prix, $avance, $pre, $express, $apporteur) {
            if ($occupee = $this->conflit($date, $d['heure_debut'])) {
                throw $this->erreurConflit($occupee);
            }

            return DB::transaction(function () use ($d, $par, $contrat, $date, $prix, $avance, $pre, $express, $apporteur) {
                /** @var TrajetLimousine $trajet */
                $trajet = $d['trajet'];
                if ($contrat) {
                    $trajet->arrivee = (string) $contrat->salle?->nom; // arrivée fixe : la salle
                }
                $client = $contrat
                    ? ['nom_client' => $contrat->nom_client, 'prenom_client' => $contrat->prenom_client, 'telephone' => $contrat->telephone, 'noms_maries' => $contrat->noms_maries]
                    : collect($d)->only(['cin', 'date_delivrance', 'nom_client', 'prenom_client', 'adresse', 'telephone', 'telephone2', 'telephone3', 'whatsapp', 'noms_maries'])
                        ->map(fn ($v) => is_string($v) ? (trim($v) ?: null) : $v)->all();

                $limo = Reservation::create($client + [
                    'type_service' => 'limousine',
                    'id_contrat_salle' => $contrat?->id,
                    'date_reservation' => $date,
                    'heure_debut' => Disponibilite::heure($d['heure_debut']),
                    'heure_fin' => Disponibilite::heure($d['heure_debut']), // comme avant : une heure de départ
                    'options_choisies' => $trajet->json(),
                    'prix_total' => $prix,
                    'avance' => $avance,
                    'reste' => max(0, round($prix - $avance, 3)),
                    'type_contrat' => $contrat ? null : ($pre ? 'pre_contrat' : 'contrat'),
                    'date_limite' => $pre ? $d['date_limite'] : null,
                    'express' => $express,
                    'id_apporteur' => $apporteur?->id,
                    'paye_par' => $apporteur ? (($d['paye_par'] ?? null) === 'partenaire' ? 'partenaire' : 'passager') : null,
                    'statut' => 'valide',
                    'ajoute_par' => $par->nom,
                    'date_creation' => now(),
                ]);

                if ($avance > 0) {
                    Paiement::create([
                        'id_reservation' => $limo->id, 'type_service' => 'Limousine', 'montant' => $avance,
                        'recu_par' => $par->nom, 'date_paiement' => now(),
                    ]);
                }
                if ($contrat) {
                    $this->historique->noter($contrat, $par, 'Limousine ajoutée : départ à '.Format::heure($limo->heure_debut).', '.Format::montant($prix).'.');
                }

                $limo->refresh();
                $quoi = $express ? 'Limousine express (dernière minute)' : 'Nouvelle limousine';
                $detail = 'Prise en charge à '.Format::heure($limo->heure_debut).' · Prix : '.Format::montant($prix).($apporteur ? ' · via '.$apporteur->nom : '');
                app(Activite::class)->reservation('service_nouveau', $limo, $par, $quoi, $detail);

                return $limo;
            });
        });
    }

    /**
     * Modifie l'heure, le trajet, le prix (et la date pour un client externe : sinon elle suit le contrat de salle).
     *
     * @param  array<string, mixed>  $d  heure_debut, trajet, prix_total, date_reservation (externe)
     *
     * @throws RegleMetier
     */
    public function modifier(Reservation $limo, array $d, Utilisateur $par): void
    {
        if ($limo->estAnnulee()) {
            throw new RegleMetier('Cette réservation est annulée.');
        }
        $date = $limo->id_contrat_salle ? $limo->date_reservation->toDateString() : $d['date_reservation'];

        $this->sousVerrou($date, function () use ($limo, $d, $par, $date) {
            if ($occupee = $this->conflit($date, $d['heure_debut'], $limo->id)) {
                throw $this->erreurConflit($occupee);
            }

            DB::transaction(function () use ($limo, $d, $par, $date) {
                $avant = TrajetLimousine::depuis($limo);
                $ancien = ['Date : '.$limo->date_reservation->format('d/m/Y'), 'Départ : '.Format::heure($limo->heure_debut), 'Trajet : '.$avant->resume(), 'Prix : '.Format::montant($limo->prix_total)];

                /** @var TrajetLimousine $trajet */
                $trajet = $d['trajet'];
                if ($limo->id_contrat_salle) {
                    $trajet->arrivee = (string) Reservation::find($limo->id_contrat_salle)?->salle?->nom;
                }

                $limo->forceFill([
                    'date_reservation' => $date,
                    'heure_debut' => Disponibilite::heure($d['heure_debut']),
                    'heure_fin' => Disponibilite::heure($d['heure_debut']),
                    'options_choisies' => $trajet->json(),
                ])->save();

                if (round((float) $d['prix_total'] - (float) $limo->prix_total, 3) != 0) {
                    $this->paiements->changerPrix($limo, (float) $d['prix_total']);
                }

                $limo->refresh();
                $nouveau = ['Date : '.$limo->date_reservation->format('d/m/Y'), 'Départ : '.Format::heure($limo->heure_debut), 'Trajet : '.$trajet->resume(), 'Prix : '.Format::montant($limo->prix_total)];
                $diff = array_keys(array_diff_assoc($ancien, $nouveau));
                if ($diff) {
                    $this->historique->noter($limo, $par, 'Limousine modifiée.', array_values(array_intersect_key($ancien, array_flip($diff))), array_values(array_intersect_key($nouveau, array_flip($diff))));
                    app(Activite::class)->reservation('reservation_modifiee', $limo, $par, 'Limousine modifiée', implode(' · ', array_intersect_key($nouveau, array_flip($diff))));
                }
            });
        });
    }

    /**
     * Réservation express complétée (CIN, nom…) : elle redevient une réservation normale et le contrat devient disponible.
     *
     * @param  array<string, mixed>  $client  champs du client (ClientService::CHAMPS)
     */
    public function completer(Reservation $limo, array $client, Utilisateur $par): void
    {
        if (! $limo->estExpress()) {
            throw new RegleMetier('Cette réservation est déjà complète.');
        }
        if (blank($client['cin'] ?? null) || blank($client['nom_client'] ?? null) || blank($client['prenom_client'] ?? null)) {
            throw new RegleMetier('Pour compléter la réservation : nom, prénom et CIN du client.', 'client.cin');
        }
        DB::transaction(function () use ($limo, $client, $par) {
            app(ClientService::class)->modifier($limo, $client, $par);
            $limo->forceFill(['express' => false])->save();
            $this->historique->noter($limo, $par, 'Réservation express complétée : le contrat est disponible.');
        });
    }

    /** Partenaire qui a commandé (ou aucun) et qui paie. */
    public function changerApporteur(Reservation $limo, ?int $idApporteur, string $payePar, Utilisateur $par): void
    {
        if ($limo->id_contrat_salle) {
            throw new RegleMetier('Une limousine liée à un contrat de salle ne passe pas par un partenaire.');
        }
        $apporteur = $idApporteur ? PartenaireApporteur::find($idApporteur) : null;
        if ($idApporteur && ! $apporteur) {
            throw new RegleMetier("Ce partenaire n'existe pas.", 'id_apporteur');
        }
        $payePar = $apporteur ? ($payePar === 'partenaire' ? 'partenaire' : 'passager') : null;
        $avant = $limo->id_apporteur ? PartenaireApporteur::find($limo->id_apporteur)?->nom : null;
        $avantPaye = $limo->paye_par;
        if ((int) $limo->id_apporteur === (int) $apporteur?->id && $limo->paye_par === $payePar) {
            return;
        }
        $limo->forceFill(['id_apporteur' => $apporteur?->id, 'paye_par' => $payePar])->save();
        $libelle = fn (?string $nom, ?string $p) => $nom ? $nom.' (payé par le '.($p === 'partenaire' ? 'partenaire' : 'passager').')' : 'aucun';
        $this->historique->noter($limo, $par, 'Partenaire modifié.', ['Commandé par : '.$libelle($avant, $avantPaye)], ['Commandé par : '.$libelle($apporteur?->nom, $payePar)]);
    }

    /**
     * Demande d'un partenaire acceptée : elle devient une réservation express (au prix normal choisi par l'équipe).
     *
     * @param  array{prix_total: mixed, avance?: mixed, paye_par: string}  $d
     *
     * @throws RegleMetier
     */
    public function accepterDemande(DemandeLimousine $demande, array $d, Utilisateur $par): Reservation
    {
        if (! $demande->estEnAttente()) {
            throw new RegleMetier('Cette demande a déjà été traitée.');
        }
        if ($demande->date_course->lt(today())) {
            throw new RegleMetier('La date de cette demande est passée.');
        }
        [$prenom, $nom] = self::couperNom($demande->passager_nom);
        $limo = $this->creer([
            'date_reservation' => $demande->date_course->toDateString(),
            'heure_debut' => substr((string) $demande->heure, 0, 5),
            'trajet' => $demande->trajetLimousine(),
            'prix_total' => $d['prix_total'],
            'avance' => $d['avance'] ?? 0,
            'express' => true,
            'id_apporteur' => $demande->id_apporteur,
            'paye_par' => $d['paye_par'],
            'prenom_client' => $prenom,
            'nom_client' => $nom,
            'telephone' => $demande->passager_telephone,
        ], $par);
        $demande->forceFill(['statut' => 'acceptee', 'id_reservation' => $limo->id, 'traite_par' => $par->nom, 'traite_le' => now()])->save();
        $this->historique->noter($limo, $par, 'Demande du partenaire '.PartenaireApporteur::find($demande->id_apporteur)?->nom.' acceptée.');

        return $limo;
    }

    public function refuserDemande(DemandeLimousine $demande, string $motif, Utilisateur $par): void
    {
        if (! $demande->estEnAttente()) {
            throw new RegleMetier('Cette demande a déjà été traitée.');
        }
        $demande->forceFill(['statut' => 'refusee', 'motif_refus' => trim($motif), 'traite_par' => $par->nom, 'traite_le' => now()])->save();
    }

    /** « Sami Ben Ali » → [« Sami », « Ben Ali »] (un seul mot : le nom). */
    public static function couperNom(string $complet): array
    {
        $mots = preg_split('/\s+/u', trim($complet)) ?: [];
        if (count($mots) < 2) {
            return [null, trim($complet) ?: null];
        }

        return [array_shift($mots), implode(' ', $mots)];
    }

    /** Coordonnées du client d'une limousine externe (liée à un contrat : sur le contrat). */
    public function modifierClient(Reservation $limo, array $d, Utilisateur $par): void
    {
        app(ClientService::class)->modifier($limo, $d, $par);
    }

    /**
     * Verrou par date (une seule voiture) : deux personnes ne peuvent pas réserver le même créneau en même temps.
     *
     * @template T
     *
     * @param  Closure(): T  $action
     * @return T
     */
    public function sousVerrou(string $date, Closure $action): mixed
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return $action();
        }
        $nom = 'qp_limousine_'.preg_replace('/[^0-9-]/', '', $date);
        $obtenu = DB::selectOne('SELECT GET_LOCK(?, ?) AS ok', [$nom, (int) config('queenpark.limousine.secondes_verrou')])->ok ?? 0;
        if ((int) $obtenu !== 1) {
            throw new RuntimeException("La limousine est en cours de réservation par quelqu'un d'autre. Réessayez dans un instant.");
        }

        try {
            return $action();
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$nom]);
        }
    }

    private function erreurConflit(Reservation $occupee): RegleMetier
    {
        return new RegleMetier(
            'La limousine est déjà réservée à '.Format::heure($occupee->heure_debut).' ce jour-là ('
            .($occupee->noms_maries ?: $occupee->contratSalle?->noms_maries ?: 'n° '.($occupee->numero ?? $occupee->id))
            .'). Il faut au moins '.((int) config('queenpark.limousine.ecart_minutes') / 60).' heures entre deux courses.',
            'heure_debut',
        );
    }

    /** Toutes les courses actives d'un jour (aide au choix de l'heure). */
    public function coursesDuJour(string $date, ?int $exclure = null)
    {
        return Reservation::deType('limousine')->actives()->with('contratSalle')
            ->whereDate('date_reservation', Carbon::parse($date)->toDateString())
            ->when($exclure, fn ($q) => $q->where('id', '!=', $exclure))
            ->orderBy('heure_debut')->get();
    }
}
