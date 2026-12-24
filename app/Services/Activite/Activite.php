<?php

namespace App\Services\Activite;

use App\Models\Reservation;
use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Support\Format;
use App\Support\Permissions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * 🔔 Notifications d'activité.
 *
 * Qui reçoit quoi :
 *  - activité de l'équipe (réservations, modifications, paiements…) : ceux qui ont la page concernée et,
 *    selon leurs réglages, toute l'activité (« tous ») ou seulement celle de leur branche (« equipe » :
 *    la personne qui agit est sous eux, directement ou plus bas, par « Son manager ») ;
 *  - événements venant d'un client (message, avis, demande du site) : tous ceux qui ont la page ;
 *  - événements personnels (affectation à une fête) : seulement la personne concernée.
 * Jamais celui qui fait l'action. Réglages par défaut : tout est reçu ; PDG, DG et super admin voient tout,
 * les autres leur branche. Les comptes partenaires et ceux qui ont leur propre écran (serveurs…) ne reçoivent
 * que les événements personnels.
 */
class Activite
{
    public const TYPES = [
        'contrat_nouveau' => ['label' => 'Nouveau contrat de salle', 'groupe' => 'Réservations', 'icone' => 'bi-file-earmark-check', 'pages' => ['salle'], 'origine' => 'equipe'],
        'pre_nouvelle' => ['label' => 'Nouvelle pré-réservation (devis)', 'groupe' => 'Réservations', 'icone' => 'bi-hourglass-split', 'pages' => ['pre_reservation', 'salle'], 'origine' => 'equipe'],
        'pre_confirmee' => ['label' => 'Pré-réservation devenue contrat', 'groupe' => 'Réservations', 'icone' => 'bi-patch-check', 'pages' => ['salle', 'pre_reservation'], 'origine' => 'equipe'],
        'service_nouveau' => ['label' => 'Nouveau service (limousine, troupe, photographe, prestation)', 'groupe' => 'Réservations', 'icone' => 'bi-plus-circle', 'pages' => ['salle', 'limousine', 'troupe', 'photographe', 'prestation'], 'origine' => 'equipe'],
        'reservation_modifiee' => ['label' => 'Réservation modifiée (date, salle, prix, client…)', 'groupe' => 'Réservations', 'icone' => 'bi-pencil-square', 'pages' => ['salle', 'limousine', 'troupe', 'photographe', 'prestation'], 'origine' => 'equipe'],
        'reservation_reportee' => ['label' => 'Fête reprogrammée', 'groupe' => 'Réservations', 'icone' => 'bi-calendar-event', 'pages' => ['salle', 'annulation'], 'origine' => 'equipe'],
        'annulation' => ['label' => 'Annulation', 'groupe' => 'Réservations', 'icone' => 'bi-x-circle', 'pages' => ['annulation', 'salle', 'pre_reservation'], 'origine' => 'equipe'],
        'paiement' => ['label' => 'Paiement encaissé', 'groupe' => 'Paiements', 'icone' => 'bi-cash-coin', 'pages' => ['revenu', 'salle', 'caisse_limousine'], 'origine' => 'equipe'],
        'message_client' => ['label' => "Message d'un client (espace client)", 'groupe' => 'Clients', 'icone' => 'bi-chat-dots', 'pages' => ['messages'], 'origine' => 'client'],
        'avis_client' => ['label' => 'Avis client', 'groupe' => 'Clients', 'icone' => 'bi-star', 'pages' => ['satisfaction'], 'origine' => 'client'],
        'demande_limousine' => ['label' => 'Demande de limousine d\'un partenaire (hôtel, agence…)', 'groupe' => 'Clients', 'icone' => 'bi-car-front', 'pages' => ['limousine'], 'origine' => 'client'],
        'demande_site' => ['label' => 'Demande du site web', 'groupe' => 'Clients', 'icone' => 'bi-globe2', 'pages' => ['crm'], 'origine' => 'client'],
        'affectation' => ['label' => 'Je suis affecté(e) à une fête', 'groupe' => 'Pour moi', 'icone' => 'bi-person-check', 'pages' => [], 'origine' => 'personnel'],
        // espaces des partenaires (troupe, limousine, photographe, artistes) et chefs d'équipe de la salle
        'fete_service' => ['label' => 'Fête de mon service : nouvelle, modifiée ou annulée', 'groupe' => 'Mon service', 'icone' => 'bi-calendar-heart', 'pages' => [], 'origine' => 'partenaire'],
        'demande_service' => ['label' => 'Demande importante du couple pour mon service', 'groupe' => 'Mon service', 'icone' => 'bi-pin-angle-fill', 'pages' => [], 'origine' => 'partenaire'],
    ];

    /** Activité d'une réservation de service qui prévient aussi le partenaire de ce service. */
    public const POUR_PARTENAIRES = ['service_nouveau', 'reservation_modifiee', 'reservation_reportee', 'annulation'];

