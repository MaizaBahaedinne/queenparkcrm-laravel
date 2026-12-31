<?php

namespace App\Services\Salles;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Models\Client;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use App\Services\Activite\Activite;
use App\Services\Historique;
use App\Services\Paiements\PaiementService;
use App\Support\Format;
use App\Support\NomsMaries;
use Illuminate\Support\Facades\DB;

/**
 * Contrats de salle : création (contrat ou pré-contrat) et modifications.
 * Reprend traiter_salles.php et les formulaires « modifier » de voir_contrat.php.
 */
class ContratSalleService
{
    public function __construct(
        private readonly Disponibilite $disponibilite,
        private readonly PaiementService $paiements,
        private readonly Historique $historique,
    ) {}

    /**
     * Crée un contrat ou un pré-contrat. Les données sont déjà validées (FormulaireContratSalle).
     * Si le même contrat vient d'être envoyé par la même personne (double clic), renvoie celui qui existe.
     *
     * @param  array<string, mixed>  $d
     *
     * @throws SalleOccupee|RegleMetier
     */
    public function creer(array $d, Utilisateur $par): Reservation
    {
        $preContrat = $d['type_contrat'] === 'pre_contrat';
        $prix = round((float) $d['prix_total'], 3);
        $avance = $preContrat ? 0.0 : round((float) ($d['avance'] ?? 0), 3);

        if ($prix < 0 || $avance < 0 || round($avance - $prix, 3) > 0) {
            throw new RegleMetier("L'avance (".Format::montant($avance).') ne peut pas dépasser le prix total ('.Format::montant($prix).').', 'avance');
        }
        if (! Salle::whereKey($d['service_id'])->where('active', true)->exists()) {
            throw new RegleMetier("Cette salle n'est plus proposée.", 'service_id');
        }

        // 🔒 QA R03 : verrou « salle + date », puis la salle doit encore être libre au moment d'enregistrer.
        return $this->disponibilite->sousVerrou((int) $d['service_id'], $d['date_reservation'], function () use ($d, $par, $preContrat, $prix, $avance) {
            $occupant = $this->disponibilite->conflit((int) $d['service_id'], $d['date_reservation'], $d['heure_debut'], $d['heure_fin']);
            if ($occupant) {
                if ($this->estLeMemeEnvoi($occupant, $d, $par)) {
                    return $occupant;
                }
                throw new SalleOccupee($occupant);
            }

            return DB::transaction(function () use ($d, $par, $preContrat, $prix, $avance) {
                $reservation = Reservation::create($this->champs($d, $preContrat, $prix, $avance) + [
                    'type_service' => 'salle',
                    'type_contrat' => $preContrat ? 'pre_contrat' : 'contrat',
                    'date_limite' => $preContrat ? $d['date_limite'] : null,
                    'statut' => 'valide',
                    'ajoute_par' => $par->signature(),
                    'date_creation' => now(),
                ]);

                if (! $preContrat) {
                    $this->avanceEtCarnetClient($reservation, $d, $avance, $par);
                }
                $reservation->refresh();
                app(Activite::class)->reservation($preContrat ? 'pre_nouvelle' : 'contrat_nouveau', $reservation, $par,
                    $preContrat ? 'Nouvelle pré-réservation' : 'Nouveau contrat', 'Prix : '.Format::montant($reservation->prix_total));

                return $reservation;
            });
        });
    }

