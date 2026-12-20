<?php

namespace App\Livewire\Meta;

use App\Services\Meta\Graph;
use App\Services\Meta\Import;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * 💬 Connexion de la page Facebook et du compte Instagram de Queen Park, et clé de l'IA (Claude).
 * Réservé aux administrateurs : ces clés répondent aux clients au nom de Queen Park.
 */
#[Title('Connexion Facebook & Instagram')]
class Connexion extends Component
{
    public string $pageId = '';

    public string $instagramId = '';

    public string $pageToken = '';

    public string $appSecret = '';

    public string $cleIa = '';

    /** Période de l'import des anciennes conversations, en mois (0 : tout) */
    public int $periode = 3;

    /** Nom de la page et compte Instagram lus chez Meta, si la clé marche */
    public ?array $page = null;

    public function mount(Graph $graph): void
    {
        $this->authorize('connexions');
        $c = Graph::reglages();
        if ($c['verify_token'] === '') {
            $c['verify_token'] = Str::random(32);
            Graph::enregistrer($c);
        }
        $this->pageId = $c['page_id'];
        $this->instagramId = $c['instagram_id'];
        $this->relire($graph);
    }

    private function relire(Graph $graph): void
    {
        $this->page = null;
        $c = Graph::reglages();
        if ($c['page_id'] === '' || $c['page_token'] === '') {
            return;
        }
        // Le jeton dit lui-même à qui il appartient : un jeton de page renvoie la page, un jeton utilisateur la personne
        $moi = $graph->appel('me?fields=id,name&metadata=1');
        if ($moi['ok']) {
            $type = $moi['data']['metadata']['type'] ?? '';
            $id = (string) ($moi['data']['id'] ?? '');
            if ($type !== '' && $type !== 'page') {
                session()->now('erreur', 'Le jeton collé est un jeton utilisateur (celui de '.($moi['data']['name'] ?? 'votre profil').'), pas celui de la page. '
                    .'Dans l\'explorateur de l\'API Graph, demandez « me/accounts » et copiez le access_token de la ligne de la page Queen Park.');

                return;
            }
            if ($type === 'page' && $id !== '' && $id !== $c['page_id']) {
                $c = ['page_id' => $id] + $c; // l'ID saisi n'était pas celui de la page : corrigé avec celui du jeton
                Graph::enregistrer($c);
                $this->pageId = $id;
                session()->now('succes', 'ID de la page corrigé automatiquement : '.$id.' ('.($moi['data']['name'] ?? '').').');
            }
        }
        $r = $graph->appel($c['page_id'].'?fields=name');
        if ($r['ok']) {
            $this->page = $r['data'];
            // Compte Instagram relié à la page : facultatif (absent si aucun compte n'est relié ou si l'ID n'est pas celui d'une page)
            $ig = $graph->appel($c['page_id'].'?fields=instagram_business_account{id,username}');
            if ($ig['ok'] && isset($ig['data']['instagram_business_account'])) {
                $this->page['instagram_business_account'] = $ig['data']['instagram_business_account'];
                if ($c['instagram_id'] === '' && ($id = (string) ($ig['data']['instagram_business_account']['id'] ?? '')) !== '') {
                    Graph::enregistrer(['instagram_id' => $id] + $c); // trouvé tout seul
                    $this->instagramId = $id;
                }
            }
        } else {
            session()->now('erreur', $r['code'] === 190 ? 'Le jeton de la page est expiré ou faux : générez-en un nouveau chez Meta et collez-le ici.' : $r['erreur']);
        }
    }

    public function enregistrer(Graph $graph): void
    {
        $this->authorize('connexions');
        $ancien = Graph::reglages();
        $this->pageId = trim($this->pageId);
        $this->instagramId = trim($this->instagramId);
        $this->validate(['pageId' => ['required', 'regex:/^\d{1,30}$/'], 'instagramId' => ['nullable', 'regex:/^\d{1,30}$/']],
            ['regex' => 'Les identifiants contiennent seulement des chiffres.'], ['pageId' => 'ID de la page', 'instagramId' => 'ID du compte Instagram']);
        $nouveau = [
            'page_token' => preg_replace('/\s+/', '', $this->pageToken) ?: $ancien['page_token'],
            'app_secret' => preg_replace('/\s+/', '', $this->appSecret) ?: $ancien['app_secret'],
            'cle_ia' => preg_replace('/\s+/', '', $this->cleIa) ?: $ancien['cle_ia'],
        ];
        foreach (['page_token' => 'pageToken', 'app_secret' => 'appSecret'] as $cle => $champ) {
            if ($nouveau[$cle] === '') {
                $this->addError($champ, 'Champ obligatoire.');

                return;
            }
        }
        // Page changée : l'assistant s'éteint, à rallumer après vérification
        $meme = $this->pageId === $ancien['page_id'];
        Graph::enregistrer(['page_id' => $this->pageId, 'instagram_id' => $this->instagramId] + $nouveau
            + ['verify_token' => $ancien['verify_token'], 'actif' => $meme && $ancien['actif']]);
        $this->reset('pageToken', 'appSecret', 'cleIa');
        session()->now('succes', 'Réglages enregistrés.');
        $this->relire($graph);
    }

    public function basculer(): void
    {
        $this->authorize('connexions');
        $c = Graph::reglages();
        if (! Graph::pret($c) || $c['cle_ia'] === '') {
            return;
        }
        $c['actif'] = ! $c['actif'];
        Graph::enregistrer($c);
        session()->now('succes', $c['actif'] ? 'Assistant allumé : l\'IA répond maintenant aux messages et aux commentaires.' : 'Assistant éteint : les messages sont gardés, personne ne répond automatiquement.');
    }

    /** Copie les anciennes conversations dans le CRM, sans répondre ; l'IA les relira ensuite pour trouver les prospects. */
    public function importer(Import $import): void
    {
        $this->authorize('connexions');
        $this->validate(['periode' => ['required', 'integer', 'in:0,1,3,6,12']]);
        @set_time_limit(300);
        $b = $import->importer($this->periode);
        if ($b['conversations'] === 0 && $b['erreur'] !== '') {
            session()->now('erreur', 'Import impossible. '.$b['erreur']);

            return;
        }
        session()->now('succes', $b['conversations'].' conversation(s) lue(s) dont '.$b['nouvelles'].' nouvelle(s), '.$b['messages'].' message(s) ajouté(s). Aucune réponse n\'a été envoyée.'
            .($b['a_analyser'] ? ' L\'IA relit '.$b['a_analyser'].' conversation(s) dans les prochaines minutes pour créer les prospects à rappeler.' : '')
            .(Graph::reglages()['cle_ia'] === '' ? ' Ajoutez la clé Claude pour que l\'IA y retrouve les prospects.' : '')
            .($b['erreur'] !== '' ? ' Attention : '.$b['erreur'] : ''));
    }

    public function render()
    {
        $c = Graph::reglages();

        return view('livewire.meta.connexion', [
            'c' => $c, 'pret' => Graph::pret($c) && $c['cle_ia'] !== '',
            'urlWebhook' => route('meta.webhook'),
        ]);
    }
}
