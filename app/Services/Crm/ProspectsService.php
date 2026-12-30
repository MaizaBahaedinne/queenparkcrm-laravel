<?php

namespace App\Services\Crm;

use App\Exceptions\RegleMetier;
use App\Models\Prospect;
use App\Models\ProspectEchange;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 🎯 Suivi des prospects : fiche, échanges (appel, WhatsApp, visite, note), statut, relances,
 * passage en pré-réservation (devis) puis « gagné » dès que la pré-réservation devient un contrat.
 * Chaque étape garde son détail : contacté (répondu / non joignable), visite (date et heure du rendez-vous),
 * devis envoyé (canal + détail), gagné (réservation ou pré-réservation créée ou rattachée), perdu (raison).
 * L'agent en charge est désigné par la direction (config queenpark.crm.direction).
 */
class ProspectsService
{
    private function par(Utilisateur $u): string
    {
        return mb_substr($u->nom ?: $u->email, 0, 100);
    }

    /** @param array<string, mixed> $donnees */
    public function enregistrer(array $donnees, ?Prospect $prospect, Utilisateur $u): Prospect
    {
        return DB::transaction(function () use ($donnees, $prospect, $u) {
            if ($prospect) {
                $prospect->update($donnees);

                return $prospect;
            }
            $prospect = Prospect::create($donnees + ['statut' => 'nouveau', 'cree_par' => $this->par($u)]);
            $this->noter($prospect, 'note', 'Prospect ajouté'.($prospect->source ? " (source : {$prospect->source})" : '').'.', $u);

            return $prospect;
        });
    }

    /** Un échange : un prospect « nouveau » contacté passe à « contacté » ; la prochaine relance est notée. */
    public function ajouterEchange(Prospect $p, string $type, string $texte, ?string $dateRelance, Utilisateur $u): ProspectEchange
    {
        return DB::transaction(function () use ($p, $type, $texte, $dateRelance, $u) {
            $echange = $this->noter($p, $type, $texte, $u);
            $p->date_relance = $dateRelance ?: null;
            if ($p->statut === 'nouveau' && in_array($type, ['appel', 'whatsapp', 'visite'], true)) {
                $this->changerStatut($p, 'contacte', null, $u);
            }
            $p->save();

            return $echange;
        });
    }

    /** @param  ?string  $detail  précision notée dans l'historique (« Non joignable », « le 12/01 à 15:00 »…) */
    public function changerStatut(Prospect $p, string $statut, ?string $motif, Utilisateur $u, ?string $detail = null): void
    {
        if ($p->statut === $statut) {
            return;
        }
        $avant = $p->infosStatut()['label'];
        $p->statut = $statut;
        $p->motif_perte = $statut === 'perdu' ? $motif : null;
        if (! $p->estOuvert()) {
            $p->date_relance = null;
        }
        $p->save();
        $detail ??= $statut === 'perdu' && $motif ? $motif : null;
        $this->noter($p, 'statut', "$avant → {$p->infosStatut()['label']}".($detail ? " ($detail)" : ''), $u);
    }

    /**
     * Passe le prospect à une étape avec son détail. Sur l'étape où il est déjà : le détail est mis à jour.
     *
     * @param  array{resultat?: string, visite?: string, canal?: string, detail?: string, motif?: string, precision?: string}  $d
     */
    public function passerA(Prospect $p, string $statut, array $d, Utilisateur $u): void
    {
        $crm = config('queenpark.crm');
        $texte = fn (string $cle) => trim((string) ($d[$cle] ?? ''));
        $detail = null;
        $motif = null;
        switch ($statut) {
            case 'nouveau':
                break;
            case 'contacte':
                $r = $texte('resultat');
                if (! isset($crm['resultats_contact'][$r])) {
                    throw new RegleMetier('Indiquez si la personne a répondu.', 'resultat');
                }
                $p->contact_resultat = $r;
                $detail = $crm['resultats_contact'][$r];
                break;
            case 'visite':
                $quand = null;
                try {
                    $quand = $texte('visite') !== '' ? Carbon::createFromFormat('Y-m-d\TH:i', $texte('visite')) : null;
                } catch (\Throwable) {
                }
                if (! $quand) {
                    throw new RegleMetier('Indiquez la date et l\'heure du rendez-vous.', 'visite');
                }
                $p->date_visite = $quand;
                $p->date_relance = $quand->toDateString(); // le jour du rendez-vous : rappel dans les relances
                $detail = 'le '.$quand->format('d/m/Y').' à '.$quand->format('H:i');
                break;
            case 'devis':
                $canal = $texte('canal');
                if (! isset($crm['canaux_devis'][$canal])) {
                    throw new RegleMetier('Indiquez comment le devis a été envoyé.', 'canal');
                }
                if ($texte('detail') === '') {
                    throw new RegleMetier('Indiquez le détail du devis envoyé.', 'detail');
                }
                $p->devis_canal = $canal;
                $p->devis_detail = mb_substr($texte('detail'), 0, 2000);
                $p->devis_envoye_le = today();
                $detail = mb_strtolower($crm['canaux_devis'][$canal]).' : '.$p->devis_detail;
                break;
            case 'perdu':
                $motif = $texte('motif');
                if (! in_array($motif, $crm['motifs_perte'], true)) {
                    throw new RegleMetier('Choisissez la raison.', 'motif');
                }
                if ($motif === 'Autre') {
                    if ($texte('precision') === '') {
                        throw new RegleMetier('Précisez la raison.', 'precision');
                    }
                    $motif = 'Autre : '.mb_substr($texte('precision'), 0, 200);
                }
                $detail = $motif;
                break;
            default: // gagné : par une réservation (rattacher / créer)
                throw new RegleMetier('Gagné : créez ou rattachez la réservation.');
        }

        DB::transaction(function () use ($p, $statut, $motif, $detail, $u) {
            if ($p->statut === $statut) {
                if ($statut === 'perdu') {
                    $p->motif_perte = $motif;
                }
                $p->save();
                $detail && $this->noter($p, 'statut', $p->infosStatut()['label'].' : '.$detail, $u);

                return;
            }
            $this->changerStatut($p, $statut, $motif, $u, $detail);
        });
    }

