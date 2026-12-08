<?php

namespace App\Livewire\WhatsApp;

use App\Services\WhatsApp\CloudApi;
use App\Support\Telephone;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion à l'API WhatsApp Cloud de Meta (ancien whatsapp_connexion.php) : clé, test, textes approuvés, envoi automatique.
 * Réservé aux administrateurs : la clé envoie des messages au nom de Queen Park.
 */
#[Title('Connexion WhatsApp')]
class Connexion extends Component
{
    public string $phoneNumberId = '';

    public string $wabaId = '';

    public string $token = '';

    public string $telTest = '';

    /** Nom et numéro vérifiés chez Meta, si la clé marche */
    public ?array $numero = null;

    public function mount(CloudApi $api): void
    {
        $this->authorize('connexions');
        $c = CloudApi::reglages();
        $this->phoneNumberId = $c['phone_number_id'];
        $this->wabaId = $c['waba_id'];
        $this->relire($api);
    }

    /** Vérifie la clé chez Meta et relit l'état des textes envoyés. */
    private function relire(CloudApi $api): void
    {
        $this->numero = null;
        $c = CloudApi::reglages();
        if (! CloudApi::pret($c)) {
            return;
        }
        $r = $api->appel($c, $c['phone_number_id'].'?fields=display_phone_number,verified_name');
        if ($r['ok']) {
            $this->numero = $r['data'];
            if ($e = $api->actualiser($c)) {
                session()->now('erreur', $e);
            }
        } elseif (! session()->has('erreur')) {
            session()->now('erreur', $r['code'] === 190 ? 'La clé (token) est expirée ou fausse : générez-en une nouvelle chez Meta et collez-la ici.' : $r['erreur']);
        }
    }

    public function enregistrer(CloudApi $api): void
    {
        $this->authorize('connexions');
        $ancien = CloudApi::reglages();
        $this->phoneNumberId = trim($this->phoneNumberId);
        $this->wabaId = trim($this->wabaId);
        $token = preg_replace('/\s+/', '', $this->token);
        $this->validate(['phoneNumberId' => ['required', 'regex:/^\d{1,30}$/'], 'wabaId' => ['required', 'regex:/^\d{1,30}$/']],
            ['regex' => 'Les identifiants contiennent seulement des chiffres.'], ['phoneNumberId' => 'Phone Number ID', 'wabaId' => 'ID du compte']);
        if ($token === '' && $ancien['token'] === '') {
            $this->addError('token', "Collez le token d'accès.");

            return;
        }
        // Numéro ou compte changé : l'envoi automatique s'éteint, à rallumer après un test
        $meme = $this->phoneNumberId === $ancien['phone_number_id'] && $this->wabaId === $ancien['waba_id'];
        CloudApi::enregistrer(['token' => $token ?: $ancien['token'], 'phone_number_id' => $this->phoneNumberId, 'waba_id' => $this->wabaId, 'actif' => $meme && $ancien['actif']]);
        $this->token = '';
        session()->now('succes', 'Réglages enregistrés.');
        $this->relire($api);
    }

    public function tester(CloudApi $api): void
    {
        $this->authorize('connexions');
        $c = CloudApi::reglages();
        $tel = Telephone::whatsappAncien($this->telTest);
        if (! $tel) {
            $this->addError('telTest', 'Numéro invalide.');

            return;
        }
        $r = $api->appel($c, $c['phone_number_id'].'/messages', ['messaging_product' => 'whatsapp', 'to' => $tel, 'type' => 'template',
            'template' => ['name' => 'hello_world', 'language' => ['code' => 'en_US']]]);
        $r['ok'] ? session()->now('succes', "Message de test envoyé à +$tel. Regardez WhatsApp.") : session()->now('erreur', $r['erreur']);
    }

    /** Envoie à Meta un texte ($code), ou « tous » ceux qui ne sont pas à jour. */
    public function soumettre(string $code, CloudApi $api): void
    {
        $this->authorize('connexions');
        $c = CloudApi::reglages();
        if (! CloudApi::pret($c)) {
            return;
        }
        $meta = CloudApi::modelesMeta($c);
        $n = 0;
        foreach ($this->modeles() as $m) {
            $t = $meta[$m->code] ?? null;
            $aJour = $t && $t['texte'] === CloudApi::normaliser($m->texte) && $t['statut'] !== 'REJECTED';
            if ($code === 'tous' ? $aJour : $m->code !== $code) {
                continue;
            }
            if ($e = $api->soumettre($c, $m)) {
                session()->now('erreur', $m->titre.' : '.$e);

                return;
            }
            $n++;
        }
        session()->now('succes', $n.($n > 1 ? ' textes envoyés' : ' texte envoyé')." à Meta. La réponse peut prendre jusqu'à 24 heures.");
    }

    public function basculer(CloudApi $api): void
    {
        $this->authorize('connexions');
        $c = CloudApi::reglages();
        if (! CloudApi::pret($c) || (! $c['actif'] && ! CloudApi::approuves($c))) {
            return;
        }
        $c['actif'] = ! $c['actif'];
        CloudApi::enregistrer($c);
        if ($c['actif']) {
            $b = $api->envoyerEnAttente(30);
            session()->now('succes', 'Envoi automatique allumé : '.$b['envoyes'].' message(s) envoyé(s), les prochains partiront tout seuls.'.($b['erreur'] ? ' Arrêté : '.$b['erreur'] : ''));
        } else {
            session()->now('succes', 'Envoi automatique éteint : retour au mode manuel.');
        }
    }

    private function modeles()
    {
        return DB::table('whatsapp_modeles')->whereNotIn('code', CloudApi::SANS_MODELE)
            ->orderByRaw("code LIKE 'fete\\_%' DESC")->orderBy('code')->get();
    }

    public function render()
    {
        $c = CloudApi::reglages();
        $meta = CloudApi::modelesMeta($c);
        $approuves = CloudApi::approuves($c);
        $lignes = $this->modeles()->map(function ($m) use ($meta) {
            $t = $meta[$m->code] ?? null;
            $change = $t && $t['texte'] !== CloudApi::normaliser($m->texte);
            $etat = match (true) {
                ! $t => ['Pas envoyé', 'bg-gray-100 text-gray-600'],
                $change => ['Texte modifié', 'bg-amber-100 text-amber-800'],
                default => ['APPROVED' => ['Approuvé', 'bg-emerald-100 text-emerald-800'], 'PENDING' => ['En attente', 'bg-sky-100 text-sky-800'],
                    'REJECTED' => ['Refusé', 'bg-red-100 text-red-800']][$t['statut']] ?? [$t['statut'], 'bg-gray-100 text-gray-600'],
            };

            return (object) ['code' => $m->code, 'titre' => $m->titre, 'etat' => $etat, 'raison' => $t && ! $change ? ($t['raison'] ?? '') : '',
                'aEnvoyer' => ! $t || $change || $t['statut'] === 'REJECTED'];
        });

        return view('livewire.whatsapp.connexion', [
            'pret' => CloudApi::pret($c), 'actif' => (bool) $c['actif'], 'tokenEnregistre' => $c['token'] !== '',
            'lignes' => $lignes, 'nbApprouves' => count($approuves),
            'enAttente' => CloudApi::pret($c) ? CloudApi::nombreEnvoyables($c) : 0,
        ]);
    }
}
