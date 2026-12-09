<?php

namespace App\Services\Personnel;

use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Vitrine\SiteVitrine;
use App\Support\Format;
use App\Support\LienReservation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 🔔 Notifications de la barre du haut, selon les pages autorisées du compte :
 *  - impayés : contrats pas soldés dont la fête est dans les 30 jours (ancienne cloche « Impayés ») — salle ou revenus ;
 *  - pré-réservations dont la date limite arrive (aujourd'hui → 3 jours) — pré-réservations ;
 *  - prospects à relancer (aujourd'hui ou en retard) — CRM ;
 *  - messages WhatsApp prêts à envoyer — WhatsApp.
 */
class CentreNotifications
{
    public const JOURS_PRE_RESERVATION = 3;

    /**
     * @return list<array{cle: string, titre: string, icone: string, couleur: string, lien: ?string, total: int, elements: list<array{titre: string, detail: string, lien: string, urgent: bool}>}>
     */
    public function pour(Utilisateur $u): array
    {
        if ($u->estServeur() || $u->estPartenaire()) {
            return [];
        }
        $groupes = [];

        if ($u->peutVoirUne(['salle', 'revenu'])) {
            $limite = today()->addDays((int) config('queenpark.salles.jours_delai_paiement'));
            $impayes = Reservation::with('salle')->actives()->contrats()
                ->whereDate('date_reservation', '>=', today())->whereDate('date_reservation', '<=', $limite)
                ->whereRaw('ROUND(COALESCE(prix_total, 0) - COALESCE(avance, 0), 3) > 0')
                ->orderBy('date_reservation')->orderBy('heure_debut')->get();
            $groupes[] = [
                'cle' => 'impayes', 'titre' => 'Pas encore payés (fête dans 30 jours)', 'icone' => 'bi-cash-coin', 'couleur' => 'text-red-600',
                'lien' => $u->peutVoir('revenu') ? route('revenus') : null, 'total' => $impayes->count(),
                'elements' => $impayes->take(8)->map(function (Reservation $r) {
                    $jours = (int) today()->diffInDays($r->date_reservation);

                    return [
                        'titre' => $r->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: 'Sans nom'),
                        'detail' => 'Reste '.Format::montant(round((float) $r->prix_total - (float) $r->avance, 3)).' · '
                            .($r->type_service === 'salle' ? ($r->salle?->nom ?? 'Salle') : ucfirst($r->type_service)).' · '
                            .($jours === 0 ? "aujourd'hui" : "J-$jours ({$r->date_reservation->format('d/m')})"),
                        'lien' => LienReservation::fiche($r->type_service, $r->id),
                        'urgent' => $jours <= 7,
                    ];
                })->all(),
            ];
        }

        if ($u->peutVoir('pre_reservation')) {
            $pre = Reservation::with('salle')->actives()->preContrats()->whereNotNull('date_limite')
                ->whereDate('date_limite', '>=', today())->whereDate('date_limite', '<=', today()->addDays(self::JOURS_PRE_RESERVATION))
                ->orderBy('date_limite')->get();
            $groupes[] = [
                'cle' => 'pre', 'titre' => 'Pré-réservations : date limite proche', 'icone' => 'bi-hourglass-split', 'couleur' => 'text-amber-600',
                'lien' => route('pre-reservations'), 'total' => $pre->count(),
                'elements' => $pre->take(8)->map(function (Reservation $r) {
                    $limite = Carbon::parse($r->date_limite);

                    return [
                        'titre' => $r->noms_maries ?: (trim($r->prenom_client.' '.$r->nom_client) ?: 'Sans nom'),
                        'detail' => ($r->salle?->nom ?? 'Salle').' · fête le '.$r->date_reservation->format('d/m/Y').' · limite '.($limite->isToday() ? "aujourd'hui" : $limite->format('d/m')),
                        'lien' => route('pre-reservations'),
                        'urgent' => $limite->isToday(),
                    ];
                })->all(),
            ];
        }

        if ($u->peutVoir('crm')) {
            // 🌐 Demandes de devis arrivées par le site vitrine et pas encore traitées.
            $site = Prospect::where('source', SiteVitrine::SOURCE)->where('statut', 'nouveau')->latest('id')->get();
            $groupes[] = [
                'cle' => 'site', 'titre' => 'Demandes du site web', 'icone' => 'bi-globe2', 'couleur' => 'text-qp-700',
                'lien' => route('crm.prospects'), 'total' => $site->count(),
                'elements' => $site->take(8)->map(fn (Prospect $p) => [
                    'titre' => $p->nomComplet(),
                    'detail' => collect([$p->telephone, $p->type_evenement, $p->date_souhaitee ? 'le '.$p->date_souhaitee->format('d/m/Y') : null, 'reçue '.$p->created_at?->diffForHumans()])->filter()->join(' · '),
                    'lien' => route('crm.prospects.fiche', $p),
                    'urgent' => true,
                ])->all(),
            ];

            $relances = Prospect::aRelancer()->whereNotIn('id', $site->pluck('id'))->orderBy('date_relance')->get();
            $groupes[] = [
                'cle' => 'relances', 'titre' => 'Prospects à relancer', 'icone' => 'bi-alarm', 'couleur' => 'text-purple-600',
                'lien' => route('crm.prospects', ['filtre' => 'a_relancer']), 'total' => $relances->count(),
                'elements' => $relances->take(8)->map(fn (Prospect $p) => [
                    'titre' => $p->nomComplet(),
                    'detail' => $p->telephone.' · '.($p->date_relance->isToday() ? "relance aujourd'hui" : 'en retard depuis le '.$p->date_relance->format('d/m')),
                    'lien' => route('crm.prospects.fiche', $p),
                    'urgent' => $p->date_relance->lt(today()),
                ])->all(),
            ];
        }

        if ($u->peutVoir('whatsapp')) {
            $attente = DB::table('whatsapp_messages')->whereIn('statut', ['en_attente', 'erreur'])->count();
            $groupes[] = [
                'cle' => 'whatsapp', 'titre' => 'WhatsApp à envoyer', 'icone' => 'bi-whatsapp', 'couleur' => 'text-emerald-600',
                'lien' => route('whatsapp'), 'total' => $attente,
                'elements' => $attente ? [['titre' => $attente.' message'.($attente > 1 ? 's' : '').' prêt'.($attente > 1 ? 's' : ''), 'detail' => 'Clients, prestataires, administration, fêtes', 'lien' => route('whatsapp'), 'urgent' => false]] : [],
            ];
        }

        return $groupes;
    }
}
