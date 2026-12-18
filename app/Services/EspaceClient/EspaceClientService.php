<?php

namespace App\Services\EspaceClient;

use App\Exceptions\RegleMetier;
use App\Http\Middleware\DemoEspaceClient;
use App\Models\FichierMessage;
use App\Models\HistoriqueModification;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Services\Activite\Activite;
use App\Services\Messages\EnvoiFichiers;
use App\Services\Messages\MessagesClientsService;
use App\Services\WhatsApp\Notifications;
use App\Support\TrajetLimousine;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ce que voit et fait le couple dans son espace (ancien espace_client/) — toujours SON contrat :
 * le contrat avec ses services et paiements, la discussion avec Queen Park (texte, photos, vidéos),
 * la page « Votre soirée » à partir du jour J, et son avis après la soirée.
 */
class EspaceClientService
{
    public const MESSAGES_PAR_JOUR = 10;

    public const LONGUEUR_RECLAMATION = 1900;

    public function __construct(private EnvoiFichiers $fichiers) {}

    /**
     * Le contrat et tout ce qui va avec.
     *
     * @return array{contrat: Reservation, services: Collection, paiements: Collection, total: float, paye: float, reste: float, annule: bool, date_limite: Carbon}
     */
    public function contrat(int $id): array
    {
        $c = Reservation::with('salle')->findOrFail($id);
        $services = Reservation::where('id_contrat_salle', $id)->actives()
            ->orderByRaw("FIELD(type_service, 'troupe', 'prestation', 'photographe', 'limousine')")->orderBy('id')->get();
        $paiements = DB::table('paiements')->whereIn('id_reservation', $services->pluck('id')->push($id))
            ->orderBy('date_paiement')->orderBy('id')->get(['montant', 'type_service', 'date_paiement']);
        $annule = $c->estAnnulee();
        $lignes = $annule ? $services : collect([$c])->concat($services);
        $total = round($lignes->sum(fn ($l) => (float) $l->prix_total), 3);
        $paye = round($lignes->sum(fn ($l) => (float) $l->avance), 3);

        return [
            'contrat' => $c, 'services' => $services, 'paiements' => $paiements, 'annule' => $annule,
            'total' => $total, 'paye' => $paye, 'reste' => max(0, round($total - $paye, 3)),
            'date_limite' => $c->estPreContrat() && $c->date_limite ? Carbon::parse($c->date_limite) : $c->date_reservation->copy()->subDays(30),
        ];
    }

    /**
     * Fiche d'UN contrat (salle ou service, même lié) : chaque contrat est affiché à part, avec ses propres paiements.
     * parent = contrat de salle d'un service lié ; lies = services liés d'un contrat de salle.
     */
    public function fiche(int $id): array
    {
        $r = Reservation::with('salle')->findOrFail($id);
        $parent = $r->id_contrat_salle ? Reservation::with('salle')->find($r->id_contrat_salle) : null;
        $lies = $r->id_contrat_salle ? collect() : Reservation::where('id_contrat_salle', $r->id)
            ->orderByRaw("FIELD(type_service, 'troupe', 'prestation', 'photographe', 'limousine')")->orderBy('id')->get();
        $paiements = DB::table('paiements')->where('id_reservation', $r->id)->orderBy('date_paiement')->orderBy('id')->get(['montant', 'type_service', 'date_paiement']);
        $annule = $r->estAnnulee();
        $total = $annule ? 0.0 : round((float) $r->prix_total, 3);
        $paye = round((float) $r->avance, 3);
        $base = $parent ?? $r;

        return [
            'contrat' => $r, 'parent' => $parent, 'lies' => $lies, 'paiements' => $paiements, 'annule' => $annule,
            'total' => $total, 'paye' => $paye, 'reste' => $annule ? 0.0 : max(0, round($total - $paye, 3)),
            'date_limite' => $base->estPreContrat() && $base->date_limite ? Carbon::parse($base->date_limite) : $base->date_reservation->copy()->subDays(30),
        ];
    }

    /** « Votre soirée » : contrat de salle officiel, à partir du jour de l'événement (00:00), consultable ensuite. */
    public static function jourJOuvert(Reservation $c): bool
    {
        return ! $c->estAnnulee() && $c->type_service === 'salle' && ! $c->estPreContrat() && $c->date_reservation->lte(today());
    }