    /**
     * Transforme une pré-réservation en contrat officiel (ancien modifier_pre_contrat.php).
     * Salle, date et horaire peuvent changer : la salle doit alors être libre (QA R03, pas vérifié avant).
     * Envoyé deux fois (double clic), le second envoi ne fait rien et renvoie le contrat (QA R04).
     *
     * @param  array<string, mixed>  $d  données validées d'un contrat complet
     *
     * @throws SalleOccupee|RegleMetier
     */
    public function finaliserPreContrat(Reservation $pre, array $d, Utilisateur $par): Reservation
    {
        $prix = round((float) $d['prix_total'], 3);
        $avance = round((float) ($d['avance'] ?? 0), 3);
        if ($prix < 0 || $avance < 0 || round($avance - $prix, 3) > 0) {
            throw new RegleMetier("L'avance (".Format::montant($avance).') ne peut pas dépasser le prix total ('.Format::montant($prix).').', 'avance');
        }
        if ((int) $d['service_id'] !== (int) $pre->service_id && ! Salle::whereKey($d['service_id'])->where('active', true)->exists()) {
            throw new RegleMetier("Cette salle n'est plus proposée.", 'service_id');
        }

        return $this->disponibilite->sousVerrou((int) $d['service_id'], $d['date_reservation'], function () use ($pre, $d, $par, $prix, $avance) {
            return DB::transaction(function () use ($pre, $d, $par, $prix, $avance) {
                $ligne = Reservation::whereKey($pre->id)->lockForUpdate()->firstOrFail();
                if (! $ligne->estPreContrat()) {
                    return $ligne; // déjà validée (double envoi)
                }
                if ($ligne->estAnnulee() || $ligne->delaiDepasse()) {
                    throw new RegleMetier('Cette pré-réservation est clôturée (annulée ou date limite passée) : créez un nouveau contrat.');
                }

                $occupant = $this->disponibilite->conflit((int) $d['service_id'], $d['date_reservation'], $d['heure_debut'], $d['heure_fin'], $ligne->id);
                if ($occupant) {
                    throw new SalleOccupee($occupant);
                }

                $ligne->forceFill($this->champs($d, false, $prix, $avance) + [
                    'type_contrat' => 'contrat',
                    'date_limite' => null,
                    'statut' => 'valide',
                    // Date du contrat officiel = moment de la validation (l'ancienne application fait pareil :
                    // le message WhatsApp « nouveau contrat » part avec l'avance).
                    'date_creation' => now(),
                ])->save();

                Reservation::where('id_contrat_salle', $ligne->id)->update([
                    'date_reservation' => $d['date_reservation'],
                    'noms_maries' => NomsMaries::normaliser($d['noms_maries']),
                ]);

                $this->avanceEtCarnetClient($ligne, $d, $avance, $par);
                $this->historique->noter($ligne, $par, 'Pré-réservation validée en contrat officiel.', [], [
                    'Prix : '.Format::montant($prix),
                    'Avance : '.Format::montant($avance),
                ]);
                app(Activite::class)->reservation('pre_confirmee', $ligne, $par, 'Pré-réservation devenue contrat', 'Prix : '.Format::montant($prix));

                return $ligne->refresh();
            });
        });
    }

    /**
     * Colonnes communes d'un contrat de salle, tirées des données validées du formulaire.
     *
     * @param  array<string, mixed>  $d
     * @return array<string, mixed>
     */
    private function champs(array $d, bool $preContrat, float $prix, float $avance): array
    {
        return [
            'service_id' => (int) $d['service_id'],
            'date_reservation' => $d['date_reservation'],
            'heure_debut' => Disponibilite::heure($d['heure_debut']),
            'heure_fin' => Disponibilite::heure($d['heure_fin']),
            'type_evenement' => $d['type_evenement'],
            'nombre_invites' => (int) $d['nombre_invites'],
            'noms_maries' => NomsMaries::normaliser($d['noms_maries']),
            'options_choisies' => implode(',', $d['options'] ?? []),
            'source_client' => $preContrat ? null : (($d['source_client'] ?? null) ?: null),
            'cin' => $preContrat ? null : trim((string) $d['cin']),
            'date_delivrance' => $preContrat ? null : $d['date_delivrance'],
            'nom_client' => trim($d['nom_client']),
            'prenom_client' => $preContrat ? null : trim((string) $d['prenom_client']),
            'adresse' => $preContrat ? null : trim((string) $d['adresse']),
            'wilaya' => $preContrat ? null : $d['wilaya'], // 🔒 QA R07 : la région est enregistrée
            'telephone' => $d['telephone'],
            'telephone2' => $d['telephone2'] ?? null,
            'telephone3' => $preContrat ? null : ($d['telephone3'] ?? null),
            'whatsapp' => $d['whatsapp'] ?? null,
            'email' => filled($d['email'] ?? null) ? mb_strtolower(trim($d['email'])) : null,
            'prix_total' => $prix,
            'avance' => $avance,
            'reste' => max(0, round($prix - $avance, 3)),
        ];
    }