    /** Comptes qui voient toute l'activité par défaut. */
    public const VOIENT_TOUT = ['pdg', 'dg', 'super_admin'];

    public function __construct(private readonly Push $push) {}

    // ===== Émettre =====

    /** Activité de l'équipe sur une réservation. */
    public function reservation(string $type, Reservation $r, ?Utilisateur $auteur, string $quoi, ?string $detail = null): void
    {
        $this->emettre($type, $auteur, $quoi.' · '.self::decrire($r), $detail, self::lien($r), $r->id);
        // le partenaire du service est prévenu dans son espace (nouvelle fête, changement, annulation)
        if (in_array($type, self::POUR_PARTENAIRES, true) && in_array($r->type_service, Permissions::SERVICES_PARTENAIRES, true)) {
            $this->partenaires('fete_service', $r->type_service, $r, $quoi.' · '.self::decrireCouple($r), $detail, $auteur);
        }
    }

    /**
     * Prévenir les comptes partenaires d'un service (troupe, limousine…) ; pour la salle, les chefs d'équipe.
     * Le lien ouvre leur espace au jour de la fête.
     */
    public function partenaires(string $type, string $service, Reservation $r, string $titre, ?string $texte = null, ?Utilisateur $auteur = null): void
    {
        $ids = self::comptesDuService($service);
        if ($ids === []) {
            return;
        }
        $jour = $r->date_reservation?->toDateString();
        $lien = $service === 'salle'
            ? ($jour ? route('serveur.accueil', [], false) : null)
            : route('partenaire.espace', array_filter(['service' => $service, 'date' => $jour]), false);
        $this->emettre($type, $auteur, $titre, $texte, $lien, $r->id, $ids);
    }

    /** @return list<int> comptes qui voient l'espace de ce service */
    public static function comptesDuService(string $service): array
    {
        if ($service === 'salle') {
            return Serveur::query()->where('type_acces', 'permanent')->where('type_employe', '!=', 'personnel')->whereNotNull('id_utilisateur')
                ->pluck('id_utilisateur')->map(fn ($v) => (int) $v)->unique()->values()->all();
        }

        return Utilisateur::query()->get()->filter(fn (Utilisateur $u) => $u->estPartenaire() && $u->peutVoir($service))
            ->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
    }

    /** « Mariage de Sami & Rim · samedi 26/12 » pour l'espace d'un partenaire. */
    public static function decrireCouple(Reservation $r): string
    {
        $couple = $r->noms_maries ?: trim(($r->prenom_client ?? '').' '.($r->nom_client ?? ''));

        return trim(($couple !== '' ? $couple : Format::service($r->type_service))
            .($r->date_reservation ? ' · '.$r->date_reservation->locale('fr')->translatedFormat('l d/m/Y') : ''));
    }

    /** Événement venant d'un client (pas d'auteur de l'équipe). */
    public function client(string $type, string $titre, ?string $texte, ?string $lien, ?int $idReservation = null): void
    {
        $this->emettre($type, null, $titre, $texte, $lien, $idReservation);
    }

    /**
     * Événement pour des personnes précises.
     *
     * @param  list<int>  $idsUtilisateurs
     */
    public function personnel(string $type, array $idsUtilisateurs, string $titre, ?string $texte, ?string $lien, ?int $idReservation = null, ?Utilisateur $auteur = null): void
    {
        $this->emettre($type, $auteur, $titre, $texte, $lien, $idReservation, $idsUtilisateurs);
    }

    /** @param  list<int>|null  $cibles */
    private function emettre(string $type, ?Utilisateur $auteur, string $titre, ?string $texte, ?string $lien, ?int $idReservation, ?array $cibles = null): void
    {
        if (! isset(self::TYPES[$type])) {
            return;
        }
        // après l'enregistrement de l'action : une action annulée n'envoie rien
        DB::afterCommit(function () use ($type, $auteur, $titre, $texte, $lien, $idReservation, $cibles) {
            try {
                $this->creer($type, $auteur, $titre, $texte, $lien, $idReservation, $cibles);
            } catch (Throwable $e) {
                report($e); // une notification ratée ne doit jamais bloquer l'action
            }
        });
    }

