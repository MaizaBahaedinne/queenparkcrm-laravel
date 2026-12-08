<?php

namespace App\Livewire\Emails;

use App\Services\Email\Emails;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * ✉️ Connexion e-mail : la boîte mail du domaine qui envoie les e-mails (OVH MX Plan : ssl0.ovh.net, port 465).
 * Réservée aux administrateurs. Le mot de passe est chiffré sur le serveur, jamais dans la base ni sur GitHub.
 */
#[Title('Connexion e-mail')]
class Connexion extends Component
{
    public string $hote = '';

    public string $port = '';

    public string $adresse = '';

    public string $motDePasse = '';

    public string $nom = '';

    public string $signature = '';

    public string $adresseTest = '';

    public function mount(): void
    {
        $this->authorize('connexions');
        $c = Emails::reglages();
        $this->hote = $c['hote'];
        $this->port = (string) $c['port'];
        $this->adresse = $c['adresse'];
        $this->nom = $c['nom'];
        $this->signature = $c['signature'];
    }

    public function ovh(): void
    {
        $this->authorize('connexions');
        $this->hote = Emails::OVH['hote'];
        $this->port = (string) Emails::OVH['port'];
        $this->resetValidation();
        session()->now('succes', 'Serveur OVH rempli. Mettez l\'adresse de la boîte (ex. contact@queenpark.tn) et son mot de passe, puis Enregistrer.');
    }

    public function enregistrer(): void
    {
        $this->authorize('connexions');
        $ancien = Emails::reglages();
        foreach (['hote', 'port', 'adresse', 'nom'] as $champ) {
            $this->{$champ} = trim($this->{$champ});
        }
        $this->adresse = mb_strtolower($this->adresse);
        $this->validate([
            'hote' => ['required', 'regex:/^[a-z0-9.-]+$/i', 'max:150'],
            'port' => ['required', 'in:465,587,25'],
            'adresse' => ['required', 'email', 'max:150'],
            'motDePasse' => [$ancien['mot_de_passe'] === '' || $this->adresse !== $ancien['adresse'] ? 'required' : 'nullable', 'max:200'],
            'nom' => ['required', 'max:60'],
            'signature' => ['nullable', 'max:500'],
        ], [
            'hote.regex' => 'Le serveur ressemble à ssl0.ovh.net (sans https://).',
            'port.in' => 'Port 465 (SSL, conseillé chez OVH) ou 587.',
            'motDePasse.required' => 'Mettez le mot de passe de cette boîte mail.',
        ], ['hote' => "serveur d'envoi", 'adresse' => 'adresse e-mail', 'motDePasse' => 'mot de passe', 'nom' => "nom d'expéditeur"]);

        Emails::enregistrer([
            'hote' => $this->hote, 'port' => (int) $this->port, 'adresse' => $this->adresse,
            'mot_de_passe' => $this->motDePasse !== '' ? $this->motDePasse : $ancien['mot_de_passe'],
            'nom' => $this->nom, 'signature' => trim($this->signature),
        ]);
        $this->motDePasse = '';
        session()->now('succes', 'Réglages enregistrés. Envoyez un e-mail de test pour vérifier.');
    }

    public function tester(Emails $emails): void
    {
        $this->authorize('connexions');
        $c = Emails::reglages();
        if (! Emails::pret($c)) {
            session()->now('erreur', "Enregistrez d'abord l'adresse et le mot de passe.");

            return;
        }
        $this->validate(['adresseTest' => ['required', 'email']], [], ['adresseTest' => 'adresse de test']);
        try {
            $emails->tester($c, $this->adresseTest);
        } catch (Throwable $e) {
            report($e);
            session()->now('erreur', Emails::expliquer($e->getMessage()));

            return;
        }
        session()->now('succes', "E-mail de test envoyé à {$this->adresseTest}. Regardez la boîte de réception (et les indésirables).");
    }

    public function render()
    {
        $c = Emails::reglages();

        return view('livewire.emails.connexion', ['pret' => Emails::pret($c), 'motDePasseEnregistre' => $c['mot_de_passe'] !== '']);
    }
}
