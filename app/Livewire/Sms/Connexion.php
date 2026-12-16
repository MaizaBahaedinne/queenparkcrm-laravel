<?php

namespace App\Livewire\Sms;

use App\Services\WhatsApp\Sms;
use App\Support\Telephone;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion du fournisseur SMS (ancien sms_connexion.php) : adresse d'envoi, code, expéditeur, test,
 * destinataires, allumer / éteindre. Réservé aux administrateurs : le code envoie des SMS au nom de Queen Park.
 */
#[Title('Connexion SMS')]
class Connexion extends Component
{
    public string $url = '';

    public string $cle = '';

    public string $expediteur = Sms::EXPEDITEUR;

    public string $formatTel = 'international';

    public string $succes = '';

    public string $methode = 'GET';

    public string $entete = '';

    public string $corps = '';

    public bool $sansEmoji = true;

    public array $categories = [];

    public string $telTest = '';

    public ?string $reponse = null;

    public function mount(): void
    {
        $this->authorize('connexions');
        $c = Sms::reglages();
        $this->url = $c['url'];
        $this->expediteur = $c['expediteur'];
        $this->formatTel = $c['format_tel'];
        $this->succes = $c['succes'];
        $this->methode = $c['methode'];
        $this->entete = $c['entete'];
        $this->corps = $c['corps'];
        $this->sansEmoji = (bool) $c['sans_emoji'];
        $this->categories = array_map(fn ($v) => (bool) $v, array_intersect_key($c['categories'], Sms::CATEGORIES));
    }

    /** Remplit l'adresse et les options pour TunisieSMS ; il reste le code à coller, puis Enregistrer. */
    public function tunisieSms(): void
    {
        $this->authorize('connexions');
        $t = Sms::TUNISIESMS;
        $this->url = $t['url'];
        $this->methode = $t['methode'];
        $this->corps = $t['corps'];
        $this->entete = $t['entete'];
        $this->formatTel = $t['format_tel'];
        $this->succes = $t['succes'];
        $this->expediteur = $t['expediteur'];
        $this->resetValidation();
        session()->now('succes', 'Réglages TunisieSMS remplis, expéditeur « '.$t['expediteur'].' » (le nom validé chez TunisieSMS). Collez le code (clé API) si besoin, puis Enregistrer.');
    }

    public function enregistrer(): void
    {
        $this->authorize('connexions');
        $ancien = Sms::reglages();
        $this->url = trim($this->url);
        $this->corps = trim($this->corps);
        $this->entete = trim($this->entete);
        $this->expediteur = trim($this->expediteur);
        $cle = trim($this->cle);
        $this->validate([
            'url' => ['required', 'regex:#^https?://[^\s<>"\']+$#i', 'max:1000'],
            'methode' => ['in:'.implode(',', array_keys(Sms::METHODES))],
            'formatTel' => ['in:'.implode(',', array_keys(Sms::FORMATS))],
            'expediteur' => ['required', 'max:11'],
            'corps' => [$this->methode === 'GET' ? 'nullable' : 'required', 'max:2000'],
            'entete' => ['nullable', 'max:1000'],
            'succes' => ['nullable', 'max:100'],
        ], [
            'url.regex' => "L'adresse d'envoi doit commencer par https:// (donnée par votre fournisseur SMS).",
            'corps.required' => 'Avec POST, remplissez le corps de la demande.',
            'expediteur.max' => "Le nom d'expéditeur fait de 1 à 11 caractères (ex. Queen park).",
        ], ['url' => "adresse d'envoi", 'expediteur' => "nom d'expéditeur"]);

        $tout = $this->url.' '.$this->corps;
        if (! str_contains($tout, '{to}') || ! str_contains($tout, '{message}')) {
            $this->addError('url', "Mettez {to} à la place du numéro et {message} à la place du texte (dans l'adresse ou dans le corps).");

            return;
        }
        if ($cle === '' && $ancien['cle'] === '') {
            $this->addError('cle', 'Collez le code (clé API) donné par votre fournisseur SMS.');

            return;
        }
        if (! str_contains($tout.$this->entete, '{cle}')) {
            $this->addError('url', "Mettez {cle} à la place du code dans l'adresse, le corps ou l'en-tête (le code lui-même va dans le champ « Code »).");

            return;
        }
        // Adresse changée : le canal s'éteint, à rallumer après un test
        $meme = $this->url === $ancien['url'] && $this->methode === $ancien['methode'] && $this->corps === $ancien['corps'];
        Sms::enregistrer([
            'url' => $this->url, 'methode' => $this->methode, 'corps' => $this->corps, 'entete' => $this->entete,
            'cle' => $cle !== '' ? $cle : $ancien['cle'], 'expediteur' => $this->expediteur, 'format_tel' => $this->formatTel,
            'succes' => trim($this->succes), 'sans_emoji' => $this->sansEmoji, 'actif' => $meme && $ancien['actif'], 'categories' => $ancien['categories'],
        ]);
        $this->cle = '';
        session()->now('succes', 'Réglages enregistrés.');
    }

    public function tester(Sms $sms): void
    {
        $this->authorize('connexions');
        $this->reponse = null;
        $c = Sms::reglages();
        if (! Sms::pret($c)) {
            session()->now('erreur', "Enregistrez d'abord l'adresse et le code.");

            return;
        }
        $tel = Telephone::whatsappAncien($this->telTest);
        if (! $tel) {
            $this->addError('telTest', 'Numéro invalide.');

            return;
        }
        $r = $sms->appel($c, $tel, 'Queen Park : SMS de test. Si vous le recevez, les messages téléphone sont prêts.');
        $this->reponse = $r['reponse'];
        $r['ok'] ? session()->now('succes', "SMS de test envoyé à +$tel. Regardez le téléphone.") : session()->now('erreur', $r['erreur']);
    }

    public function enregistrerDestinataires(): void
    {
        $this->authorize('connexions');
        $c = Sms::reglages();
        foreach (array_keys(Sms::CATEGORIES) as $cat) {
            $c['categories'][$cat] = ! empty($this->categories[$cat]);
        }
        Sms::enregistrer($c);
        session()->now('succes', 'Destinataires enregistrés.');
    }

    public function basculer(): void
    {
        $this->authorize('connexions');
        $c = Sms::reglages();
        if (! Sms::pret($c)) {
            return;
        }
        $c['actif'] = ! $c['actif'];
        Sms::enregistrer($c);
        session()->now('succes', $c['actif'] ? 'Messages téléphone allumés : les prochains messages partiront aussi en SMS.' : 'Messages téléphone éteints.');
    }

    public function render()
    {
        $c = Sms::reglages();

        return view('livewire.sms.connexion', ['pret' => Sms::pret($c), 'actif' => (bool) $c['actif'], 'cleEnregistree' => $c['cle'] !== '']);
    }
}
