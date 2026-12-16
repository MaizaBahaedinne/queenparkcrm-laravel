<?php

namespace App\Services\WhatsApp;

use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Préparation des messages WhatsApp (ancien config/notifications.php, qp_notifications_sync) :
 * lit la base et ajoute à la file les messages qui manquent. Chaque message a une clé unique : relancer ne double rien.
 *
 *  - Administration : nouveau contrat / service, paiement (selon les services et opérations de chaque personne).
 *  - Clients : nouveau contrat (avec les accès à l'espace client), pré-réservation, paiement reçu,
 *    relances du reste à payer (calendrier RELANCES, comme l'ancienne application).
 *  - Prestataires : nouvelle réservation, modification, annulation, rappel la veille, trajet du jour au chauffeur.
 *  - Administration : alerte le jour de la fête si le reste n'est pas payé.
 *  - Vœux des fêtes.
 *
 * L'ordre compte : le message le plus détaillé d'abord (administration, puis client, puis prestataire) ;
 * un numéro qui a plusieurs rôles ne reçoit qu'un message par opération.
 * Seuls les contrats et paiements créés après la mise en route (`notif_debut`, `notif_paiement_min_id`) sont annoncés.
 */
class Notifications
{
    private const NON_ANNULE = "COALESCE(statut, '') NOT LIKE 'annul%'";

    public const SERVICES = ['salle' => 'Salles', 'limousine' => 'Limousine', 'troupe' => 'Troupe', 'photographe' => 'Photographe', 'prestation' => 'Prestation'];

    public const EVENEMENTS_ADMIN = ['contrat' => 'Création de contrat', 'paiement' => 'Paiement', 'reste' => 'Reste non payé le jour J'];

    /**
     * Relances du reste à payer (ancienne application, SMS::autoRelanceCronTest) : jours avant la fête => [modèle, aussi au 2e numéro].
     * Le jour J, l'administration est prévenue (« admin_reste_jour_j », événement « reste »).
     */
    public const RELANCES = [
        40 => ['rappel_reste_doux', false], 31 => ['rappel_reste_doux', false],
        29 => ['rappel_reste', false], 25 => ['rappel_reste', false], 20 => ['rappel_reste', false],
        15 => ['rappel_reste_urgent', true], 12 => ['rappel_reste_urgent', true], 7 => ['rappel_reste_urgent', true], 5 => ['rappel_reste_urgent', true],
        3 => ['rappel_reste_ultime', true],
    ];

    private ?array $admins = null;

    public function __construct(private FileMessages $file, private AccesEspaceClient $acces, private Fetes $fetes, private CloudApi $cloud, private Sms $sms) {}

    /**
     * Ajoute tous les messages qui manquent. $intervalle : pas de nouvelle préparation avant X secondes
     * (ouvrir une page ne refait pas tout le travail). Renvoie le nombre de nouveaux messages, ou -1 si ce n'est pas le moment.
     */
    public function synchroniser(int $intervalle = 0): int
    {
        if ($intervalle > 0 && time() - (int) Parametres::lire('notif_derniere_sync', '0') < $intervalle) {
            return -1;
        }
        // Une seule préparation à la fois (tâche planifiée et page ouvertes en même temps)
        if ((int) DB::scalar("SELECT GET_LOCK('qp_notifications', 0)") !== 1) {
            return -1;
        }
        try {
            $n = DB::transaction(function () {
                Parametres::ecrire('notif_derniere_sync', (string) time());
                $debut = Parametres::lire('notif_debut') ?? now()->format('Y-m-d H:i:s');
                $minPaiement = (int) Parametres::lire('notif_paiement_min_id', '0');

                $n = $this->administration($debut, $minPaiement);
                $n += $this->clients($debut, $minPaiement);
                $n += $this->prestataires($debut);
                $n += $this->fetes->synchroniser();
                $this->file->relireNumeros();

                return $n;
            });
        } finally {
            DB::scalar("SELECT RELEASE_LOCK('qp_notifications')");
        }
        // L'envoi automatique (réseau) se fait hors transaction ; peu à la fois depuis une page, qui ne doit pas attendre
        $max = app()->runningInConsole() ? 100 : 5;
        if (CloudApi::config()) {
            $this->cloud->envoyerEnAttente($max);
        }
        if (Sms::config()) {
            $this->sms->envoyerEnAttente($max);
        }
        FileMessages::masquerMotDePasse();

        return $n;
    }

    /** Comme `synchroniser`, sans jamais bloquer la page qui l'appelle (l'erreur est seulement notée). */
    public function synchroniserSansErreur(int $intervalle = 0): int
    {
        try {
            return $this->synchroniser($intervalle);
        } catch (Throwable $e) {
            report($e);

            return -1;
        }
    }

    // ─────────────────────────────── Outils ───────────────────────────────

    public static function montant(mixed $v): string
    {
        return number_format((float) $v, 3, ',', ' ');
    }

    public static function date(?string $d): string
    {
        return $d ? date('d/m/Y', strtotime($d)) : '--';
    }

    public static function heure(?string $h): string
    {
        $h = substr((string) $h, 0, 5);

        return $h === '' || $h === '00:00' ? '--' : $h;
    }

    public static function nomClient(object|array $c): string
    {
        $c = (object) $c;
        $n = trim(($c->prenom_client ?? '').' '.($c->nom_client ?? ''));

        return $n !== '' ? $n : (trim((string) ($c->noms_maries ?? '')) ?: 'cher client');
    }

    /** Numéro du client pour WhatsApp : son numéro WhatsApp s'il existe, sinon le téléphone 1. */
    public static function telClient(object $c): ?string
    {
        $wa = trim((string) ($c->whatsapp ?? ''));

        return $wa !== '' ? $wa : ($c->telephone ?? null);
    }

    public static function libelleService(object $r): string
    {
        return match ($r->type_service) {
            'salle' => 'Salle '.($r->nom_salle ?? ''),
            'limousine' => 'Limousine',
            'troupe' => 'Troupe musicale',
            'prestation' => 'Prestation artistique',
            'photographe' => 'Photographe',
            default => ucfirst((string) $r->type_service),
        };
    }

    /** Premier paiement enregistré avec la création du contrat (dans les 5 minutes) : déjà dans le message du contrat. */
    private static function estAvanceInitiale(object $p): bool
    {
        return (int) $p->pid === (int) $p->premier_id && strtotime($p->date_paiement) - strtotime($p->date_creation) <= 300;
    }

    private function ligneService(int $id): ?object
    {
        return DB::table('reservations as r')->leftJoin('salles as s', function ($j) {
            $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
        })->where('r.id', $id)->select('r.*', 's.nom as nom_salle')->first();
    }

    /** Contrat principal + totaux de tous ses services non annulés. */
    private function contrat(int $id): ?object
    {
        $c = DB::table('reservations as r')->leftJoin('salles as s', 's.id', '=', 'r.service_id')->where('r.id', $id)->select('r.*', 's.nom as nom_salle')->first();
        if (! $c) {
            return null;
        }
        $t = DB::table('reservations')->where(fn ($q) => $q->where('id', $id)->orWhere('id_contrat_salle', $id))->whereRaw(self::NON_ANNULE)
            ->selectRaw('COALESCE(SUM(prix_total), 0) AS total, COALESCE(SUM(avance), 0) AS avance')->first();
        $c->total_contrat = (float) $t->total;
        $c->avance_contrat = (float) $t->avance;
        $c->reste_contrat = max(0, round($c->total_contrat - $c->avance_contrat, 3));

        return $c;
    }

    /** Variables d'un message client. $service : les chiffres de ce service seulement ; null : ceux du contrat entier. */
    private function varsClient(object $c, ?object $service = null): array
    {
        $nom = self::nomClient($c);
        $v = ['client' => $nom, 'maries' => $c->noms_maries ?: $nom, 'date' => self::date($c->date_reservation), 'service' => self::libelleService($service ?? $c)];
        if ($service) {
            return $v + ['total' => self::montant($service->prix_total), 'avance' => self::montant($service->avance),
                'reste' => self::montant(max(0, (float) $service->prix_total - (float) $service->avance))];
        }

        return $v + ['total' => self::montant($c->total_contrat), 'avance' => self::montant($c->avance_contrat), 'reste' => self::montant($c->reste_contrat)];
    }

    // ─────────────────────────────── Clients ───────────────────────────────

    private function clients(string $debut, int $minPaiement): int
    {
        $n = 0;

        // 1) Nouveau contrat (le contrat principal : salle ou service seul), avec les accès à l'espace client
        $ids = DB::table('reservations')->where('type_contrat', 'contrat')->whereNull('id_contrat_salle')->whereRaw(self::NON_ANNULE)
            ->where('date_creation', '>=', $debut)->where('date_reservation', '>=', today()->toDateString())
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('whatsapp_messages as w')->whereRaw("w.cle = CONCAT('contrat:', reservations.id)"))
            ->pluck('id');
        foreach ($ids as $id) {
            $c = $this->contrat($id);
            if (! $c) {
                continue;
            }
            $vars = $this->varsClient($c, $this->ligneService($id)) + ['acces' => AccesEspaceClient::bloc($this->acces->comptePrincipal(Reservation::findOrFail($id), self::telClient($c)))];
            $msg = $this->file->texte('contrat_nouveau', $vars);
            if ($msg !== null && $this->file->enfiler("contrat:$id", 'contrat_nouveau', $id, self::nomClient($c), "client:$id", self::telClient($c), $msg, "creation:$id")) {
                $n++;
            }
        }

        // 1 bis) Pré-réservation : prix, salle, options, heure et date limite de paiement
        $ids = DB::table('reservations')->where('type_contrat', 'pre_contrat')->whereNull('id_contrat_salle')->whereRaw(self::NON_ANNULE)
            ->where('date_creation', '>=', $debut)->where('date_reservation', '>=', today()->toDateString())
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('whatsapp_messages as w')->whereRaw("w.cle = CONCAT('pre_contrat:', reservations.id)"))
            ->pluck('id');
        foreach ($ids as $id) {
            $c = $this->ligneService($id);
            if (! $c) {
                continue;
            }
            $nom = self::nomClient($c);
            $options = collect(explode(',', (string) $c->options_choisies))->map(fn ($o) => trim($o))->filter()->implode(', ');
            $msg = $this->file->texte('pre_contrat_nouveau', [
                'client' => $nom, 'maries' => $c->noms_maries ?: $nom, 'salle' => trim((string) $c->nom_salle) ?: 'Queen Park',
                'date' => self::date($c->date_reservation), 'heure' => substr((string) $c->heure_debut, 0, 5).' → '.substr((string) $c->heure_fin, 0, 5),
                'options' => $options !== '' ? $options : 'Aucune', 'total' => self::montant($c->prix_total),
                'date_limite' => $c->date_limite ? self::date($c->date_limite) : '—',
            ]);
            if ($msg !== null && $this->file->enfiler("pre_contrat:$id", 'pre_contrat_nouveau', $id, $nom, "client:$id", self::telClient($c), $msg, "creation:$id")) {
                $n++;
            }
        }

        // 2) Paiement reçu (le premier versé avec un contrat principal est déjà dans le message du contrat)
        $paiements = DB::table('paiements as p')->join('reservations as r', 'r.id', '=', 'p.id_reservation')
            ->where('p.id', '>', $minPaiement)->whereRaw("COALESCE(r.statut, '') NOT LIKE 'annul%'")
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('whatsapp_messages as w')->whereRaw("w.cle = CONCAT('paiement:', p.id)"))
            ->selectRaw('p.id AS pid, p.montant, p.date_paiement, r.id AS rid, r.id_contrat_salle, r.date_creation,
                (SELECT MIN(p2.id) FROM paiements p2 WHERE p2.id_reservation = p.id_reservation) AS premier_id')
            ->get();
        foreach ($paiements as $p) {
            $principal = (int) ($p->id_contrat_salle ?: $p->rid);
            if (! $p->id_contrat_salle && self::estAvanceInitiale($p)) {
                continue;
            }
            $c = $this->contrat($principal);
            $service = $this->ligneService((int) $p->rid);
            if (! $c || ! $service) {
                continue;
            }
            $msg = $this->file->texte('paiement_recu', $this->varsClient($c, $service) + ['montant' => self::montant($p->montant)]);
            if ($msg !== null && $this->file->enfiler("paiement:{$p->pid}", 'paiement_recu', $principal, self::nomClient($c), "client:$principal", self::telClient($c), $msg, "paiement:{$p->pid}")) {
                $n++;
            }
        }

        // 3) Relances du reste à payer, aux jours de RELANCES (pas pendant les 3 premiers jours du contrat)
        $jours = array_keys(self::RELANCES);
        $dates = array_map(fn ($j) => today()->addDays($j)->toDateString(), $jours);
        $ids = DB::table('reservations')->where('type_contrat', 'contrat')->whereNull('id_contrat_salle')->whereRaw(self::NON_ANNULE)
            ->where('date_creation', '<=', now()->subDays(3))->whereIn('date_reservation', $dates)->pluck('id');
        foreach ($ids as $id) {
            $c = $this->contrat($id);
            if (! $c || $c->reste_contrat <= 0) {
                continue;
            }
            $j = (int) today()->diffInDays($c->date_reservation, false);
            [$modele, $deuxNumeros] = self::RELANCES[$j] ?? [null, false];
            if ($modele === null || ($msg = $this->file->texte($modele, $this->varsClient($c) + ['jours' => (string) $j])) === null) {
                continue;
            }
            // Même groupe : un numéro donné deux fois ne reçoit qu'un message
            if ($this->file->enfiler("rappel_reste:$id:J$j", $modele, $id, self::nomClient($c), "client:$id", self::telClient($c), $msg, "relance:$id:J$j")) {
                $n++;
            }
            $tel2 = trim((string) ($c->telephone2 ?? ''));
            if ($deuxNumeros && $tel2 !== '' && $this->file->enfiler("rappel_reste:$id:J$j:2", $modele, $id, self::nomClient($c), "client:$id", $tel2, $msg, "relance:$id:J$j")) {
                $n++;
            }
        }

        return $n;
    }

    // ─────────────────────────────── Prestataires ───────────────────────────────

    /** Qui prévenir pour ce service : [[clé contact, nom, téléphone], …] */
    private function contactsReservation(object $r, array $opt, array $idx): array
    {
        $liste = [];
        $ajouter = function (string $type, mixed $nom) use (&$liste, $idx) {
            $k = Contacts::cleNom($nom);
            if ($k !== '' && isset($idx[$type][$k])) {
                $c = $idx[$type][$k];
                $liste["$type:{$c->id}"] = ["$type:{$c->id}", $c->nom, $c->telephone];
            }
        };
        switch ($r->type_service) {
            case 'prestation':
                $avant = count($liste);
                $ajouter('artiste', $opt['artiste'] ?? '');
                if (count($liste) === $avant) {
                    $ajouter('chanteur', $opt['artiste'] ?? ''); // artiste enregistré comme chanteur
                }
                break;
            case 'troupe':
                $ajouter('troupe', $opt['nom_troupe'] ?? '');
                foreach ((array) ($opt['chanteurs'] ?? []) as $ch) {
                    $ajouter('chanteur', $ch);
                }
                break;
            case 'photographe':
                $ajouter('pack', $opt['pack'] ?? '');
                break;
            case 'limousine':
                $ajouter('limousine', $opt['voiture'] ?? '');
                break;
        }

        return array_values($liste);
    }

    /** {presta} : nom de l'artiste / chanteur / troupe, ou « chauffeur », « équipe photo ». */
    private static function salutation(string $cle, string $nom): string
    {
        return match (explode(':', $cle, 2)[0]) {
            'limousine' => 'chauffeur',
            'pack' => 'équipe photo',
            default => $nom,
        };
    }

    /** Détails du service (dans le message, et dans l'empreinte qui repère une modification). */
    private static function details(object $r, array $opt): array
    {
        $sansCoord = fn ($v) => trim(explode('|', html_entity_decode((string) $v, ENT_QUOTES, 'UTF-8'))[0]);
        $lieu = trim((string) ($opt['lieu_evenement'] ?? '')) ?: (string) ($r->salle_principale ?? '');
        $details = match ($r->type_service) {
            'troupe' => '🎶 Musiciens : '.($opt['musiciens'] ?? '-')."\n🎤 Chanteurs : ".(implode(', ', (array) ($opt['chanteurs'] ?? [])) ?: '-'),
            'prestation' => '🎤 Artiste : '.($opt['artiste'] ?? '-'),
            'photographe' => '📸 Pack : '.($opt['pack'] ?? '-'),
            'limousine' => '🚗 '.($opt['voiture'] ?? 'Limousine')."\n🗺️ Trajet : ".(implode(' → ', array_filter(array_map($sansCoord, (array) ($opt['destinations'] ?? [])))) ?: '-')
                ."\n🏁 Arrivée : ".($sansCoord($opt['arrivee'] ?? '') ?: '-')
                .(! empty($opt['a_retour']) ? "\n↩️ Retour : ".($sansCoord($opt['lieu_retour'] ?? '') ?: 'oui') : ''),
            default => '',
        };

        return ['lieu' => $lieu !== '' ? $lieu : '--', 'details' => $details];
    }

    private function prestataires(string $debut): int
    {
        $n = 0;
        $idx = Contacts::index();
        $demain = today()->addDay()->toDateString();
        $aujourdhui = today()->toDateString();

        $reservations = DB::table('reservations as r')
            ->leftJoin('reservations as m', 'm.id', '=', 'r.id_contrat_salle')
            ->leftJoin('salles as s', 's.id', '=', 'm.service_id')
            ->whereIn('r.type_service', ['prestation', 'troupe', 'photographe', 'limousine'])->where('r.date_reservation', '>=', $aujourdhui)
            ->selectRaw("r.*, COALESCE(NULLIF(r.noms_maries, ''), m.noms_maries) AS maries_principal, s.nom AS salle_principale")->get();
        $etats = DB::table('whatsapp_presta_etat')->whereIn('id_reservation', $reservations->pluck('id'))->get()->groupBy('id_reservation');
        $noterEtat = fn (int $id, string $ck, string $empreinte, bool $annule) => DB::table('whatsapp_presta_etat')
            ->upsert([['id_reservation' => $id, 'contact' => $ck, 'empreinte' => $empreinte, 'annule' => $annule]], ['id_reservation', 'contact'], ['empreinte', 'annule']);

        foreach ($reservations as $r) {
            $id = (int) $r->id;
            $opt = json_decode((string) $r->options_choisies, true) ?: [];
            $annule = str_starts_with(mb_strtolower((string) $r->statut), 'annul');
            $infos = self::details($r, $opt);
            $empreinte = md5(implode('|', [$r->date_reservation, $r->heure_debut, $r->heure_fin, $infos['lieu'], $infos['details'], $r->maries_principal]));
            $etatsResa = ($etats[$id] ?? collect())->keyBy('contact');

            $base = [
                'date' => self::date($r->date_reservation),
                'heure' => self::heure($r->heure_debut),
                'maries' => $r->maries_principal ?: (trim($r->prenom_client.' '.$r->nom_client) ?: '--'),
                'lieu' => $infos['lieu'],
                // Chauffeur : chaque point avec son lien Maps (l'empreinte, elle, reste sans les liens)
                'details' => $r->type_service === 'limousine' ? '🚗 '.($opt['voiture'] ?? 'Limousine')."\n\n".$this->trajet($opt) : $infos['details'],
            ];
            $nouveau = strtotime((string) $r->date_creation) >= strtotime($debut);

            $actuels = [];
            foreach ($this->contactsReservation($r, $opt, $idx) as [$ck, $nom, $tel]) {
                $actuels[$ck] = true;
                $vars = $base + ['presta' => self::salutation($ck, $nom)];
                $e = $etatsResa[$ck] ?? null;

                if ($annule) {
                    if ($e && ! $e->annule) {
                        $msg = $this->file->texte('presta_annul', $vars);
                        if ($msg !== null && $this->file->enfiler("presta_annul:$id:$ck", 'presta_annul', $id, $nom, $ck, $tel, $msg)) {
                            $n++;
                        }
                        $noterEtat($id, $ck, $e->empreinte, true);
                    }

                    continue;
                }

                if (! $e) {
                    // Nouveau : seulement pour ce qui est créé après la mise en route (l'ancien est noté sans message)
                    if ($nouveau) {
                        $msg = $this->file->texte('presta_nouveau', $vars);
                        if ($msg !== null && $this->file->enfiler("presta_new:$id:$ck", 'presta_nouveau', $id, $nom, $ck, $tel, $msg, "creation:$id")) {
                            $n++;
                        }
                    }
                    $noterEtat($id, $ck, $empreinte, false);
                } elseif ($e->annule) {
                    // Réservation annulée qui revient (reprogrammation)
                    $msg = $this->file->texte('presta_nouveau', $vars);
                    if ($msg !== null && $this->file->enfiler("presta_reprise:$id:$ck:$empreinte", 'presta_nouveau', $id, $nom, $ck, $tel, $msg)) {
                        $n++;
                    }
                    $noterEtat($id, $ck, $empreinte, false);
                } elseif ($e->empreinte !== $empreinte) {
                    $msg = $this->file->texte('presta_modif', $vars);
                    if ($msg !== null && $this->file->enfiler("presta_modif:$id:$ck:$empreinte", 'presta_modif', $id, $nom, $ck, $tel, $msg)) {
                        $n++;
                    }
                    $noterEtat($id, $ck, $empreinte, false);
                }

                // Le jour même : le trajet du chauffeur avec les liens Maps
                if ($r->type_service === 'limousine' && $r->date_reservation === $aujourdhui && $this->messageJourChauffeur($r, $opt, $vars, $ck, $nom, $tel)) {
                    $n++;
                }
                if ($r->date_reservation === $demain) {
                    $msg = $this->file->texte('presta_rappel', $vars);
                    if ($msg !== null && $this->file->enfiler("presta_j1:$id:$ck:{$r->date_reservation}", 'presta_rappel', $id, $nom, $ck, $tel, $msg)) {
                        $n++;
                    }
                }
            }

            // Prestataire retiré de la réservation (ex. chanteur changé) : message d'annulation pour lui
            foreach ($etatsResa as $ck => $e) {
                if (isset($actuels[$ck]) || $e->annule) {
                    continue;
                }
                [$type, $cid] = array_pad(explode(':', $ck, 2), 2, '');
                $c = collect($idx[$type] ?? [])->first(fn ($cand) => (string) $cand->id === $cid);
                if ($c) {
                    $msg = $this->file->texte('presta_annul', $base + ['presta' => self::salutation($ck, $c->nom)]);
                    if ($msg !== null && $this->file->enfiler("presta_retire:$id:$ck:{$e->empreinte}", 'presta_annul', $id, $c->nom, $ck, $c->telephone, $msg)) {
                        $n++;
                    }
                }
                $noterEtat($id, $ck, $e->empreinte, true);
            }
        }

        return $n;
    }

    /** {trajet} du chauffeur : chaque point avec son lien Google Maps. */
    public function trajet(array $opt): string
    {
        $point = function ($v) {
            [$nom, $coords] = array_pad(explode('|', (string) $v, 2), 2, '');
            for ($i = 0; $i < 3 && str_contains($nom, '&'); $i++) {
                $nom = html_entity_decode($nom, ENT_QUOTES, 'UTF-8');
            }
            $ok = preg_match('/^\s*-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?\s*$/', $coords);

            return ['nom' => trim($nom), 'lien' => $ok ? 'https://www.google.com/maps?q='.preg_replace('/\s+/', '', $coords) : ''];
        };
        $l = [];
        foreach (array_values((array) ($opt['destinations'] ?? [])) as $i => $v) {
            $p = $point($v);
            $l[] = '📍 Point '.($i + 1).' : '.$p['nom'].($p['lien'] !== '' ? "\n".$p['lien'] : '');
        }
        $a = $point($opt['arrivee'] ?? '');
        $salles = DB::table('salles')->pluck('nom')->map(fn ($s) => mb_strtolower(trim((string) $s)))->all();
        $nomArrivee = mb_strtolower($a['nom']);
        $lienArrivee = $nomArrivee === '' || in_array($nomArrivee, $salles, true) || str_contains($nomArrivee, 'queen park') ? config('queenpark.limousine.lien_queen_park') : $a['lien'];
        $l[] = '🏁 Arrivée : '.($a['nom'] !== '' ? $a['nom'] : 'Queen Park').($lienArrivee ? "\n".$lienArrivee : '');
        if (! empty($opt['a_retour'])) {
            $retour = $point($opt['lieu_retour'] ?? '');
            $l[] = '↩️ Retour : '.($retour['nom'] !== '' ? $retour['nom'] : 'oui').($retour['lien'] !== '' ? "\n".$retour['lien'] : '');
        }

        return implode("\n\n", $l);
    }

    /** Message du jour au chauffeur. Un point changé le jour même : nouveau message, l'ancien pas encore envoyé disparaît. */
    private function messageJourChauffeur(object $r, array $opt, array $vars, string $ck, string $nom, mixed $tel): bool
    {
        $trajet = $this->trajet($opt);
        $msg = $this->file->texte('limo_jour', $vars + ['trajet' => $trajet]);
        if ($msg === null) {
            return false;
        }
        $cle = "limo_jour:{$r->id}:$ck:{$r->date_reservation}:".md5($trajet.$vars['heure']);
        if (! $this->file->enfiler($cle, 'limo_jour', (int) $r->id, $nom, $ck, $tel, $msg)) {
            return false;
        }
        DB::table('whatsapp_messages')->where('id_reservation', $r->id)->where('type', 'limo_jour')->where('source', $ck)->where('cle', '<>', $cle)
            ->whereIn('statut', ['en_attente', 'numero_invalide', 'erreur'])->delete();

        return true;
    }

    // ─────────────────────────────── Administration ───────────────────────────────

    /** Les personnes de l'administration qui reçoivent ce service et cette opération. */
    private function admins(string $service, string $evenement): array
    {
        $this->admins ??= DB::table('whatsapp_admins')->where('actif', 1)->get()->all();

        return array_values(array_filter($this->admins, fn ($a) => in_array($service, explode(',', (string) $a->services), true)
            && in_array($evenement, explode(',', (string) $a->evenements), true)));
    }

    private static function varsAdmin(object $r): array
    {
        $client = trim($r->prenom_client.' '.$r->nom_client) ?: '--';

        return [
            'service' => self::libelleService($r).($r->id_contrat_salle ? ' (contrat N° '.(int) ($r->numero_salle ?? $r->id_contrat_salle).')' : ' (N° '.($r->numero ?: $r->id).')'),
            'date' => self::date($r->date_reservation),
            'client' => $client,
            'maries' => ($r->maries_principal ?? '') ?: ($r->noms_maries ?: $client),
            'total' => self::montant($r->prix_total),
            'avance' => self::montant($r->avance),
            'reste' => self::montant($r->reste),
        ];
    }

    /** Ids (réservation ou paiement) qui ont déjà un message « {type}:{id}:{admin} ». */
    private static function dejaEnFile(string $type): array
    {
        return DB::table('whatsapp_messages')->where('cle', 'like', str_replace('_', '\_', $type).':%')
            ->selectRaw("DISTINCT CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(cle, ':', 2), ':', -1) AS UNSIGNED) AS id")->pluck('id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    private function administration(string $debut, int $minPaiement): int
    {
        $n = 0;
        $requete = fn () => DB::table('reservations as r')
            ->leftJoin('salles as s', function ($j) {
                $j->on('s.id', '=', 'r.service_id')->where('r.type_service', 'salle');
            })
            ->leftJoin('reservations as m', 'm.id', '=', 'r.id_contrat_salle')
            ->leftJoin('salles as s2', 's2.id', '=', 'm.service_id');
        $colonnes = "r.*, COALESCE(s.nom, s2.nom) AS nom_salle, COALESCE(NULLIF(r.noms_maries, ''), m.noms_maries) AS maries_principal, m.numero AS numero_salle";

        // 1) Chaque contrat / service nouveau
        $dejaContrat = self::dejaEnFile('admin_contrat');
        $dejaPaiement = self::dejaEnFile('admin_paiement');
        $nouveaux = $requete()->where(fn ($q) => $q->whereNull('r.type_contrat')->orWhere('r.type_contrat', 'contrat'))
            ->whereRaw("COALESCE(r.statut, '') NOT LIKE 'annul%'")->where('r.date_creation', '>=', $debut)->selectRaw($colonnes)->get();
        foreach ($nouveaux as $r) {
            if (isset($dejaContrat[(int) $r->id]) || ! ($admins = $this->admins((string) $r->type_service, 'contrat'))) {
                continue;
            }
            $vars = self::varsAdmin($r) + ['par' => $r->ajoute_par ?: '--', 'date_operation' => date('d/m/Y H:i', strtotime($r->date_creation))];
            foreach ($admins as $a) {
                $msg = $this->file->texte('admin_contrat', $vars + ['admin' => $a->nom]);
                if ($msg !== null && $this->file->enfiler("admin_contrat:{$r->id}:{$a->id}", 'admin_contrat', (int) $r->id, $a->nom, "admin:{$a->id}", $a->telephone, $msg, "creation:{$r->id}")) {
                    $n++;
                }
            }
        }

        // 2) Chaque paiement (le premier, versé à la création, seulement pour qui ne reçoit pas « nouveau contrat »)
        $paiements = $requete()->join('paiements as p', 'p.id_reservation', '=', 'r.id')->where('p.id', '>', $minPaiement)
            ->selectRaw("p.id AS pid, p.montant, p.recu_par, p.date_paiement, $colonnes,
                (SELECT MIN(p2.id) FROM paiements p2 WHERE p2.id_reservation = p.id_reservation) AS premier_id")->get();
        foreach ($paiements as $r) {
            if (isset($dejaPaiement[(int) $r->pid]) || ! ($admins = $this->admins((string) $r->type_service, 'paiement'))) {
                continue;
            }
            $initiale = self::estAvanceInitiale($r);
            if ($initiale) {
                $avecContrat = array_column($this->admins((string) $r->type_service, 'contrat'), 'id');
                $admins = array_values(array_filter($admins, fn ($a) => ! in_array($a->id, $avecContrat)));
                if (! $admins) {
                    continue;
                }
            }
            $vars = self::varsAdmin($r) + ['montant' => self::montant($r->montant), 'par' => $r->recu_par ?: '--', 'date_operation' => date('d/m/Y H:i', strtotime($r->date_paiement))];
            foreach ($admins as $a) {
                $msg = $this->file->texte('admin_paiement', $vars + ['admin' => $a->nom]);
                // Le premier paiement fait partie de la création : un seul message pour un même numéro
                $groupe = $initiale ? "creation:{$r->id}" : "paiement:{$r->pid}";
                if ($msg !== null && $this->file->enfiler("admin_paiement:{$r->pid}:{$a->id}", 'admin_paiement', (int) $r->id, $a->nom, "admin:{$a->id}", $a->telephone, $msg, $groupe)) {
                    $n++;
                }
            }
        }

        // 3) Le jour de la fête, le reste n'est toujours pas payé : alerte
        $ids = DB::table('reservations')->where('type_contrat', 'contrat')->whereNull('id_contrat_salle')->whereRaw(self::NON_ANNULE)
            ->where('date_reservation', today()->toDateString())->pluck('id');
        foreach ($ids as $id) {
            $c = $this->contrat($id);
            if (! $c || $c->reste_contrat <= 0 || ! ($admins = $this->admins((string) $c->type_service, 'reste'))) {
                continue;
            }
            foreach ($admins as $a) {
                $msg = $this->file->texte('admin_reste_jour_j', $this->varsClient($c) + ['admin' => $a->nom]);
                if ($msg !== null && $this->file->enfiler("admin_reste:$id:{$a->id}", 'admin_reste_jour_j', $id, $a->nom, "admin:{$a->id}", $a->telephone, $msg)) {
                    $n++;
                }
            }
        }

        return $n;
    }
}
