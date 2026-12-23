<?php

namespace App\Services\Reprise;

use App\Services\WhatsApp\AccesEspaceClient;
use App\Support\Chanteurs;
use App\Support\NomsMaries;
use App\Support\Tunisie;
use Closure;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * 📦 Reprise des données de l'ancienne application QueenOnline (base « quee_QueenDB »).
 *
 * Suit le mapping validé (page « Mapping import QueenOnline ») :
 *  1. efface les réservations, les paiements et tout ce qui dépend d'une réservation
 *     (factures, impressions, historique, entrées, satisfaction, messages clients…) ;
 *     les prospects, e-mails, SMS et WhatsApp déjà envoyés restent, sans lien ;
 *     comptes, personnel, salles, artistes, réglages et clients existants sont gardés ;
 *  2. importe clients, personnel (fiches sans compte), réservations de salle et services liés,
 *     paiements (libellés, remboursements), notes, satisfaction, entrées et retours,
 *     affectations des serveurs, relances et SMS ;
 *  3. crée les codes de l'espace client et bloque les WhatsApp pour ce qui vient d'être importé.
 *
 * Tout se fait dans une transaction : une erreur annule tout. En essai, la transaction est annulée à la fin.
 */
final class ImportAncienneBase
{
    public const NON_NOTE = 'Non noté (ancienne app)';

    public const AUTEUR = 'Ancienne application';

    /** Tables liées à une réservation qu'on garde (le lien est seulement retiré). */
    private const GARDER_SANS_LIEN = ['prospects', 'emails_envoyes', 'sms_messages', 'whatsapp_messages'];

    private const SOURCES = [
        'amis' => "Par des amis ou connaissance de l'équipe", 'evenement' => "Lors d'un événement",
        'passager' => 'Passager', 'reseaux' => 'Réseaux sociaux', 'internet' => 'Réseaux sociaux',
    ];

    private const SERVICES = [
        'limousine' => ['table' => 'tbl_reservation_voiture', 'id' => 'reservationvid', 'paie' => 'tbl_paiement_voiture', 'lien' => 'reservationvid', 'label' => 'Limousine'],
        'troupe' => ['table' => 'tbl_reservation_troupe', 'id' => 'reservationtid', 'paie' => 'tbl_paiement_troupe', 'lien' => 'reservationtroupeid', 'label' => 'Troupe Musicale'],
        'photographe' => ['table' => 'tbl_reservation_photographe', 'id' => 'reservationpid', 'paie' => 'tbl_paiement_photographe', 'lien' => 'reservationpid', 'label' => 'Photographe'],
        'prestation' => ['table' => 'tbl_reservation_prestation', 'id' => 'prestationid', 'paie' => 'tbl_paiement_prestation', 'lien' => 'reservationpresid', 'label' => 'Prestation'],
    ];

    /** Critères de l'évaluation de l'équipe (tbl_satisfaction), notés de 1 à 5. */
    private const CRITERES = [
        'salle' => 'Salle', 'service' => 'Service', 'proprete' => 'Propreté', 'lumiere' => 'Lumière', 'decoration' => 'Décoration',
        'photographe' => 'Photographe', 'musicale' => 'Musique', 'voiture' => 'Voiture', 'entre' => 'Entrée', 'sortie' => 'Sortie',
    ];

    private ConnectionInterface $old;

    private ConnectionInterface $new;

    /** @var array<string, int|string> */
    private array $r = [];

    private ?Closure $dechiffreur = null;

    private int $nonLus = 0;

    /** @var array<int, array<string, mixed>> userId → personne */
    private array $personnes = [];

    /** @var array<int, int> userId → serveurs.id */
    private array $personnel = [];

    /** @var array<int, int> ancien reservationID → nouvel id */
    private array $mapSalle = [];

    /** @var array<string, mixed> données lues en clair (--clair) */
    private array $clair = [];

    /** @var list<array{0: string, 1: int|float|string, 2: int|float|string}> contrôle, ancienne base, nouvelle base */
    private array $comparaison = [];

    private bool $essai = false;

    public function __construct(string $connexionSource, ?string $fichierCle = null, ?string $fichierClair = null)
    {
        $this->old = DB::connection($connexionSource);
        $this->new = DB::connection();
        if ($fichierCle !== null && is_file($fichierCle)) {
            $f = require $fichierCle;
            if (! is_callable($f)) {
                throw new RuntimeException('Le fichier de clé doit retourner une fonction(string $chiffre): ?string.');
            }
            $this->dechiffreur = Closure::fromCallable($f);
        }
        if ($fichierClair !== null) {
            $j = json_decode((string) @file_get_contents($fichierClair), true);
            if (! is_array($j) || ! isset($j['clients'])) {
                throw new RuntimeException('Fichier --clair illisible : '.$fichierClair);
            }
            $this->clair = $j;
        }
    }

    /** @return array<string, int|string> compte rendu */
    public function executer(bool $essai = false): array
    {
        $this->essai = $essai;
        $debut = microtime(true);
        foreach (['tbl_users', 'tbl_salle', 'tbl_reservation', 'tbl_contrat', 'tbl_paiement'] as $t) {
            if (! $this->aTable($t)) {
                throw new RuntimeException("La base source n'a pas la table $t : est-ce bien l'ancienne base QueenOnline ?");
            }
        }
        $this->r['clé de déchiffrement'] = $this->dechiffreur ? 'oui' : 'non';

        $this->new->beginTransaction();
        try {
            $this->vider();
            $salles = $this->salles();
            $this->lirePersonnes();
            $this->clients();
            $this->personnel();
            $this->reservationsSalle($salles);
            $this->servicesLies();
            $this->completer();
            $this->satisfaction();
            $this->entrees();
            $this->affectations();
            $this->relances();
            $this->sms();
            $this->finir();
            $this->comparer();
            $essai ? $this->new->rollBack() : $this->new->commit();
        } catch (Throwable $e) {
            if ($this->new->transactionLevel() > 0) {
                $this->new->rollBack();
            }
            throw $e;
        }

        $this->r['champs chiffrés non lus'] = $this->nonLus;
        $this->r['durée (s)'] = (string) round(microtime(true) - $debut, 1);

        return $this->r;
    }