    /** La soirée est finie (fin après minuit = le lendemain) : le couple peut donner son avis. */
    public static function soireeFinie(Reservation $c): bool
    {
        $debut = substr((string) $c->heure_debut, 0, 5) ?: '00:00';
        $finH = substr((string) $c->heure_fin, 0, 5) ?: '23:59';
        $fin = Carbon::parse($c->date_reservation->toDateString().' '.$finH);
        if ($finH <= $debut) {
            $fin->addDay();
        }

        return now()->gte($fin);
    }

    /** Début de la fête, pour le compte à rebours (null si passé ou annulé). */
    public static function debutFete(Reservation $c): ?Carbon
    {
        $d = Carbon::parse($c->date_reservation->toDateString().' '.(substr((string) $c->heure_debut, 0, 5) ?: '00:00'));

        return ! $c->estAnnulee() && $d->isFuture() ? $d : null;
    }

    /** La discussion (60 derniers messages) ; nos messages deviennent « vus » par le client. */
    public function discussion(int $id): Collection
    {
        // en démo (écran de la remise du contrat), le client n'a rien lu lui-même
        if (! DemoEspaceClient::actif()) {
            MessageClient::where('id_reservation', $id)->where('auteur', 'admin')->whereNull('date_vu_client')->update(['date_vu_client' => now()]);
        }

        return MessageClient::where('id_reservation', $id)->with('fichiers')->orderByDesc('date_message')->orderByDesc('id')->limit(60)->get()->reverse()->values();
    }

    /**
     * Le couple écrit à Queen Park (texte et / ou photos et vidéos déjà envoyées).
     *
     * @param  list<string>  $jetons
     */
    public function ecrire(int $id, string $texte, array $jetons): MessageClient
    {
        $texte = trim($texte);
        $ids = $this->fichiers->prets($id, $jetons);
        if (($texte === '' && ! $ids) || mb_strlen($texte) > MessagesClientsService::LONGUEUR_MAX) {
            throw new RegleMetier('Écrivez un message ('.MessagesClientsService::LONGUEUR_MAX.' caractères maximum) ou ajoutez une photo / vidéo.', 'texte');
        }
        $aujourdhui = MessageClient::where('id_reservation', $id)->where('auteur', 'client')->whereNull('auteur_nom')->where('date_message', '>', now()->subDay())->count();
        if ($aujourdhui >= self::MESSAGES_PAR_JOUR) {
            throw new RegleMetier("Vous avez atteint la limite de messages pour aujourd'hui. Merci de nous appeler.", 'texte');
        }

        return DB::transaction(function () use ($id, $texte, $ids) {
            $m = MessageClient::create(['id_reservation' => $id, 'message' => $texte, 'auteur' => 'client', 'lu' => false, 'date_message' => now()]);
            if ($ids) {
                FichierMessage::where('id_reservation', $id)->where('statut', 'pret')->whereIn('id', $ids)->update(['id_message' => $m->id, 'statut' => 'lie']);
            }
            self::prevenirMessage($id, $texte !== '' ? $texte : 'Photo / vidéo envoyée');

            return $m;
        });
    }

    /** Limousine du contrat (pas annulée, pas encore passée) dont le couple peut donner les points de départ. */
    public function limousine(int $idContrat, int $idLimousine): ?Reservation
    {
        $c = Reservation::findOrFail($idContrat);
        $l = Reservation::where('id', $idLimousine)->where('type_service', 'limousine')->whereDate('date_reservation', '>=', today())
            ->where(fn ($q) => $q->where('id_contrat_salle', $idContrat)->orWhere('id', $idContrat))->first();
        if (! $l || $l->estAnnulee() || ($l->id === $c->id && $c->estAnnulee())) {
            return null;
        }

        return $l;
    }