    /**
     * Avance versée à la signature (dans la caisse) et ajout du client au carnet, une seule fois par CIN.
     *
     * @param  array<string, mixed>  $d
     */
    private function avanceEtCarnetClient(Reservation $contrat, array $d, float $avance, Utilisateur $par): void
    {
        if ($avance > 0) {
            Paiement::create([
                'id_reservation' => $contrat->id, 'type_service' => 'Salle', 'montant' => $avance,
                'recu_par' => $par->nom, 'date_paiement' => now(),
            ]);
        }

        if (filled($d['cin'] ?? null) && ! Client::where('cin', trim($d['cin']))->exists()) {
            Client::create([
                'cin' => trim($d['cin']), 'date_delivrance' => $d['date_delivrance'],
                'nom' => trim($d['nom_client']), 'prenom' => trim((string) $d['prenom_client']),
                'telephone' => (string) $d['telephone'], 'telephone2' => $d['telephone2'] ?? null,
                'adresse' => $d['adresse'] ?? null, 'date_ajout' => now(),
            ]);
        }
    }

    /**
     * Modifie la salle, la date, les horaires, l'événement et le prix d'un contrat.
     * La nouvelle salle doit être libre sur le nouvel horaire (QA R03, pas vérifié avant).
     * La date et les noms des mariés sont recopiés sur les services liés (limousine, troupe…).
     *
     * @param  array<string, mixed>  $d
     *
     * @throws SalleOccupee|RegleMetier
     */
    public function modifierEvenement(Reservation $contrat, array $d, Utilisateur $par): void
    {
        $this->disponibilite->sousVerrou((int) $d['service_id'], $d['date_reservation'], function () use ($contrat, $d, $par) {
            $occupant = $this->disponibilite->conflit((int) $d['service_id'], $d['date_reservation'], $d['heure_debut'], $d['heure_fin'], $contrat->id);
            if ($occupant) {
                throw new SalleOccupee($occupant);
            }

            DB::transaction(function () use ($contrat, $d, $par) {
                $avant = $contrat->replicate()->setRelations([]);
                $avant->load('salle');
                $services = $contrat->services()->actives()->get();
                $fetesAvant = $services->mapWithKeys(fn (Reservation $s) => [$s->id => Activite::instantane($s)])->all();

                $contrat->forceFill([
                    'service_id' => (int) $d['service_id'],
                    'date_reservation' => $d['date_reservation'],
                    'heure_debut' => Disponibilite::heure($d['heure_debut']),
                    'heure_fin' => Disponibilite::heure($d['heure_fin']),
                    'type_evenement' => $d['type_evenement'],
                    'nombre_invites' => (int) $d['nombre_invites'],
                    'noms_maries' => NomsMaries::normaliser($d['noms_maries']),
                    'options_choisies' => implode(', ', $d['options'] ?? []),
                    'source_client' => ($d['source_client'] ?? null) ?: null,
                ])->save();

                if (round((float) $d['prix_total'] - (float) $avant->prix_total, 3) != 0) {
                    $this->paiements->changerPrix($contrat, (float) $d['prix_total']);
                }

                Reservation::where('id_contrat_salle', $contrat->id)->update([
                    'date_reservation' => $d['date_reservation'],
                    'noms_maries' => NomsMaries::normaliser($d['noms_maries']),
                ]);

                $contrat->refresh()->load('salle');
                [$ancien, $nouveau] = $this->differences($avant, $contrat);
                if ($ancien || $nouveau) {
                    $this->historique->noter($contrat, $par, "Modification de l'événement.", $ancien, $nouveau);
                    app(Activite::class)->reservation('reservation_modifiee', $contrat, $par, 'Événement modifié', mb_substr(implode(' · ', $nouveau), 0, 150));
                }
                // 🎵 la troupe (artiste, photographe) est prévenue si sa date ou son espace change
                foreach ($services as $s) {
                    app(Activite::class)->fetePartenaire('modif', $s->refresh(), $fetesAvant[$s->id], $par);
                }
            });
        });
    }

