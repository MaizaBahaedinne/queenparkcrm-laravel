<?php

namespace App\Livewire\WhatsApp;

use App\Services\WhatsApp\CloudApi;
use App\Services\WhatsApp\Contacts;
use App\Services\WhatsApp\Fetes;
use App\Services\WhatsApp\FileMessages;
use App\Services\WhatsApp\Notifications;
use App\Services\WhatsApp\Parametres;
use App\Support\Telephone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Messages WhatsApp (ancien whatsapp.php) : les messages préparés tout seuls (contrats, paiements, rappels,
 * prestataires, administration, fêtes) s'envoient d'un clic (WhatsApp s'ouvre avec le texte prêt).
 * Onglets : à envoyer · numéros manquants · historique · fêtes · administration · numéros des prestataires · textes.
 */
#[Title('WhatsApp')]
class Page extends Component
{
    use WithPagination;

    public const ONGLETS = [
        'attente' => ['À envoyer', 'bi-send'],
        'invalides' => ['Numéros manquants', 'bi-exclamation-triangle'],
        'historique' => ['Historique', 'bi-clock-history'],
        'fetes' => ['Fêtes', 'bi-moon-stars'],
        'admins' => ['Administration', 'bi-person-badge'],
        'contacts' => ['Numéros prestataires', 'bi-person-lines-fill'],
        'modeles' => ['Textes des messages', 'bi-pencil-square'],
    ];

    public const TYPES = [
        'pre_contrat_nouveau' => 'Pré-réservation', 'contrat_nouveau' => 'Nouveau contrat', 'paiement_recu' => 'Paiement reçu',
        'rappel_reste_doux' => 'Relance douce', 'rappel_reste' => 'Rappel du reste', 'rappel_reste_urgent' => 'Relance urgente', 'rappel_reste_ultime' => 'Dernière relance',
        'admin_reste_jour_j' => 'Admin : reste jour J', 'presta_nouveau' => 'Prestataire : nouveau', 'presta_modif' => 'Prestataire : modification',
        'presta_annul' => 'Prestataire : annulé', 'presta_rappel' => 'Prestataire : J-1', 'limo_jour' => 'Chauffeur : jour J',
        'admin_contrat' => 'Admin : contrat', 'admin_paiement' => 'Admin : paiement', 'acces_client' => 'Accès espace client',
        'client_reponse' => 'Réponse au client', 'admin_message_client' => 'Admin : message client',
    ];

    #[Url(except: 'attente')]
    public string $onglet = 'attente';

    /** Administration : [id => [nom, telephone, services[], evenements[], actif]] ; « nouveau » = la ligne à ajouter */
    public array $admins = [];

    public array $nouvelAdmin = ['nom' => '', 'telephone' => '', 'services' => [], 'evenements' => []];

    /** Numéros des prestataires : [type => [id => téléphone]] */
    public array $telephones = [];

    public array $nouveauContact = ['type' => 'troupe', 'nom' => '', 'telephone' => ''];

    /** Textes : [code => [texte, actif]] */
    public array $modeles = [];

    public string $urlEspaceClient = '';

    /** Fêtes : [code => [texte, actif, date]] */
    public array $fetes = [];

    public string $fetesClients = 'avenir';

    public function mount(Notifications $notifications): void
    {
        $this->authorize('whatsapp');
        $this->onglet = isset(self::ONGLETS[$this->onglet]) ? $this->onglet : 'attente';
        $notifications->synchroniserSansErreur(30);
        $this->chargerOnglet();
    }

    private function moi(): string
    {
        return Auth::user()->nom ?: Auth::user()->email;
    }

    public function choisirOnglet(string $onglet): void
    {
        $this->onglet = isset(self::ONGLETS[$onglet]) ? $onglet : 'attente';
        $this->resetPage();
        $this->resetValidation();
        $this->chargerOnglet();
    }

    private function chargerOnglet(): void
    {
        match ($this->onglet) {
            'admins' => $this->admins = DB::table('whatsapp_admins')->orderBy('id')->get()->mapWithKeys(fn ($a) => [$a->id => [
                'nom' => $a->nom, 'telephone' => (string) $a->telephone, 'actif' => (bool) $a->actif,
                'services' => array_values(array_filter(explode(',', (string) $a->services))), 'evenements' => array_values(array_filter(explode(',', (string) $a->evenements))),
            ]])->all(),
            'contacts' => $this->telephones = collect($this->listeContacts())->map(fn ($l) => $l[2]->mapWithKeys(fn ($c) => [$c->id => (string) $c->telephone])->all())->all(),
            'modeles' => [
                $this->modeles = DB::table('whatsapp_modeles')->where('code', 'not like', 'fete\_%')->orderBy('code')->get()
                    ->mapWithKeys(fn ($m) => [$m->code => ['texte' => $m->texte, 'sms' => (string) $m->texte_sms, 'actif' => (bool) $m->actif]])->all(),
                $this->urlEspaceClient = (string) Parametres::lire('url_espace_client', ''),
            ],
            'fetes' => [
                $this->fetes = DB::table('whatsapp_modeles')->where('code', 'like', 'fete\_%')->get()->filter(fn ($m) => isset(Fetes::LISTE[$m->code]))
                    ->mapWithKeys(fn ($m) => [$m->code => ['texte' => $m->texte, 'sms' => (string) $m->texte_sms, 'actif' => (bool) $m->actif, 'date' => Fetes::date($m->code)]])
                    ->sortBy('date')->all(),
                $this->fetesClients = Parametres::lire('fetes_clients', 'avenir') === 'tous' ? 'tous' : 'avenir',
            ],
            default => null,
        };
    }

    // ─────────────── File des messages ───────────────

    /** Le lien WhatsApp s'ouvre depuis le clic ; le message est noté « envoyé » en même temps. */
    public function marquerEnvoye(int $id): void
    {
        $this->authorize('whatsapp');
        DB::table('whatsapp_messages')->where('id', $id)->whereNotNull('telephone')->whereIn('statut', ['en_attente', 'erreur'])
            ->update(['statut' => 'envoye', 'envoye_par' => mb_substr($this->moi(), 0, 100), 'date_envoi' => now(), 'erreur' => null]);
        FileMessages::masquerMotDePasse();
        unset($this->compteurs);
    }

    public function ignorer(int $id): void
    {
        $this->authorize('whatsapp');
        DB::table('whatsapp_messages')->where('id', $id)->where('statut', '<>', 'envoye')
            ->update(['statut' => 'ignore', 'envoye_par' => mb_substr($this->moi(), 0, 100), 'date_envoi' => now()]);
        FileMessages::masquerMotDePasse();
        unset($this->compteurs);
    }

    public function remettre(int $id): void
    {
        $this->authorize('whatsapp');
        DB::table('whatsapp_messages')->where('id', $id)
            ->update(['statut' => DB::raw("IF(telephone IS NULL, 'numero_invalide', 'en_attente')"), 'tentatives' => 0, 'erreur' => null]);
        unset($this->compteurs);
        session()->now('succes', 'Le message est remis dans « À envoyer ».');
    }

    public function verifier(Notifications $notifications): void
    {
        $this->authorize('whatsapp');
        $n = max(0, $notifications->synchroniser());
        unset($this->compteurs);
        session()->now('succes', 'Vérification terminée : '.$n.' nouveau'.($n > 1 ? 'x' : '').' message'.($n > 1 ? 's' : '').'.');
    }

    /** Mode automatique : envoie tout de suite les messages dont le texte est approuvé par Meta (par lots). */
    public function envoyerApi(CloudApi $api): void
    {
        $this->authorize('whatsapp');
        if (! CloudApi::config()) {
            session()->now('erreur', "L'envoi automatique est éteint.");

            return;
        }
        $b = $api->envoyerEnAttente(30);
        unset($this->compteurs);
        $texte = $b['envoyes'].' envoyé'.($b['envoyes'] > 1 ? 's' : '').', '.$b['restants'].' restant'.($b['restants'] > 1 ? 's' : '');
        $b['erreur'] !== '' ? session()->now('erreur', $texte.'. Arrêté : '.$b['erreur']) : session()->now('succes', $texte.'.');
    }

    #[Computed]
    public function compteurs(): array
    {
        $parStatut = DB::table('whatsapp_messages')->where('type', 'not like', 'fete\_%')->groupBy('statut')->selectRaw('statut, COUNT(*) AS n')->pluck('n', 'statut');

        return [
            'attente' => (int) ($parStatut['en_attente'] ?? 0) + (int) ($parStatut['erreur'] ?? 0),
            'invalides' => (int) ($parStatut['numero_invalide'] ?? 0),
            'fetes' => DB::table('whatsapp_messages')->whereIn('statut', ['en_attente', 'erreur'])->where('type', 'like', 'fete\_%')->count(),
        ];
    }

    private function listeMessages()
    {
        $q = DB::table('whatsapp_messages as w')->leftJoin('reservations as r', 'r.id', '=', 'w.id_reservation')
            ->select('w.*', 'r.numero', 'r.type_service')->orderByDesc('w.id');
        match ($this->onglet) {
            'attente' => $q->whereIn('w.statut', ['en_attente', 'erreur'])->where('w.type', 'not like', 'fete\_%'),
            'fetes' => $q->whereIn('w.statut', ['en_attente', 'erreur'])->where('w.type', 'like', 'fete\_%'),
            'invalides' => $q->where('w.statut', 'numero_invalide'),
            'historique' => $q->whereIn('w.statut', ['envoye', 'ignore']),
        };

        return $q->paginate(30, pageName: 'page');
    }

    /** Pour qui est le message : client, administration ou prestataire. */
    public static function destination(?string $source): array
    {
        $type = explode(':', (string) $source, 2)[0];

        return match ($type) {
            'client' => ['Client', 'bg-sky-100 text-sky-800', 'bi-person-heart'],
            'admin' => ['Administration', 'bg-violet-100 text-violet-800', 'bi-person-badge'],
            default => ['Prestataire'.(isset(Contacts::TYPES[$type]) ? ' · '.Contacts::TYPES[$type] : ''), 'bg-amber-100 text-amber-800', 'bi-briefcase'],
        };
    }

    public static function libelleType(string $type): string
    {
        return self::TYPES[$type] ?? (isset(Fetes::LISTE[$type]) ? Fetes::LISTE[$type][1].' '.Fetes::LISTE[$type][0] : $type);
    }

    // ─────────────── Administration ───────────────

    public function enregistrerAdmins(): void
    {
        $this->authorize('whatsapp');
        $regles = [];
        foreach (array_keys($this->admins) as $id) {
            $regles["admins.$id.nom"] = ['required', 'string', 'max:150'];
            $regles["admins.$id.telephone"] = ['nullable', 'string', 'max:30', $this->regleTelephone()];
        }
        $regles['nouvelAdmin.nom'] = ['nullable', 'string', 'max:150'];
        $regles['nouvelAdmin.telephone'] = ['nullable', 'string', 'max:30', $this->regleTelephone()];
        $this->validate($regles, attributes: ['admins.*.nom' => 'nom', 'admins.*.telephone' => 'numéro', 'nouvelAdmin.telephone' => 'numéro']);

        $nettoyer = fn ($liste, array $permis) => implode(',', array_values(array_intersect(array_map('strval', (array) $liste), array_keys($permis))));
        DB::transaction(function () use ($nettoyer) {
            foreach ($this->admins as $id => $a) {
                DB::table('whatsapp_admins')->where('id', (int) $id)->update([
                    'nom' => trim($a['nom']), 'telephone' => $this->numero($a['telephone']),
                    'services' => $nettoyer($a['services'] ?? [], Notifications::SERVICES), 'evenements' => $nettoyer($a['evenements'] ?? [], Notifications::EVENEMENTS_ADMIN),
                    'actif' => ! empty($a['actif']),
                ]);
            }
            if (trim($this->nouvelAdmin['nom']) !== '') {
                DB::table('whatsapp_admins')->insert([
                    'nom' => trim($this->nouvelAdmin['nom']), 'telephone' => $this->numero($this->nouvelAdmin['telephone']),
                    'services' => $nettoyer($this->nouvelAdmin['services'], Notifications::SERVICES), 'evenements' => $nettoyer($this->nouvelAdmin['evenements'], Notifications::EVENEMENTS_ADMIN), 'actif' => 1,
                ]);
            }
        });
        app(FileMessages::class)->relireNumeros();
        $this->reset('nouvelAdmin');
        $this->chargerOnglet();
        session()->now('succes', 'Administration enregistrée.');
    }

    public function supprimerAdmin(int $id): void
    {
        $this->authorize('whatsapp');
        DB::table('whatsapp_admins')->where('id', $id)->delete();
        $this->chargerOnglet();
        session()->now('succes', 'La personne ne recevra plus de messages.');
    }

    // ─────────────── Numéros des prestataires ───────────────

    /** @return array<string, array{0: string, 1: string, 2: Collection}> */
    public function listeContacts(): array
    {
        return [
            'artiste' => ['Artistes (prestation)', 'bi-person-video3', DB::table('artistes')->orderBy('ordre')->orderBy('id')->get(['id', 'nom_artiste as nom', 'telephone'])],
            'chanteur' => ['Chanteurs (troupe)', 'bi-mic-fill', DB::table('chanteurs')->orderBy('ordre')->orderBy('id')->get(['id', 'nom_chanteur as nom', 'telephone'])],
            'pack' => ['Packs photographe', 'bi-camera-fill', DB::table('photographes')->orderBy('ordre')->orderBy('id')->get(['id', 'nom_pack as nom', 'telephone'])],
            'autre' => ['Troupe & limousine', 'bi-car-front-fill', DB::table('contacts_prestataires')->orderBy('type')->orderBy('nom')
                ->selectRaw("id, CONCAT(UPPER(LEFT(type, 1)), SUBSTRING(type, 2), ' : ', nom) AS nom, telephone")->get()],
        ];
    }

    public function enregistrerContacts(): void
    {
        $this->authorize('whatsapp');
        $regles = ['nouveauContact.nom' => ['nullable', 'string', 'max:255'], 'nouveauContact.type' => ['in:troupe,limousine'],
            'nouveauContact.telephone' => ['nullable', 'string', 'max:30', $this->regleTelephone()]];
        foreach ($this->telephones as $type => $liste) {
            foreach (array_keys($liste) as $id) {
                $regles["telephones.$type.$id"] = ['nullable', 'string', 'max:30', $this->regleTelephone()];
            }
        }
        $this->validate($regles, attributes: ['telephones.*.*' => 'numéro', 'nouveauContact.telephone' => 'numéro']);

        $tables = ['artiste' => 'artistes', 'chanteur' => 'chanteurs', 'pack' => 'photographes', 'autre' => 'contacts_prestataires'];
        DB::transaction(function () use ($tables) {
            foreach ($this->telephones as $type => $liste) {
                if (! isset($tables[$type])) {
                    continue;
                }
                foreach ($liste as $id => $tel) {
                    DB::table($tables[$type])->where('id', (int) $id)->update(['telephone' => $this->numero($tel)]);
                }
            }
            if (trim($this->nouveauContact['nom']) !== '') {
                DB::table('contacts_prestataires')->insertOrIgnore(['type' => $this->nouveauContact['type'], 'nom' => trim($this->nouveauContact['nom']),
                    'telephone' => $this->numero($this->nouveauContact['telephone'])]);
            }
        });
        app(FileMessages::class)->relireNumeros();
        $this->reset('nouveauContact');
        $this->chargerOnglet();
        session()->now('succes', 'Numéros enregistrés.');
    }

    /** Numéro enregistré comme avant : « 21622123456 », ou null si vide. */
    private function numero(?string $tel): ?string
    {
        $tel = trim((string) $tel);

        return $tel === '' ? null : (Telephone::whatsappAncien($tel) ?? $tel);
    }

    private function regleTelephone(): \Closure
    {
        return function (string $attribut, mixed $valeur, \Closure $echec) {
            if (trim((string) $valeur) !== '' && Telephone::whatsappAncien((string) $valeur) === null) {
                $echec('Numéro invalide : 8 chiffres (ex. 22 123 456) ou +indicatif pour l\'étranger.');
            }
        };
    }

    // ─────────────── Textes ───────────────

    public function enregistrerModeles(): void
    {
        $this->authorize('whatsapp');
        $this->validate([
            'modeles.*.texte' => ['required', 'string', 'max:4000'],
            'modeles.*.sms' => ['nullable', 'string', 'max:1000'],
            'urlEspaceClient' => ['nullable', 'regex:#^https?://[^\s<>"\']+$#i', 'max:255'],
        ], ['urlEspaceClient.regex' => 'Adresse invalide (exemple : https://www.queenpark.tn/espace-client/).'], ['modeles.*.texte' => 'texte', 'modeles.*.sms' => 'texte SMS']);
        DB::transaction(function () {
            foreach ($this->modeles as $code => $m) {
                DB::table('whatsapp_modeles')->where('code', (string) $code)->where('code', 'not like', 'fete\_%')
                    ->update(['texte' => trim($m['texte']), 'texte_sms' => self::texteSms($m['sms'] ?? null), 'actif' => ! empty($m['actif'])]);
            }
            $url = trim($this->urlEspaceClient);
            Parametres::ecrire('url_espace_client', $url === '' ? '' : rtrim($url, '/').'/');
        });
        $this->chargerOnglet();
        session()->now('succes', 'Textes enregistrés.');
    }

    /** Texte SMS à enregistrer : vide = le SMS reprend le texte WhatsApp. */
    private static function texteSms(?string $t): ?string
    {
        $t = trim((string) $t);

        return $t === '' ? null : $t;
    }

    // ─────────────── Fêtes ───────────────

    public function enregistrerFetes(): void
    {
        $this->authorize('whatsapp');
        $this->validate(['fetes.*.texte' => ['required', 'string', 'max:4000'], 'fetes.*.sms' => ['nullable', 'string', 'max:1000'], 'fetes.*.date' => ['required', 'date_format:Y-m-d'],
            'fetesClients' => ['in:avenir,tous']], attributes: ['fetes.*.texte' => 'texte', 'fetes.*.sms' => 'texte SMS', 'fetes.*.date' => 'date']);
        $refusees = 0;
        foreach ($this->fetes as $code => $f) {
            if (! isset(Fetes::LISTE[$code])) {
                continue;
            }
            DB::table('whatsapp_modeles')->where('code', $code)->update(['texte' => trim($f['texte']), 'texte_sms' => self::texteSms($f['sms'] ?? null), 'actif' => ! empty($f['actif'])]);
            if (! Fetes::LISTE[$code][4] || $f['date'] === Fetes::date($code)) {
                continue; // fête à date fixe, ou date inchangée
            }
            if ($f['date'] >= today()->toDateString()) {
                Parametres::ecrire("date_$code", $f['date']);
            } else {
                $refusees++;
            }
        }
        Parametres::ecrire('fetes_clients', $this->fetesClients);
        $this->chargerOnglet();
        $refusees ? session()->now('erreur', "Textes enregistrés, mais une date est déjà passée : elle n'a pas été changée.")
            : session()->now('succes', 'Fêtes enregistrées.');
    }

    public function preparerFete(string $code, Fetes $fetes): void
    {
        $this->authorize('whatsapp');
        abort_unless(isset(Fetes::LISTE[$code]), 404);
        $n = $fetes->preparer($code);
        unset($this->compteurs);
        $n ? session()->now('succes', "$n message".($n > 1 ? 's' : '').' préparé'.($n > 1 ? 's' : '').' : '.Fetes::LISTE[$code][0].'.')
            : session()->now('erreur', "Aucun nouveau message : le message est désactivé, ou les clients l'ont déjà reçu.");
    }

    public function render()
    {
        return view('livewire.whatsapp.page', [
            'messages' => in_array($this->onglet, ['attente', 'fetes', 'invalides', 'historique'], true) ? $this->listeMessages() : null,
            'contacts' => $this->onglet === 'contacts' ? $this->listeContacts() : [],
            'titresModeles' => $this->onglet === 'modeles' ? DB::table('whatsapp_modeles')->pluck('titre', 'code') : collect(),
            'nbClientsFetes' => $this->onglet === 'fetes' ? count(Fetes::clients()) : 0,
            'urlParDefaut' => route('client.connexion'),
            'aujourdhui' => Carbon::today(),
            'modeApi' => CloudApi::config() !== null,
        ]);
    }
}