    /**
     * Le couple met sa localisation comme point 1, 2… du trajet (point suivant le dernier = ajouté à la fin).
     * Les messages au chauffeur pas encore envoyés reçoivent le nouveau lien.
     */
    public function placerPoint(int $idContrat, int $idLimousine, int $point, float $lat, float $lng): int
    {
        if ($lat < 30 || $lat > 38 || $lng < 7 || $lng > 12) {
            throw new RegleMetier('Choisissez un endroit en Tunisie sur la carte.', 'coords');
        }
        $this->limousine($idContrat, $idLimousine) ?? throw new RegleMetier('Cette limousine ne peut plus être modifiée.');

        return DB::transaction(function () use ($idContrat, $idLimousine, $point, $lat, $lng) {
            $l = Reservation::lockForUpdate()->findOrFail($idLimousine);
            $opt = json_decode((string) $l->options_choisies, true);
            $opt = is_array($opt) ? $opt : [];
            $dest = array_values((array) ($opt['destinations'] ?? []));
            if ($point < 0 || $point >= max(2, count($dest))) {
                throw new RegleMetier('Choisissez le point 1 ou le point 2.', 'point');
            }
            $point = min($point, count($dest));
            $nom = TrajetLimousine::point($dest[$point] ?? '')['nom'];
            $notifications = app(Notifications::class);
            $ancien = $notifications->trajet($opt);
            $dest[$point] = ($nom !== '' ? $nom : 'Localisation du client').'|'.round($lat, 7).','.round($lng, 7);
            $opt['destinations'] = $dest;
            $nouveau = $notifications->trajet($opt);
            DB::table('whatsapp_messages')->where('id_reservation', $idLimousine)->where('source', 'like', 'limousine:%')
                ->whereIn('statut', ['en_attente', 'numero_invalide', 'erreur'])
                ->update(['message' => DB::raw('REPLACE(message, '.DB::getPdo()->quote($ancien).', '.DB::getPdo()->quote($nouveau).')')]);
            $l->update(['options_choisies' => json_encode($opt, JSON_UNESCAPED_UNICODE)]);
            HistoriqueModification::create(['id_reservation' => $idContrat, 'modifie_par' => 'Client (espace client)',
                'action' => 'Limousine : localisation du point '.($point + 1).' envoyée par le client.', 'date_modification' => now()]);

            return $point + 1;
        });
    }

    public function avis(int $id): ?object
    {
        return DB::table('clients_avis')->where('id_reservation', $id)->first();
    }

    /** 🔔 Prévient l'équipe (page Messages) d'un message du client. */
    public static function prevenirMessage(int $idReservation, string $texte): void
    {
        $r = Reservation::find($idReservation);
        if ($r) {
            app(Activite::class)->client('message_client', 'Message client · '.Activite::decrire($r), mb_strimwidth(str_replace("\n", ' ', $texte), 0, 160, '…'), route('messages.discussion', $r, false), $r->id);
        }
    }

    /** Avis du couple après la soirée (modifiable). Une réclamation arrive aussi dans la discussion, comme message non lu. */
    public function donnerAvis(Reservation $c, int $noteSalle, int $noteService, ?string $reclamation): void
    {
        if (! self::soireeFinie($c)) {
            throw new RegleMetier('Vous pourrez donner votre avis après la fin de la soirée.');
        }
        if ($noteSalle < 1 || $noteSalle > 5 || $noteService < 1 || $noteService > 5) {
            throw new RegleMetier('Choisissez une note pour la salle et pour le service.', 'noteSalle');
        }
        $reclamation = trim(str_replace("\r\n", "\n", (string) $reclamation));
        if (mb_strlen($reclamation) > self::LONGUEUR_RECLAMATION) {
            throw new RegleMetier('La réclamation est trop longue ('.self::LONGUEUR_RECLAMATION.' caractères maximum).', 'reclamation');
        }
        DB::transaction(function () use ($c, $noteSalle, $noteService, $reclamation) {
            $avant = $this->avis($c->id);
            DB::table('clients_avis')->upsert([['id_reservation' => $c->id, 'note_salle' => $noteSalle, 'note_service' => $noteService,
                'reclamation' => $reclamation !== '' ? $reclamation : null, 'date_avis' => now()]], ['id_reservation'], ['note_salle', 'note_service', 'reclamation', 'date_avis']);
            if ($reclamation !== '' && $reclamation !== (string) ($avant->reclamation ?? '')) {
                MessageClient::create(['id_reservation' => $c->id, 'message' => "⚠️ RÉCLAMATION\n".$reclamation, 'auteur' => 'client', 'lu' => false, 'date_message' => now()]);
                self::prevenirMessage($c->id, '⚠️ Réclamation : '.$reclamation);
            }
            app(Activite::class)->client('avis_client', 'Avis client · '.Activite::decrire($c), 'Salle '.$noteSalle.'/5 · Service '.$noteService.'/5'.($reclamation !== '' ? ' · avec réclamation' : ''), route('satisfaction', [], false), $c->id);
        });
    }
}