    /** @param  list<int>|null  $cibles */
    private function creer(string $type, ?Utilisateur $auteur, string $titre, ?string $texte, ?string $lien, ?int $idReservation, ?array $cibles): void
    {
        $destinataires = $this->destinataires($type, $auteur, $cibles);
        if ($destinataires->isEmpty()) {
            return;
        }
        $maintenant = now();
        $titre = mb_substr($titre, 0, 190);
        $texte = $texte === null ? ($auteur ? 'Par '.$auteur->nom : null) : $texte.($auteur ? ' · par '.$auteur->nom : '');
        $texte = $texte === null ? null : mb_substr($texte, 0, 255);
        DB::table('notifications_activite')->insert($destinataires->map(fn ($d) => [
            'id_utilisateur' => $d['id'], 'type' => $type, 'titre' => $titre, 'texte' => $texte, 'lien' => $lien,
            'id_reservation' => $idReservation, 'auteur' => $auteur ? mb_substr($auteur->nom, 0, 100) : null, 'cree_le' => $maintenant,
        ])->values()->all());

        $push = $destinataires->where('push', true)->pluck('id')->all();
        if ($push) {
            $this->push->envoyer($push, ['titre' => $titre, 'texte' => $texte, 'lien' => $lien, 'tag' => $type.'-'.($idReservation ?? 'x')]);
        }
    }

    /**
     * @param  list<int>|null  $cibles
     * @return Collection<int, array{id: int, push: bool}>
     */
    public function destinataires(string $type, ?Utilisateur $auteur, ?array $cibles = null): Collection
    {
        $def = self::TYPES[$type];
        $reglages = DB::table('notifications_reglages')->where('type', $type)->get()->keyBy('id_utilisateur');
        $comptes = Utilisateur::query()->when($cibles !== null, fn ($q) => $q->whereIn('id', $cibles ?: [0]))->get();

        $chefs = [];
        $ficheDe = collect();
        if ($def['origine'] === 'equipe') {
            // les chefs de l'auteur : le manager de sa fiche, le manager de ce manager…
            $parId = Serveur::get(['id', 'id_manager', 'id_utilisateur'])->keyBy('id');
            $ficheDe = $parId->whereNotNull('id_utilisateur')->pluck('id', 'id_utilisateur');
            for ($id = $auteur ? (int) ($parId[$ficheDe[$auteur->id] ?? 0]->id_manager ?? 0) : 0; $id && ! isset($chefs[$id]); $id = (int) ($parId[$id]->id_manager ?? 0)) {
                $chefs[$id] = true;
            }
        }

        return $comptes->filter(function (Utilisateur $u) use ($def, $type, $auteur, $reglages, $chefs, $ficheDe) {
            if ($auteur && $u->id === $auteur->id) {
                return false;
            }
            $r = self::reglage($u, $type, $reglages[$u->id] ?? null);
            if (! $r['actif']) {
                return false;
            }
            if (in_array($def['origine'], ['personnel', 'partenaire'], true)) {
                return true;
            }
            if (config("queenpark.types_comptes.{$u->role}.propre_espace") || $u->estPartenaire() || ! $u->peutVoirUne($def['pages'])) {
                return false;
            }

            return $def['origine'] === 'client' || $r['portee'] === 'tous' || isset($chefs[$ficheDe[$u->id] ?? 0]);
        })->map(fn (Utilisateur $u) => ['id' => $u->id, 'push' => self::reglage($u, $type, $reglages[$u->id] ?? null)['push']])->values();
    }

    // ===== Réglages =====

    /** @return array{actif: bool, push: bool, portee: string} */
    public static function reglage(Utilisateur $u, string $type, ?object $ligne = null): array
    {
        return $ligne
            ? ['actif' => (bool) $ligne->actif, 'push' => (bool) $ligne->push, 'portee' => $ligne->portee === 'tous' ? 'tous' : 'equipe']
            : ['actif' => true, 'push' => true, 'portee' => in_array($u->role, self::VOIENT_TOUT, true) ? 'tous' : 'equipe'];
    }

    /**
     * Types que ce compte peut recevoir (ceux de ses pages, plus les événements personnels).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function typesPour(Utilisateur $u): array
    {
        $propre = config("queenpark.types_comptes.{$u->role}.propre_espace") || $u->estPartenaire();
        $aUneFiche = null; // événements personnels (affectation) : seulement si le compte a une fiche dans l'équipe

        return array_filter(self::TYPES, fn ($t) => match ($t['origine']) {
            'personnel' => $aUneFiche ??= Serveur::where('id_utilisateur', $u->id)->exists(),
            // partenaires et chefs d'équipe de la salle
            'partenaire' => $u->estPartenaire() || in_array($u->id, self::comptesDuService('salle'), true),
            default => ! $propre && $u->peutVoirUne($t['pages']),
        });
    }

    // ===== Outils =====

    public static function decrire(Reservation $r): string
    {
        $client = trim(($r->prenom_client ?? '').' '.($r->nom_client ?? ''));

        return trim(Format::service($r->type_service).' N° '.($r->numero ?: $r->id)
            .($r->date_reservation ? ' du '.$r->date_reservation->format('d/m/Y') : '')
            .($client !== '' ? ' · '.$client : ''));
    }

    public static function lien(Reservation $r): string
    {
        return match ($r->type_service) {
            'salle' => route('contrats.fiche', $r, false),
            'limousine' => route('limousine.fiche', $r, false),
            default => route('services.fiche', $r, false),
        };
    }
}