    // ===== 1. Effacer les réservations et ce qui en dépend =====
    private function vider(): void
    {
        $tables = $this->new->select("SELECT TABLE_NAME t, IS_NULLABLE n FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'id_reservation' AND TABLE_NAME <> 'reservations' ORDER BY TABLE_NAME");
        $this->new->statement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $x) {
                $q = $this->new->table($x->t)->whereNotNull('id_reservation');
                if (in_array($x->t, self::GARDER_SANS_LIEN, true) && $x->n === 'YES') {
                    if (in_array($x->t, ['sms_messages', 'whatsapp_messages'], true)) {
                        // pas encore partis : ils ne doivent plus partir
                        $this->new->table($x->t)->whereNotNull('id_reservation')->whereIn('statut', ['en_attente', 'erreur'])->delete();
                    }
                    $n = (clone $q)->update(['id_reservation' => null]);
                    $n && $this->r["délié $x->t"] = $n;
                } else {
                    $n = $q->delete();
                    $n && $this->r["supprimé $x->t"] = $n;
                }
            }
            $this->r['supprimé reservations'] = $this->new->table('reservations')->delete();
        } finally {
            $this->new->statement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    // ===== 2. Salles =====
    /** @return array<int, array{0: ?int, 1: bool}> ancien salleID → [nouvel id, terrasse ?] */
    private function salles(): array
    {
        $existantes = [];
        foreach ($this->new->table('salles')->get(['id', 'nom']) as $s) {
            $existantes[self::cleNom($s->nom)] = (int) $s->id;
        }
        $trouver = function (string $nom) use (&$existantes): ?int {
            $k = self::cleNom($nom);
            foreach ($existantes as $cle => $id) {
                if ($cle === $k || levenshtein($cle, $k) <= 2) {
                    return $id;
                }
            }

            return null;
        };
        if ($trouver('Laylina') === null) {
            $existantes['laylina'] = (int) $this->new->table('salles')->insertGetId(['nom' => 'Laylina', 'active' => 0]);
            $this->r['salle ajoutée'] = 'Laylina (fermée)';
        }
        $de = [];
        $inconnues = [];
        foreach ($this->lignes('tbl_salle') as $s) {
            $nom = trim((string) preg_replace('/\s+/', ' ', (string) $s['nom']));
            $terrasse = stripos($nom, 'terrasse') === 0;
            $id = $trouver($terrasse ? trim(substr($nom, 8)) : $nom);
            $de[(int) $s['salleid']] = [$id, $terrasse];
            $id === null && $inconnues[] = $nom;
        }
        $inconnues && $this->r['salles non reconnues'] = implode(', ', $inconnues);

        return $de;
    }

    // ===== 3. Personnes (clients et personnel) =====
    private function lirePersonnes(): void
    {
        foreach ($this->lignes('tbl_users') as $u) {
            $nom = $this->dechiffrer($u['nom'] ?? null);
            $prenom = $this->dechiffrer($u['prenom'] ?? null);
            $complet = $this->dechiffrer($u['name'] ?? null);
            $email = $this->dechiffrer($u['email'] ?? null);
            if ($nom === null && $prenom === null && $complet !== null) {
                $parts = preg_split('/\s+/', $complet, 2) ?: [$complet];
                $prenom = $parts[0];
                $nom = $parts[1] ?? '';
            }
            $ville = $this->dechiffrer($u['ville'] ?? null);
            // adresse telle que la 1re version de l'import l'avait recopiée (sert à la correction)
            $brute = trim(implode(' ', array_filter([
                ($u['n'] ?? null) ? (string) $u['n'] : '', $this->dechiffrer($u['rue'] ?? null), $ville,
                ($u['codepostal'] ?? null) ? (string) $u['codepostal'] : '',
            ])));
            $sep = Tunisie::separerAdresse($brute);
            $this->personnes[(int) $u['userid']] = [
                'role' => (int) ($u['roleid'] ?? 0),
                'nom' => $nom, 'prenom' => $prenom,
                'affiche' => trim(($prenom ?? '').' '.($nom ?? '')) ?: ($complet ?? ($email ? strtok($email, '@') : null)),
                'tel' => self::tel($u['mobile'] ?? null), 'tel2' => self::tel($u['mobile2'] ?? null),
                'cin' => self::limite($this->dechiffrer($u['cin'] ?? null), 20), 'date_cin' => self::date($u['datecin'] ?? null),
                // la « Ville » de l'ancienne application est le gouvernorat : il va dans la wilaya, pas dans l'adresse
                'adresse' => $sep['adresse'], 'adresse_brute' => $brute !== '' ? $brute : null,
                'wilaya' => Tunisie::separerAdresse($ville)['wilaya'] ?? $sep['wilaya'],
                'source' => self::SOURCES[mb_strtolower(trim((string) ($u['source'] ?? '')))] ?? null,
                'cree' => self::date($u['createddtm'] ?? null),
                'email' => $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) ? self::limite($email, 150) : null,
                'naissance' => self::date($u['birthday'] ?? null),
                'sexe' => self::limite($this->dechiffrer($u['sexe'] ?? null), 10),
                'matricule' => self::limite($this->dechiffrer($u['matricule'] ?? null), 50),
                'raison' => self::limite($this->dechiffrer($u['raisonsocial'] ?? null), 150),
                'supprime' => (int) ($u['isdeleted'] ?? 0) === 1,
                'avatar' => $u['avatar'] ?? null,
            ];
        }
        // Relevé lisible fait dans l'ancienne application (--clair) : remplace les champs chiffrés
        if ($this->clair) {
            $n = 0;
            foreach ($this->clair['clients'] as $c) {
                $id = (int) ($c['code'] ?? 0);
                if (! isset($this->personnes[$id])) {
                    continue;
                }
                $mob = array_values(array_filter(array_map([self::class, 'tel'], (array) ($c['mobiles'] ?? []))));
                $p = &$this->personnes[$id];
                $p['nom'] = self::limite(trim((string) preg_replace('/\s+/u', ' ', (string) $c['nom'])), 100) ?: null;
                $p['prenom'] = '';
                $p['affiche'] = trim((string) $c['nom']) ?: $p['affiche'];
                $p['cin'] = self::limite(trim((string) ($c['cin'] ?? '')), 20) ?: null;
                $p['tel'] = $mob[0] ?? null;
                $p['tel2'] = $mob[1] ?? null;
                $p['adresse_brute'] = trim((string) ($c['adresse'] ?? '')) ?: null;
                $sep = Tunisie::separerAdresse($p['adresse_brute']);
                $p['adresse'] = $sep['adresse'];
                $p['wilaya'] = Tunisie::separerAdresse($c['ville'] ?? $c['wilaya'] ?? null)['wilaya'] ?? $sep['wilaya'] ?? $p['wilaya'];
                unset($p);
                $n++;
            }
            $this->r['clients lus en clair'] = $n;
            foreach ($this->clair['personnel'] ?? [] as $id => $nom) {
                if (isset($this->personnes[(int) $id]) && trim((string) $nom) !== '') {
                    $this->personnes[(int) $id]['affiche'] = trim((string) $nom);
                }
            }
        }
    }

    private function clients(): void
    {
        $parCin = $parTel = [];
        foreach ($this->new->table('clients')->get(['id', 'cin', 'telephone']) as $c) {
            $c->cin && $parCin[mb_strtolower(trim($c->cin))] = (int) $c->id;
            $c->telephone && $parTel[(string) $c->telephone] = (int) $c->id;
        }
        $nouveaux = $existants = 0;
        foreach ($this->personnes as $id => $p) {
            if ($p['role'] !== 4) {
                continue;
            }
            $plus = ['email' => $p['email'], 'date_naissance' => $p['naissance'], 'sexe' => $p['sexe'],
                'matricule_fiscal' => $p['matricule'], 'raison_sociale' => $p['raison']];
            $deja = ($p['cin'] ? $parCin[mb_strtolower($p['cin'])] ?? null : null) ?? ($p['tel'] ? $parTel[$p['tel']] ?? null : null);
            if ($deja) {
                // client déjà là : on complète seulement ce qui manque
                $c = (array) $this->new->table('clients')->find($deja);
                $maj = array_filter($plus, fn ($v, $k) => $v !== null && ($c[$k] ?? null) === null, ARRAY_FILTER_USE_BOTH);
                $maj && $this->new->table('clients')->where('id', $deja)->update($maj);
                $existants++;

                continue;
            }
            $nouveau = $this->new->table('clients')->insertGetId([
                'cin' => $p['cin'], 'date_delivrance' => $p['date_cin'],
                'nom' => self::limite($p['nom'] ?? 'Client', 100), 'prenom' => self::limite($p['prenom'] ?? ($p['nom'] !== null ? '' : 'ancien #'.$id), 100),
                'telephone' => $p['tel'] ?? '', 'telephone2' => $p['tel2'], 'adresse' => $p['adresse'],
                'date_ajout' => $p['cree'] ?? now(),
            ] + $plus);
            $p['cin'] && $parCin[mb_strtolower($p['cin'])] = $nouveau;
            $p['tel'] && $parTel[$p['tel']] = $nouveau;
            $nouveaux++;
        }
        $this->r['clients ajoutés'] = $nouveaux;
        $this->r['clients déjà présents (complétés)'] = $existants;
    }

    /** Personnel de l'ancienne application → fiches (sans compte), rapprochées par nom des fiches existantes. */
    private function personnel(): void
    {
        $affectes = [];
        if ($this->aTable('tbl_service_affectation')) {
            foreach ($this->lignes('tbl_service_affectation') as $a) {
                $affectes[(int) $a['userid']] = true;
            }
        }
        $fiches = [];
        foreach ($this->new->table('serveurs')->get(['id', 'nom']) as $s) {
            $fiches[self::cleNom($s->nom)] = (int) $s->id;
        }
        $crees = $relies = $photos = 0;
        foreach ($this->personnes as $id => $p) {
            if ($p['role'] === 4 || ($p['supprime'] && ! isset($affectes[$id])) || ! $p['affiche']) {
                continue;
            }
            $nom = self::limite($p['affiche'], 255);
            if ($existante = $fiches[self::cleNom($nom)] ?? null) {
                $this->personnel[$id] = $existante;
                $f = (array) $this->new->table('serveurs')->find($existante);
                $poste = $p['role'] === 9 ? 'serveur' : ($p['role'] === 2 ? 'manager' : null);
                $maj = array_filter(['telephone' => $p['tel'], 'cin' => $p['cin'], 'poste' => $poste], fn ($v, $k) => $v !== null && array_key_exists($k, $f) && in_array($f[$k], [null, ''], true), ARRAY_FILTER_USE_BOTH);
                $maj && $this->new->table('serveurs')->where('id', $existante)->update($maj);
                $relies++;

                continue;
            }
            $serveur = $p['role'] === 9;
            $photo = $this->photo($p['avatar'], 'ancien-'.$id);
            $photo && $photos++;
            $ligne = ['nom' => $nom, 'photo' => $photo ?? 'default.png', 'date_ajout' => $p['cree'] ?? now(),
                'type_employe' => $serveur ? 'serveur' : 'personnel', 'poste' => $serveur ? 'serveur' : ($p['role'] === 2 ? 'manager' : null)];
            foreach (['telephone' => $p['tel'], 'cin' => $p['cin']] as $k => $v) {
                $this->aColonne('serveurs', $k) && $ligne[$k] = $v;
            }
            $this->personnel[$id] = $fiches[self::cleNom($nom)] = (int) $this->new->table('serveurs')->insertGetId($ligne);
            $crees++;
        }
        $this->r['personnel : fiches créées'] = $crees;
        $this->r['personnel : déjà présent'] = $relies;
        $this->r['personnel : photos reprises'] = $photos;
    }

    // ===== 4. Réservations de salle, paiements, notes =====
    /** @param array<int, array{0: ?int, 1: bool}> $salles */
    private function reservationsSalle(array $salles): void
    {
        $contrats = [];
        // trié par n° : s'il y a plusieurs contrats (fête reportée), le plus récent est gardé
        foreach ($this->lignes('tbl_contrat', 'contratid') as $c) {
            $contrats[(int) $c['reservationid']] = $c;
        }
        $libre = (int) $this->old->table('tbl_contrat')->max('contratID');
        $paiements = $this->lignes('tbl_paiement', 'paiementid');
        $payes = self::sommes($paiements, 'reservationid');

        $compte = ['contrats' => 0, 'pré-réservations' => 0, 'annulés' => 0, 'sans salle connue' => 0];
        foreach ($this->lignes('tbl_reservation', 'reservationid') as $o) {
            $ancien = (int) $o['reservationid'];
            [$salle, $terrasse] = $salles[(int) ($o['salleid'] ?? 0)] ?? [null, false];
            $salle === null && $compte['sans salle connue']++;
            $contrat = $contrats[$ancien] ?? null;
            $id = $contrat ? (int) $contrat['contratid'] : ++$libre;
            // 2018-2020 : pas encore de contrat dans l'ancienne application, mais des fêtes faites. Seul le statut 2 est une pré-réservation.
            $typeContrat = ((int) $o['statut'] === 2 && ! $contrat) ? 'pre_contrat' : 'contrat';
            $statut = (int) $o['statut'] === 3 ? 'annule' : 'valide';
            $prix = max(0, (float) $o['prix']);
            $paye = max(0, $payes[$ancien] ?? 0.0);
            $options = array_filter([($o['cuisine'] ?? 0) ? 'Cuisine' : null, ($o['tablecm'] ?? 0) ? 'Table Contrat de Mariage' : null,
                ($o['gateau'] ?? 0) ? 'Gâteau' : null, $terrasse ? 'Terrasse' : null]);
            $hd = ($o['heuredebut'] ?? null) ?: '21:00:00';
            $hf = ($o['heurefin'] ?? null) ?: '23:59:00';
            $hf <= $hd && $hf = '23:59:00'; // soirée qui finit après minuit
            $note = $this->dechiffrer($o['noteadmin'] ?? null);
            $client = $this->client((int) ($o['clientid'] ?? 0));
            $titre = $this->titreClair($ancien) ?? $this->dechiffrer($o['titre'] ?? null);
            if ($client['nom_client'] === null && $client['prenom_client'] === null) {
                // client supprimé dans l'ancienne application : on garde le nom des mariés
                $client['prenom_client'] = self::limite($titre, 100) ?? 'Client ancien #'.(int) ($o['clientid'] ?? 0);
            }
            $this->new->table('reservations')->insert($client + [
                'id' => $id, 'id_contrat_salle' => null, 'type_service' => 'salle', 'service_id' => $salle,
                'date_reservation' => $o['datedebut'], 'heure_debut' => $hd, 'heure_fin' => $hf,
                'type_evenement' => self::evenement($this->dechiffrer($o['type'] ?? null)), 'nombre_invites' => (int) ($o['nbplace'] ?? 0) ?: null,
                'noms_maries' => self::limite(NomsMaries::normaliser($titre), 150), 'options_choisies' => $options ? implode(', ', $options) : null,
                'prix_total' => $prix, 'avance' => $paye, 'reste' => max(0, $prix - $paye), 'type_contrat' => $typeContrat,
                'date_creation' => self::date($contrat['createddate'] ?? null) ?? self::date($o['createddtm'] ?? null) ?? $o['datedebut'].' 00:00:00',
                'statut' => $statut, 'source_client' => $this->personnes[(int) ($o['clientid'] ?? 0)]['source'] ?? null,
                'date_limite' => $typeContrat === 'pre_contrat' ? self::date($o['demandeecheance'] ?? null) : null,
                // sans contrat : l'auteur de la réservation, sinon (plus bas) celui qui a reçu la 1re avance
                'ajoute_par' => self::limite($contrat ? $this->qui($contrat['createdby'] ?? 0)
                    : (($o['createdby'] ?? 0) ? $this->qui($o['createdby']) : self::NON_NOTE), 100),
                'motif_annulation' => $statut === 'annule' ? "Annulé dans l'ancienne application".($note ? ' — '.$note : '') : null,
                'annule_par' => $statut === 'annule' ? self::NON_NOTE : null,
                'ancienne_ref' => 'salle:'.$ancien,
            ]);
            $this->mapSalle[$ancien] = $id;
            $compte[$statut === 'annule' ? 'annulés' : ($typeContrat === 'contrat' ? 'contrats' : 'pré-réservations')]++;
            if ($note !== null && $statut !== 'annule') {
                $this->noter($id, 'Note', $note, self::date($o['createddtm'] ?? null));
            }
        }
        foreach ($compte as $k => $v) {
            $this->r["salles : $k"] = $v;
        }
        $this->paiements($paiements, 'reservationid', $this->mapSalle, 'Salle', 'paiements salle');
    }

    /**
     * Paiements positifs → paiements (avec libellé) ; montants négatifs → remboursement noté dans l'historique
     * (l'avance de la réservation est déjà le total net).
     *
     * @param  list<array<string, mixed>>  $lignes
     * @param  array<int, int>  $map
     */
    private function paiements(array $lignes, string $lien, array $map, string $label, string $cle): void
    {
        $n = $remb = 0;
        foreach ($lignes as $p) {
            $id = $map[(int) $p[$lien]] ?? null;
            $valeur = (float) $p['valeur'];
            if (! $id || $valeur == 0) {
                continue;
            }
            $par = self::limite($this->qui($p['recepteurid'] ?? 0), 100);
            $libelle = self::limite($this->dechiffrer($p['libele'] ?? null), 255);
            if ($valeur > 0) {
                $this->new->table('paiements')->insert(['id_reservation' => $id, 'type_service' => $label, 'montant' => $valeur,
                    'recu_par' => $par, 'date_paiement' => self::date($p['createddate'] ?? null) ?? now(), 'libelle' => $libelle]);
                $n++;
            } else {
                $this->noter($id, 'Remboursement', 'Montant rendu : '.number_format(-$valeur, 3, ',', ' ').' DT'
                    ."\nPar : ".$par.($libelle ? "\nLibellé : ".$libelle : ''), self::date($p['createddate'] ?? null), $par);
                $remb++;
            }
        }
        $this->r[$cle] = $n;
        $remb && $this->r[$cle.' : remboursements'] = $remb;
    }

    // ===== 5. Services liés (limousine, troupe, photographe, prestation) =====
    private function servicesLies(): void
    {
        $packs = [];
        foreach (['troupe', 'photographe', 'prestation'] as $t) {
            if ($this->aTable("tbl_pack_$t")) {
                foreach ($this->lignes("tbl_pack_$t") as $k) {
                    $packs[$t][(int) $k['packid']] = ($t === 'prestation' ? ($this->clair['prestations'][(int) $k['packid']] ?? null) : null)
                        ?? $this->dechiffrer($k['nom'] ?? null);
                }
            }
        }
        $artistesPack = [];
        if ($this->aTable('tbl_pack_troupe_artiste')) {
            foreach ($this->lignes('tbl_pack_troupe_artiste') as $a) {
                $nom = $this->dechiffrer($a['nom'] ?? $a['artiste'] ?? $a['name'] ?? null);
                $nom && $artistesPack[(int) ($a['packid'] ?? 0)][] = $nom;
            }
        }
        $officiels = [];
        foreach ($this->new->table('chanteurs')->pluck('nom_chanteur') as $c) {
            $officiels[mb_strtolower(trim($c))] = trim($c);
        }
        foreach (self::SERVICES as $type => $cfg) {
            if (! $this->aTable($cfg['table'])) {
                continue;
            }
            $paiements = $this->aTable($cfg['paie']) ? $this->lignes($cfg['paie']) : [];
            $payes = self::sommes($paiements, $cfg['lien']);
            $map = [];
            $n = 0;
            foreach ($this->lignes($cfg['table'], $cfg['id']) as $o) {
                $salle = $this->mapSalle[(int) ($o['reservationid'] ?? 0)] ?? null;
                $ancien = (int) $o[$cfg['id']];
                $prix = max(0, (float) ($o['prix'] ?? 0));
                $paye = max(0, $payes[$ancien] ?? 0.0);
                $heure = ($o['heure'] ?? null) ?: ($type === 'troupe' ? '21:00:00' : '19:00:00');
                if ($type === 'limousine') {
                    // l1 = départ, l2 = « vers », l3 = « arrivant à », l4 = « retour vers » ; « . » = rien
                    $lieux = array_map(fn ($x) => preg_match('/^[.\-_ ]*$/u', $x = trim((string) preg_replace('/\s+/u', ' ', (string) $x))) ? '' : $x,
                        isset($this->clair['limousines'][$ancien]) ? array_pad(array_values($this->clair['limousines'][$ancien]), 4, '')
                            : array_map(fn ($x) => $this->dechiffrer($x) ?? '', [$o['l1'] ?? null, $o['l2'] ?? null, $o['l3'] ?? null, $o['l4'] ?? null]));
                    $opt = ['voiture' => trim((string) ($o['voiturename'] ?? '')), 'destinations' => array_values(array_filter([$lieux[0], $lieux[1]], 'strlen'))];
                    if ($lieux[2] !== '' || ! $salle) {
                        $opt['arrivee'] = $lieux[2]; // sans arrivée : la salle de la fête
                    }
                    $opt += ['a_retour' => $lieux[3] !== '' ? 1 : 0, 'lieu_retour' => $lieux[3]];
                    $date = substr((string) ($o['date'] ?? ''), 0, 10);
                    $depart = (string) ($o['depart'] ?? '');
                    if (preg_match('/^\d{1,2}:\d{2}/', $depart) && substr($depart, 0, 5) !== '00:00') {
                        $heure = substr($depart, 0, 8);
                    }
                } elseif ($type === 'troupe') {
                    $lu = $this->clair['troupes'][$ancien] ?? null;
                    preg_match('/(\d+)/', (string) ($packs['troupe'][(int) ($o['packid'] ?? 0)] ?? ''), $nb);
                    // liste JSON, texte avec virgules… : noms propres, orthographe de la liste « Chanteurs »
                    $ch = Chanteurs::nettoyer($lu ? array_slice($lu, 1) : [
                        (string) $this->dechiffrer($o['chanteurs'] ?? null),
                        ...($artistesPack[(int) ($o['packid'] ?? 0)] ?? []),
                    ], $officiels);
                    $opt = ['nom_troupe' => 'Troupe Lahmedi', 'chanteurs' => $ch, 'musiciens' => (string) (int) ($lu[0] ?? ($nb[1] ?? 0))];
                    $date = $o['date'] ?? null;
                } elseif ($type === 'photographe') {
                    $opt = ['pack' => $packs['photographe'][(int) ($o['packid'] ?? 0)] ?? 'Pack #'.(int) ($o['packid'] ?? 0)];
                    $date = $o['date'] ?? null;
                    $heure = '00:00:00';
                } else {
                    $opt = ['artiste' => $packs['prestation'][(int) ($o['packid'] ?? 0)] ?? 'Prestation #'.(int) ($o['packid'] ?? 0)];
                    $date = $o['date'] ?? null;
                }
                $date = self::date($date);
                if ($date === null) {
                    // sans date : la date de la fête du contrat, sinon la date de création (ses paiements doivent être repris)
                    $date = ($salle ? $this->new->table('reservations')->where('id', $salle)->value('date_reservation') : null)
                        ?? self::date($o['createddtm'] ?? null);
                    if ($date === null) {
                        $this->r["$type : sans date (ignorés)"] = ($this->r["$type : sans date (ignorés)"] ?? 0) + 1;

                        continue;
                    }
                    $this->r["$type : sans date (date de la fête ou de création)"] = ($this->r["$type : sans date (date de la fête ou de création)"] ?? 0) + 1;
                    $date = (string) $date;
                }
                $statut = (int) ($o['statut'] ?? 0) === 3 ? 'annule' : 'valide';
                $client = $salle ? array_fill_keys(['cin', 'date_delivrance', 'nom_client', 'prenom_client', 'adresse', 'wilaya', 'telephone', 'telephone2', 'email'], null)
                    : $this->client((int) ($o['clientid'] ?? 0));
                if ($type === 'limousine' && ! $salle) {
                    $client['telephone'] ??= self::tel($o['mobile1'] ?? null);
                    $client['telephone2'] ??= self::tel($o['mobile2'] ?? null);
                }
                $id = (int) $this->new->table('reservations')->insertGetId($client + [
                    'id_contrat_salle' => $salle, 'type_service' => $type, 'service_id' => null,
                    'date_reservation' => substr($date, 0, 10), 'heure_debut' => $heure, 'heure_fin' => $heure,
                    'options_choisies' => json_encode($opt, JSON_UNESCAPED_UNICODE),
                    'prix_total' => $prix, 'avance' => $paye, 'reste' => max(0, $prix - $paye), 'type_contrat' => 'contrat',
                    'date_creation' => self::date($o['createddtm'] ?? null) ?? substr($date, 0, 10).' 00:00:00', 'statut' => $statut,
                    'ajoute_par' => self::limite($this->qui($o['createdby'] ?? 0), 100),
                    'motif_annulation' => $statut === 'annule' ? "Annulé dans l'ancienne application" : null,
                    'annule_par' => $statut === 'annule' ? self::NON_NOTE : null,
                    'ancienne_ref' => $type.':'.$ancien,
                ]);
                $map[$ancien] = $id;
                $n++;
                if ($note = $this->dechiffrer($o['noteadmin'] ?? null)) {
                    $this->noter($id, 'Note', $note, self::date($o['createddtm'] ?? null));
                }
            }
            $this->r[$type] = $n;
            $this->paiements($paiements, $cfg['lien'], $map, $cfg['label'], 'paiements '.$type);
        }
    }

    // ===== 6. Compléments (mêmes règles que l'ancien script) =====
    private function completer(): void
    {
        $ref = 'srv.ancienne_ref IS NOT NULL';
        // chaque service garde les infos du client de son contrat
        $this->r['services : infos client copiées'] = $this->new->update("UPDATE reservations srv JOIN reservations salle ON salle.id = srv.id_contrat_salle
            SET srv.cin = COALESCE(NULLIF(srv.cin,''), salle.cin), srv.date_delivrance = COALESCE(srv.date_delivrance, salle.date_delivrance),
                srv.nom_client = COALESCE(NULLIF(srv.nom_client,''), salle.nom_client), srv.prenom_client = COALESCE(NULLIF(srv.prenom_client,''), salle.prenom_client, ''),
                srv.adresse = COALESCE(NULLIF(srv.adresse,''), salle.adresse), srv.wilaya = COALESCE(NULLIF(srv.wilaya,''), salle.wilaya), srv.telephone = COALESCE(NULLIF(srv.telephone,''), salle.telephone),
                srv.telephone2 = COALESCE(NULLIF(srv.telephone2,''), salle.telephone2), srv.noms_maries = COALESCE(NULLIF(srv.noms_maries,''), salle.noms_maries),
                srv.email = COALESCE(NULLIF(srv.email,''), salle.email)
            WHERE srv.type_service <> 'salle' AND $ref");
        // pas d'heure pour la troupe dans l'ancienne application : elle joue pendant la fête
        $this->r['troupes : heures de la fête'] = $this->new->update("UPDATE reservations srv JOIN reservations salle ON salle.id = srv.id_contrat_salle
            SET srv.heure_debut = salle.heure_debut, srv.heure_fin = salle.heure_fin WHERE srv.type_service = 'troupe' AND $ref");
        // auteur inconnu : celui qui a reçu la 1re avance
        $this->r['sans auteur : nommés par la 1re avance'] = $this->new->update("UPDATE reservations srv JOIN (SELECT p.id_reservation, p.recu_par FROM paiements p
                WHERE p.id = (SELECT MIN(id) FROM paiements p2 WHERE p2.id_reservation = p.id_reservation)) f ON f.id_reservation = srv.id
            SET srv.ajoute_par = f.recu_par
            WHERE srv.type_service = 'salle' AND srv.ajoute_par = ? AND f.recu_par IS NOT NULL AND f.recu_par <> '' AND $ref", [self::NON_NOTE]);
        // l'ancienne application n'enregistrait pas tous les paiements : fêtes passées depuis plus d'un mois → réglées
        $this->r['fêtes passées mises à « reste 0 »'] = $this->new->update("UPDATE reservations srv SET srv.reste = 0
            WHERE srv.reste > 0 AND srv.type_contrat = 'contrat' AND srv.date_reservation < DATE_SUB(CURDATE(), INTERVAL 1 MONTH) AND $ref");
    }

    // ===== 7. Satisfaction : avis du client (tbl_services_feedbacks) + évaluation de l'équipe (tbl_satisfaction) =====
    private function satisfaction(): void
    {
        $fiches = [];
        $nAvis = $nEval = 0;
        if ($this->aTable('tbl_services_feedbacks')) {
            foreach ($this->lignes('tbl_services_feedbacks') as $f) {
                $id = $this->mapSalle[(int) ($f['reservationid'] ?? 0)] ?? null;
                if (! $id) {
                    continue;
                }
                $photo = trim((string) ($f['photo_user'] ?? ''));
                $fiches[$id] = [
                    'note_salle' => (int) ($f['note_salle'] ?? 0), 'note_service' => (int) ($f['note_service'] ?? 0),
                    'nom_prenom_client' => self::limite(trim((string) ($f['nom'] ?? '')) ?: null, 255),
                    'avis' => trim((string) ($f['commentaire'] ?? '')) ?: null,
                    'photo_client' => $photo === '' ? null : (str_starts_with($photo, 'data:') ? $photo : 'data:image/jpeg;base64,'.$photo),
                    'date_ajout' => self::date($f['createddtm'] ?? $f['created_at'] ?? null),
                ];
                $nAvis++;
            }
        }
        if ($this->aTable('tbl_satisfaction')) {
            foreach ($this->lignes('tbl_satisfaction') as $s) {
                $id = $this->mapSalle[(int) ($s['reservationid'] ?? 0)] ?? null;
                if (! $id) {
                    continue;
                }
                $notes = $lignes = [];
                foreach (self::CRITERES as $col => $label) {
                    $v = (int) ($s[$col] ?? 0);
                    if ($v >= 1 && $v <= 5) {
                        $notes[] = $v;
                        $lignes[] = "$label : $v/5";
                    }
                }
                $reclamation = trim((string) ($s['reclamation'] ?? ''));
                $f = $fiches[$id] ?? [];
                $f['niveau'] = $notes ? number_format(array_sum($notes) / count($notes), 1, ',', '').'/5' : null;
                $f['eval'] = trim("Évaluation de l'équipe (ancienne application)\n".implode("\n", $lignes).($reclamation !== '' ? "\nRéclamation : ".$reclamation : ''));
                $f['ajoute_par'] = self::limite($this->qui($s['createdby'] ?? 0), 100);
                $f['note_salle'] = ($f['note_salle'] ?? 0) ?: (int) ($s['salle'] ?? 0);
                $f['note_service'] = ($f['note_service'] ?? 0) ?: (int) ($s['service'] ?? 0);
                $f['date_ajout'] ??= self::date($s['createddtm'] ?? null);
                $fiches[$id] = $f;
                $nEval++;
            }
        }
        foreach ($fiches as $id => $f) {
            $this->new->table('reservation_satisfaction')->insert([
                'id_reservation' => $id, 'niveau' => $f['niveau'] ?? null,
                'remarque' => trim(implode("\n\n", array_filter([$f['avis'] ?? null, $f['eval'] ?? null]))) ?: null,
                'ajoute_par' => $f['ajoute_par'] ?? self::AUTEUR, 'date_ajout' => $f['date_ajout'] ?? now(),
                'note_salle' => min(5, max(0, (int) ($f['note_salle'] ?? 0))), 'note_service' => min(5, max(0, (int) ($f['note_service'] ?? 0))),
                'nom_prenom_client' => $f['nom_prenom_client'] ?? null, 'photo_client' => $f['photo_client'] ?? null,
            ]);
        }
        $this->r['satisfaction : avis clients'] = $nAvis;
        $this->r['satisfaction : évaluations équipe'] = $nEval;
    }

    // ===== 8. Entrées et retours de marchandise =====
    private function entrees(): void
    {
        if (! $this->aTable('tbl_services_entrees')) {
            return;
        }
        $retours = [];
        if ($this->aTable('tbl_services_retours')) {
            foreach ($this->lignes('tbl_services_retours') as $x) {
                $e = (int) ($x['entreeid'] ?? 0);
                $retours[$e]['q'] = ($retours[$e]['q'] ?? 0) + (float) ($x['quantiteretournee'] ?? 0);
                ($n = trim((string) ($x['noteretour'] ?? ''))) !== '' && $retours[$e]['notes'][] = html_entity_decode($n, ENT_QUOTES, 'UTF-8');
            }
        }
        $n = $avecRetour = 0;
        foreach ($this->lignes('tbl_services_entrees', 'entreeid') as $e) {
            $id = $this->mapSalle[(int) ($e['reservationid'] ?? 0)] ?? null;
            if (! $id) {
                continue;
            }
            $q = (float) ($e['quantite'] ?? 0);
            $ret = $retours[(int) $e['entreeid']] ?? null;
            $nature = trim((string) ($e['nature'] ?? ''));
            $note = trim((string) ($e['note'] ?? ''));
            $notesRetour = $ret['notes'] ?? [];
            $this->new->table('reservation_entrees')->insert([
                'id_reservation' => $id, 'quantite' => self::nombre($q),
                'nature' => self::limite(implode(' — ', array_filter([$nature, $note, $notesRetour ? 'retour : '.implode(', ', $notesRetour) : null])), 255),
                'moment' => self::limite(trim((string) ($e['moment_service'] ?? '')) ?: null, 50),
                'ajoute_par' => self::limite($this->qui($e['createdby'] ?? 0), 100),
                'date_ajout' => self::date($e['createddtm'] ?? null) ?? now(),
                'quantite_restante' => $ret ? self::nombre($ret['q']) : null,
                'quantite_consommee' => $ret ? self::nombre(max(0, $q - $ret['q'])) : null,
            ]);
            $n++;
            $ret && $avecRetour++;
        }
        $this->r['entrées'] = $n;
        $this->r['entrées avec retour'] = $avecRetour;
    }

    // ===== 9. Serveurs affectés aux fêtes =====
    private function affectations(): void
    {
        if (! $this->aTable('tbl_service_affectation')) {
            return;
        }
        $lignes = [];
        foreach ($this->lignes('tbl_service_affectation') as $a) {
            $id = $this->mapSalle[(int) ($a['reservationid'] ?? 0)] ?? null;
            $s = $this->personnel[(int) ($a['userid'] ?? 0)] ?? null;
            if ($id && $s) {
                $lignes[$id.'-'.$s] = ['id_reservation' => $id, 'id_serveur' => $s];
            }
        }
        foreach (array_chunk(array_values($lignes), 500) as $paquet) {
            $this->new->table('reservation_serveurs')->insertOrIgnore($paquet);
        }
        $this->r['affectations de serveurs'] = count($lignes);
    }

    // ===== 10. Relances de paiement =====
    private function relances(): void
    {
        if (! $this->aTable('tbl_relance')) {
            return;
        }
        $n = 0;
        foreach ($this->lignes('tbl_relance') as $x) {
            if ($id = $this->mapSalle[(int) ($x['reservationid'] ?? 0)] ?? null) {
                $this->noter($id, 'Relance', 'Relance de paiement (ancienne application)', self::date($x['createddtm'] ?? null), $this->qui($x['createdby'] ?? 0));
                $n++;
            }
        }
        $this->r['relances'] = $n;
    }

    // ===== 11. SMS envoyés (historique seulement : rien n'est renvoyé) =====
    private function sms(): void
    {
        if (! $this->aTable('tbl_sms')) {
            return;
        }
        $n = 0;
        foreach ($this->lignes('tbl_sms') as $s) {
            $texte = trim((string) ($s['text'] ?? ''));
            if ($texte === '') {
                continue;
            }
            $date = self::date($s['createddtm'] ?? null) ?? now()->format('Y-m-d H:i:s');
            $envoye = (int) ($s['statut'] ?? 0) === 1;
            $this->new->table('sms_messages')->insertOrIgnore([
                'cle' => 'queenonline-sms-'.($s['smsid'] ?? $s['id'] ?? md5(json_encode($s))),
                'type' => self::limite('ancien_'.($s['type'] ?? 'sms'), 50), 'id_reservation' => null,
                'source' => 'ancienne_application', 'telephone' => self::tel($s['destination'] ?? null),
                'telephone_brut' => self::limite((string) ($s['destination'] ?? ''), 100), 'message' => $texte,
                // jamais « en_attente » ni « erreur » : l'envoi automatique ne doit pas les reprendre
                'statut' => $envoye ? 'envoye' : 'non_envoye', 'tentatives' => $envoye ? 1 : 0,
                'envoye_par' => self::limite($this->qui($s['createdby'] ?? 0), 100),
                'date_creation' => $date, 'date_envoi' => $envoye ? $date : null,
            ]);
            $n++;
        }
        $this->r['SMS (historique)'] = $n;
    }

    // ===== 12. Fin : pas de WhatsApp pour l'ancien, codes de l'espace client =====
    private function finir(): void
    {
        $max = (int) $this->new->table('paiements')->max('id');
        foreach (['notif_paiement_min_id' => (string) $max, 'notif_debut' => now()->format('Y-m-d H:i:s')] as $cle => $valeur) {
            $this->new->table('parametres')->updateOrInsert(['cle' => $cle], ['valeur' => $valeur]);
        }
        $this->r['WhatsApp à partir du paiement'] = '#'.($max + 1);
        $this->r['codes espace client créés'] = AccesEspaceClient::creerPourTous();
    }

    // ===== 13. Comparaison ancienne base / nouvelle base (avant de garder ou d'annuler) =====
    private function comparer(): void
    {
        $c = [];
        $avecContrat = 'EXISTS (SELECT 1 FROM tbl_contrat c WHERE c.reservationID = r.reservationID)';
        $ancien = $this->old->select("SELECT YEAR(r.dateDebut) annee,
                SUM(r.statut <> 3 AND NOT (r.statut = 2 AND NOT $avecContrat)) contrats,
                SUM(r.statut = 2 AND NOT $avecContrat) pre,
                SUM(r.statut = 3) annules
            FROM tbl_reservation r GROUP BY annee ORDER BY annee");
        $nouveau = collect($this->new->select("SELECT YEAR(date_reservation) annee,
                SUM(statut <> 'annule' AND type_contrat = 'contrat') contrats,
                SUM(statut <> 'annule' AND type_contrat = 'pre_contrat') pre,
                SUM(statut = 'annule') annules
            FROM reservations WHERE type_service = 'salle' AND ancienne_ref IS NOT NULL GROUP BY annee"))->keyBy('annee');
        foreach ($ancien as $a) {
            $n = $nouveau[$a->annee] ?? null;
            $c[] = ["Contrats de salle $a->annee", (int) $a->contrats, (int) ($n->contrats ?? 0)];
            (int) $a->pre + (int) ($n->pre ?? 0) > 0 && $c[] = ["Pré-réservations $a->annee", (int) $a->pre, (int) ($n->pre ?? 0)];
            (int) $a->annules + (int) ($n->annules ?? 0) > 0 && $c[] = ["Annulés $a->annee", (int) $a->annules, (int) ($n->annules ?? 0)];
        }
        $c[] = ['Fêtes à venir (salle, non annulées)',
            (int) $this->old->table('tbl_reservation')->where('statut', '<>', 3)->whereDate('dateDebut', '>=', now()->toDateString())->count(),
            (int) $this->new->table('reservations')->where('type_service', 'salle')->whereNotNull('ancienne_ref')->where('statut', '<>', 'annule')
                ->whereDate('date_reservation', '>=', now()->toDateString())->count()];

        $paie = ['Salle' => ['tbl_paiement', 'tbl_reservation', 'reservationId', 'reservationID']];
        foreach (self::SERVICES as $type => $cfg) {
            $paie[$cfg['label']] = [$cfg['paie'], $cfg['table'], $cfg['lien'], $cfg['id']];
        }
        $totalA = $totalN = 0.0;
        foreach ($paie as $label => [$tablePaie, $tableResa, $lien, $id]) {
            if (! $this->aTable($tablePaie)) {
                continue;
            }
            // seulement les paiements dont la réservation existe (comme l'import)
            $a = (float) $this->old->table("$tablePaie as p")->where('p.valeur', '>', 0)
                ->whereExists(fn ($q) => $q->from("$tableResa as r")->whereColumn("r.$id", "p.$lien"))->sum('p.valeur');
            $n = (float) $this->new->table('paiements as p')->join('reservations as r', 'r.id', '=', 'p.id_reservation')
                ->where('p.type_service', $label)->whereNotNull('r.ancienne_ref')->sum('p.montant');
            $c[] = ["Encaissé $label (DT)", round($a, 3), round($n, 3)];
            $totalA += $a;
            $totalN += $n;
        }
        $c[] = ['Encaissé total (DT)', round($totalA, 3), round($totalN, 3)];
        // remboursements : pas des paiements dans la nouvelle base, une ligne d'historique chacun
        $nbA = 0;
        foreach ($paie as [$tablePaie]) {
            $this->aTable($tablePaie) && $nbA += $this->old->table($tablePaie)->where('valeur', '<', 0)->count();
        }
        $nbA > 0 && $c[] = ['Remboursements (lignes d\'historique)', $nbA, $this->new->table('historique_modifications')->where('action', 'Remboursement')->count()];
        $this->comparaison = $c;
    }

    /** @return list<array{0: string, 1: int|float|string, 2: int|float|string}> */
    public function comparaison(): array
    {
        return $this->comparaison;
    }

    // ===== Outils =====

    /** @return array{cin: ?string, date_delivrance: ?string, nom_client: ?string, prenom_client: ?string, adresse: ?string, wilaya: ?string, telephone: ?string, telephone2: ?string, email: ?string} */
    private function client(int $id): array
    {
        $p = $this->personnes[$id] ?? [];

        return ['cin' => $p['cin'] ?? null, 'date_delivrance' => $p['date_cin'] ?? null, 'nom_client' => self::limite($p['nom'] ?? null, 100),
            'prenom_client' => self::limite($p['prenom'] ?? null, 100), 'adresse' => $p['adresse'] ?? null, 'wilaya' => $p['wilaya'] ?? null,
            'telephone' => $p['tel'] ?? null, 'telephone2' => $p['tel2'] ?? null, 'email' => $p['email'] ?? null];
    }

    private function titreClair(int $id): ?string
    {
        foreach ($this->clair['reservations'] ?? [] as $x) {
            if ((int) ($x['id'] ?? 0) === $id && trim((string) ($x['titre'] ?? '')) !== '') {
                return trim((string) $x['titre']);
            }
        }

        return null;
    }

    private function qui(mixed $id): string
    {
        return $this->personnes[(int) $id]['affiche'] ?? 'Ancien compte #'.(int) $id;
    }

    private function noter(int $id, string $action, string $texte, ?string $date, ?string $par = null): void
    {
        $this->new->table('historique_modifications')->insert(['id_reservation' => $id, 'modifie_par' => self::limite($par ?? self::AUTEUR, 100),
            'action' => $action, 'details_nouveau' => $texte, 'date_modification' => $date ?? now()]);
        $this->r['historique : '.$action] = ($this->r['historique : '.$action] ?? 0) + 1;
    }

    /** Photo en base64 de l'ancienne application → fichier du dossier du personnel. */
    private function photo(mixed $base64, string $nom): ?string
    {
        $b = trim((string) $base64);
        if ($b === '') {
            return null;
        }
        $b = (string) preg_replace('#^data:image/[a-z]+;base64,#i', '', $b);
        $octets = base64_decode($b, true);
        $info = $octets ? @getimagesizefromstring($octets) : false;
        $ext = $info ? ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null) : null;
        if (! $ext) {
            return null;
        }
        $fichier = $nom.'.'.$ext;
        $this->essai || Storage::disk('serveurs')->put($fichier, $octets);

        return $fichier;
    }

    private function dechiffrer(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (! str_starts_with($v, 'ENC1:')) {
            return $v;
        }
        if ($this->dechiffreur) {
            $d = ($this->dechiffreur)($v);
            if (is_string($d)) {
                return trim($d) === '' ? null : trim($d);
            }
        }
        $this->nonLus++;

        return null;
    }

    private function aTable(string $t): bool
    {
        return $this->old->getSchemaBuilder()->hasTable($t);
    }

    private function aColonne(string $table, string $colonne): bool
    {
        static $cache = [];

        return $cache[$table.'.'.$colonne] ??= $this->new->getSchemaBuilder()->hasColumn($table, $colonne);
    }

    /** @return list<array<string, mixed>> lignes, noms de colonnes en minuscules */
    private function lignes(string $table, ?string $ordre = null): array
    {
        $q = $this->old->table($table);
        $ordre && $q->orderBy($ordre);

        return array_map(fn ($l) => array_change_key_case((array) $l, CASE_LOWER), $q->get()->all());
    }

    /**
     * @param  list<array<string, mixed>>  $paiements
     * @return array<int, float>
     */
    private static function sommes(array $paiements, string $lien): array
    {
        $s = [];
        foreach ($paiements as $p) {
            $s[(int) $p[$lien]] = ($s[(int) $p[$lien]] ?? 0) + (float) $p['valeur'];
        }

        return $s;
    }

    /** Type de l'ancienne liste (« Marriage », « Outya », « Hena », « Finacailles »…, parfois entouré de tabulations). */
    public static function evenement(mixed $t): string
    {
        $t = mb_strtolower(trim(Str::ascii((string) $t)));

        return match (true) {
            (bool) preg_match('/mar+i/', $t) => 'Mariage',
            (bool) preg_match('/ou?ti?y?a/', $t) => 'Outiya',
            (bool) preg_match('/hen+a|hna/', $t) => 'Henna',
            (bool) preg_match('/fian|fina/', $t) => 'Fiançailles',
            str_contains($t, 'reception') => 'Réception',
            default => 'Événement',
        };
    }

    /**
     * 🩹 Corrige ce qu'un premier import a mal repris, sans rien effacer :
     *  - type d'événement : « Événement » → le vrai type de l'ancienne base (« Marriage » n'était pas reconnu) ;
     *  - wilaya vide → le gouvernorat (champ « Ville » de l'ancienne application) ;
     *  - adresse restée telle que l'import l'avait fusionnée → sans le gouvernorat.
     * Une donnée modifiée depuis dans la nouvelle application n'est pas touchée.
     *
     * @return array<string, int|string>
     */
    public function corriger(bool $essai = false): array
    {
        $this->essai = $essai;
        foreach (['tbl_users', 'tbl_reservation'] as $t) {
            if (! $this->aTable($t)) {
                throw new RuntimeException("La base source n'a pas la table $t : est-ce bien l'ancienne base QueenOnline ?");
            }
        }
        $this->r = [];
        $this->new->beginTransaction();
        try {
            $this->lirePersonnes();
            $resa = $this->new->table('reservations');
            $parClient = [];
            $types = 0;
            foreach ($this->lignes('tbl_reservation', 'reservationid') as $o) {
                $ref = 'salle:'.(int) $o['reservationid'];
                $type = self::evenement($this->dechiffrer($o['type'] ?? null));
                if ($type !== 'Événement') {
                    $types += (clone $resa)->where('ancienne_ref', $ref)->where('type_evenement', 'Événement')->update(['type_evenement' => $type]);
                }
                $parClient[(int) ($o['clientid'] ?? 0)][] = $ref;
            }
            foreach (self::SERVICES as $type => $cfg) {
                if ($this->aTable($cfg['table'])) {
                    foreach ($this->lignes($cfg['table']) as $o) {
                        $parClient[(int) ($o['clientid'] ?? 0)][] = $type.':'.(int) $o[$cfg['id']];
                    }
                }
            }
            $wilayas = $adresses = $carnet = 0;
            foreach ($parClient as $client => $refs) {
                $p = $this->personnes[$client] ?? null;
                if (! $p || ($p['wilaya'] === null && $p['adresse'] === $p['adresse_brute'])) {
                    continue;
                }
                $ids = [];
                foreach (array_chunk($refs, 500) as $paquet) {
                    $ids = array_merge($ids, (clone $resa)->whereIn('ancienne_ref', $paquet)->pluck('id')->all());
                }
                if (! $ids) {
                    continue;
                }
                // + les services rattachés à ces contrats (ils avaient reçu l'adresse du contrat)
                $ids = array_merge($ids, (clone $resa)->whereIn('id_contrat_salle', $ids)->whereNotNull('ancienne_ref')->pluck('id')->all());
                if ($p['wilaya'] !== null) {
                    $wilayas += (clone $resa)->whereIn('id', $ids)->where(fn ($q) => $q->whereNull('wilaya')->orWhere('wilaya', ''))
                        ->update(['wilaya' => $p['wilaya']]);
                }
                if ($p['adresse_brute'] !== null && $p['adresse'] !== $p['adresse_brute']) {
                    $adresses += (clone $resa)->whereIn('id', $ids)->where('adresse', $p['adresse_brute'])->update(['adresse' => $p['adresse']]);
                    $carnet += $this->new->table('clients')->where('adresse', $p['adresse_brute'])
                        ->where(fn ($q) => $q->when($p['cin'], fn ($q) => $q->orWhere('cin', $p['cin']))->when($p['tel'], fn ($q) => $q->orWhere('telephone', $p['tel'])))
                        ->when(! $p['cin'] && ! $p['tel'], fn ($q) => $q->whereRaw('0 = 1'))
                        ->update(['adresse' => $p['adresse']]);
                }
            }
            $this->r['types d\'événement corrigés'] = $types;
            $this->r['wilayas ajoutées'] = $wilayas;
            $this->r['adresses sans le gouvernorat'] = $adresses;
            $this->r['carnet clients : adresses corrigées'] = $carnet;
            foreach ((clone $resa)->where('type_service', 'salle')->whereNotNull('ancienne_ref')->where('statut', '<>', 'annule')
                ->selectRaw('type_evenement t, COUNT(*) n')->groupBy('t')->orderByDesc('n')->get() as $l) {
                $this->r['après : '.($l->t ?: '—')] = (int) $l->n;
            }
            $this->r['après : contrats sans wilaya'] = (clone $resa)->where('type_service', 'salle')->whereNotNull('ancienne_ref')
                ->where('statut', '<>', 'annule')->where(fn ($q) => $q->whereNull('wilaya')->orWhere('wilaya', ''))->count();
            $essai ? $this->new->rollBack() : $this->new->commit();
        } catch (Throwable $e) {
            if ($this->new->transactionLevel() > 0) {
                $this->new->rollBack();
            }
            throw $e;
        }
        $this->r['champs chiffrés non lus'] = $this->nonLus;

        return $this->r;
    }

    public static function tel(mixed $v): ?string
    {
        $v = (string) preg_replace('/\D/', '', (string) $v);
        if ($v === '' || (int) $v === 0) {
            return null;
        }

        return strlen($v) < 8 ? str_pad($v, 8, '0', STR_PAD_LEFT) : $v;
    }

    private static function date(mixed $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '' || str_starts_with($v, '0000-00-00')) {
            return null;
        }
        if (ctype_digit($v)) {
            return date('Y-m-d H:i:s', (int) $v); // horodatage (ex. tbl_service_affectation)
        }

        return $v;
    }

    private static function limite(?string $v, int $n): ?string
    {
        return $v === null ? null : mb_substr($v, 0, $n);
    }

    private static function nombre(float $q): string
    {
        return rtrim(rtrim(number_format($q, 3, '.', ''), '0'), '.');
    }

    private static function cleNom(string $nom): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', '', $nom));
    }
}