    /** La direction (Super admin, PDG, DG, Directeur) désigne l'agent en charge. */
    public static function estDirection(Utilisateur $u): bool
    {
        return in_array($u->role, config('queenpark.crm.direction'), true);
    }

    /**
     * Comptes qui peuvent être en charge d'un prospect : accès au CRM (ni partenaire, ni espace de service).
     *
     * @return Collection<int, Utilisateur>
     */
    public function agentsPossibles(): Collection
    {
        return Utilisateur::query()->with('serveur')->orderBy('nom')->get()->toBase()
            ->filter(fn (Utilisateur $a) => ! $a->estPartenaire() && ! config("queenpark.types_comptes.{$a->role}.propre_espace") && $a->peutVoir('crm'))
            ->values();
    }

    public function designerAgent(Prospect $p, ?int $idAgent, Utilisateur $u): void
    {
        if (! self::estDirection($u)) {
            throw new RegleMetier('Seule la direction (Super admin, PDG, DG, Directeur) désigne l\'agent en charge.', 'agent');
        }
        $agent = $idAgent ? $this->agentsPossibles()->firstWhere('id', $idAgent) : null;
        if ($idAgent && ! $agent) {
            throw new RegleMetier('Ce compte n\'a pas accès au CRM.', 'agent');
        }
        if ((int) $p->id_agent === (int) $idAgent) {
            return;
        }
        $p->id_agent = $agent?->id;
        $p->save();
        $this->noter($p, 'note', $agent ? 'Agent en charge : '.$agent->nom.'.' : 'Plus d\'agent en charge.', $u);
    }

    /**
     * Réservations de salle à rattacher (gagné) : contrats et pré-réservations non annulés, cherchés par numéro,
     * nom, téléphone ou noms des mariés.
     *
     * @return Collection<int, Reservation>
     */
    public function reservationsARattacher(string $recherche): Collection
    {
        $q = trim($recherche);
        if (mb_strlen($q) < 2) {
            return collect();
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
        $chiffres = preg_replace('/\D+/', '', $q);

        return Reservation::query()->deType('salle')->actives()
            ->where(function ($w) use ($q, $like, $chiffres) {
                $w->where('nom_client', 'like', $like)->orWhere('prenom_client', 'like', $like)->orWhere('noms_maries', 'like', $like)
                    ->orWhereRaw("CONCAT_WS(' ', prenom_client, nom_client) LIKE ?", [$like]);
                if ($chiffres !== '') {
                    $w->orWhere('numero', $chiffres)->orWhere('id', $chiffres)
                        ->orWhere('telephone', 'like', '%'.$chiffres.'%')->orWhere('telephone2', 'like', '%'.$chiffres.'%');
                }
            })
            ->orderByDesc('date_reservation')->limit(8)->get();
    }

    /**
     * La réservation faite pour ce prospect. Une pré-réservation créée depuis la fiche le passe en « devis » ;
     * créée ou rattachée depuis « Gagné », il passe en « gagné ».
     */
    public function lierReservation(Prospect $p, Reservation $r, Utilisateur $u, bool $gagne = false): void
    {
        if ($r->type_service !== 'salle' || $r->estAnnulee()) {
            throw new RegleMetier('Choisissez un contrat ou une pré-réservation de salle non annulé.');
        }
        DB::transaction(function () use ($p, $r, $u, $gagne) {
            $p->id_reservation = $r->id;
            $p->save();
            $libelle = ($r->estPreContrat() ? 'Pré-réservation' : 'Contrat').' Salle N° '.($r->numero ?: $r->id);
            $this->noter($p, 'note', $libelle.' reliée au prospect.', $u);
            if ($gagne) {
                $this->changerStatut($p, 'gagne', null, $u, $libelle);
            } elseif (in_array($p->statut, ['nouveau', 'contacte', 'visite'], true)) {
                $this->changerStatut($p, 'devis', null, $u);
            }
        });
    }

    /** Prospects dont la pré-réservation est devenue un contrat (non annulé) : « gagné ». */
    public function suivreReservations(): int
    {
        $gagnes = Prospect::ouverts()->whereNotNull('id_reservation')
            ->whereHas('reservation', fn ($q) => $q->actives()->contrats())->get();
        foreach ($gagnes as $p) {
            $p->update(['statut' => 'gagne', 'date_relance' => null]);
            ProspectEchange::create(['id_prospect' => $p->id, 'type' => 'statut', 'texte' => 'Devis → Gagné (contrat signé)', 'par' => 'Queen Park']);
        }

        return $gagnes->count();
    }

    /** Un e-mail envoyé depuis la page E-mails : noté dans les échanges ; un prospect « nouveau » passe à « contacté ». */
    public function noterEmail(Prospect $p, string $sujet, Utilisateur $u): void
    {
        DB::transaction(function () use ($p, $sujet, $u) {
            $this->noter($p, 'email', 'E-mail envoyé : « '.$sujet.' ».', $u);
            if ($p->statut === 'nouveau') {
                $this->changerStatut($p, 'contacte', null, $u);
            }
        });
    }

    private function noter(Prospect $p, string $type, string $texte, Utilisateur $u): ProspectEchange
    {
        return ProspectEchange::create(['id_prospect' => $p->id, 'type' => $type, 'texte' => mb_substr($texte, 0, 2000), 'par' => $this->par($u)]);
    }
}