    /**
     * Modifie les coordonnées du client.
     *
     * @param  array<string, mixed>  $d
     */
    public function modifierClient(Reservation $contrat, array $d, Utilisateur $par): void
    {
        $champs = [
            'nom_client' => 'Nom', 'prenom_client' => 'Prénom', 'cin' => 'CIN', 'date_delivrance' => 'Délivrée le',
            'telephone' => 'Téléphone 1', 'telephone2' => 'Téléphone 2', 'telephone3' => 'Téléphone 3',
            'whatsapp' => 'WhatsApp', 'email' => 'E-mail', 'adresse' => 'Adresse', 'wilaya' => 'Wilaya',
        ];
        $ancien = $nouveau = [];
        foreach ($champs as $champ => $label) {
            $avant = $champ === 'date_delivrance' ? $contrat->date_delivrance?->toDateString() : $contrat->{$champ};
            $apres = ($d[$champ] ?? null) ?: null;
            if ((string) $avant !== (string) $apres) {
                $ancien[] = "{$label} : ".($avant ?? '—');
                $nouveau[] = "{$label} : ".($apres ?? '—');
            }
        }

        $contrat->forceFill(collect($champs)->keys()->mapWithKeys(fn ($c) => [$c => ($d[$c] ?? null) ?: null])->all())->save();
        $this->historique->noter($contrat, $par, 'Coordonnées du client modifiées.', $ancien, $nouveau);
        if ($nouveau) {
            app(Activite::class)->reservation('reservation_modifiee', $contrat, $par, 'Coordonnées du client modifiées', mb_substr(implode(' · ', $nouveau), 0, 150));
        }
    }

    /** Même compte, même client, il y a moins de 2 minutes : c'est le même formulaire envoyé deux fois. */
    private function estLeMemeEnvoi(Reservation $occupant, array $d, Utilisateur $par): bool
    {
        $client = fn ($nom, $prenom) => mb_strtolower(trim($nom.' '.$prenom));

        return $occupant->ajoute_par === $par->signature()
            && $occupant->date_creation?->diffInSeconds(now()) < (int) config('queenpark.salles.secondes_doublon_contrat')
            && $client($occupant->nom_client, $occupant->prenom_client) === $client($d['nom_client'], $d['type_contrat'] === 'pre_contrat' ? '' : ($d['prenom_client'] ?? ''));
    }

    /** @return array{0: list<string>, 1: list<string>} */
    private function differences(Reservation $avant, Reservation $apres): array
    {
        $ancien = $nouveau = [];
        $comparer = function (string $label, ?string $a, ?string $b) use (&$ancien, &$nouveau) {
            if ((string) $a !== (string) $b) {
                $ancien[] = "{$label} : ".($a ?? '—');
                $nouveau[] = "{$label} : ".($b ?? '—');
            }
        };

        $comparer('Salle', $avant->salle?->nom, $apres->salle?->nom);
        $comparer('Date', $avant->date_reservation?->format('d/m/Y'), $apres->date_reservation?->format('d/m/Y'));
        $comparer('Horaires', Format::heure($avant->heure_debut).' – '.Format::heure($avant->heure_fin), Format::heure($apres->heure_debut).' – '.Format::heure($apres->heure_fin));
        $comparer('Mariés', $avant->noms_maries, $apres->noms_maries);
        $comparer('Événement', $avant->typeEvenement(), $apres->typeEvenement());
        $comparer('Invités', (string) $avant->nombre_invites, (string) $apres->nombre_invites);
        $comparer('Options', implode(', ', $avant->optionsSalle()) ?: 'Aucune', implode(', ', $apres->optionsSalle()) ?: 'Aucune');
        $comparer('Prix', Format::montant($avant->prix_total), Format::montant($apres->prix_total));
        $comparer('Source', $avant->source_client, $apres->source_client);

        return [$ancien, $nouveau];
    }
}
