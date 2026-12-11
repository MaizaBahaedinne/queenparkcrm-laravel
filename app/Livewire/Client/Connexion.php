<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Models\EspaceClient;
use App\Services\EspaceClient\CodesConnexion;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion à l'espace client avec le numéro de téléphone :
 *  1. le numéro (celui d'un contrat : téléphone 1, 2, 3 ou WhatsApp) ;
 *  2. le mot de passe ; ou, la première fois (et « mot de passe oublié »), un code reçu par WhatsApp / SMS ;
 *  3. après le code : le client choisit son mot de passe.
 */
#[Layout('layouts::client')]
#[Title('Espace client')]
class Connexion extends Component
{
    /** telephone | mot_de_passe | code | nouveau */
    #[Locked]
    public string $etape = 'telephone';

    #[Locked]
    public string $numero = '';

    /** Le code a été vérifié : le client peut choisir son mot de passe. */
    #[Locked]
    public bool $codeVerifie = false;

    #[Locked]
    public string $canal = '';

    public string $telephone = '';

    public string $mot_de_passe = '';

    public string $code = '';

    public string $nouveau = '';

    public string $nouveau_confirmation = '';

    private function limiter(string $cle, int $max): void
    {
        $cle = 'espace-client:'.$cle.':'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, $max)) {
            throw ValidationException::withMessages([$this->etape === 'telephone' ? 'telephone' : 'code' => 'Trop d\'essais. Réessayez dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60)).' minute(s).']);
        }
        RateLimiter::hit($cle, 600);
    }

    /** Étape 1 : le numéro. */
    public function continuer(ContratsClient $contrats): void
    {
        $this->validate(['telephone' => 'required|string|max:30'], [], ['telephone' => 'numéro de téléphone']);
        $this->limiter('numero', 20);
        $numero = ContratsClient::normaliser($this->telephone);
        if ($numero === null) {
            throw ValidationException::withMessages(['telephone' => 'Tapez un numéro tunisien à 8 chiffres.']);
        }
        if (! $contrats->existe($numero)) {
            throw ValidationException::withMessages(['telephone' => "Ce numéro n'est lié à aucun contrat Queen Park. Utilisez le numéro donné lors de la réservation, ou contactez-nous."]);
        }
        $this->numero = $numero;
        $compte = EspaceClient::firstWhere('telephone', $numero);
        if ($compte?->aUnMotDePasse()) {
            $this->etape = 'mot_de_passe';

            return;
        }
        $this->envoyerCode();
    }

    /** Première connexion ou mot de passe oublié : un code part par WhatsApp / SMS. */
    public function envoyerCode(): void
    {
        abort_if($this->numero === '', 400);
        try {
            $this->canal = app(CodesConnexion::class)->envoyer($this->numero, request()->ip());
        } catch (RegleMetier $e) {
            $this->etape === 'telephone'
                ? $this->addError('telephone', $e->getMessage())
                : $this->addError('code', $e->getMessage());

            return;
        }
        $this->reset('code');
        $this->resetErrorBag();
        $this->etape = 'code';
    }

    /** Étape 2 : le mot de passe. */
    public function connecter()
    {
        abort_if($this->numero === '', 400);
        $this->validate(['mot_de_passe' => 'required|string'], [], ['mot_de_passe' => 'mot de passe']);
        $compte = EspaceClient::firstWhere('telephone', $this->numero);

        if ($compte?->estBloque()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($compte->bloque_jusqu) / 60));
            throw ValidationException::withMessages(['mot_de_passe' => "Trop de tentatives. Réessayez dans {$minutes} minute(s), ou demandez un code."]);
        }
        if (! $compte || ! $compte->aUnMotDePasse() || ! Hash::check($this->mot_de_passe, (string) $compte->mot_de_passe)) {
            $compte?->enregistrerEchec();
            $this->reset('mot_de_passe');
            throw ValidationException::withMessages(['mot_de_passe' => 'Mot de passe incorrect.']);
        }

        return $this->ouvrirSession($compte);
    }

    /** Étape 2 bis : le code reçu. */
    public function verifierCode(): void
    {
        abort_if($this->numero === '', 400);
        $this->validate(['code' => 'required|string|max:10'], [], ['code' => 'code']);
        $this->limiter('code', 30);
        try {
            app(CodesConnexion::class)->verifier($this->numero, $this->code);
        } catch (RegleMetier $e) {
            $this->addError('code', $e->getMessage());

            return;
        }
        $this->codeVerifie = true;
        $this->etape = 'nouveau';
        $this->resetErrorBag();
    }

    /** Étape 3 : le mot de passe choisi, puis connexion. */
    public function choisirMotDePasse()
    {
        abort_unless($this->codeVerifie && $this->numero !== '', 403);
        $this->validate(['nouveau' => 'required|string|min:8|max:100|confirmed'], [
            'nouveau.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'nouveau.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ], ['nouveau' => 'mot de passe']);

        $compte = EspaceClient::firstOrNew(['telephone' => $this->numero]);
        $compte->forceFill(['mot_de_passe' => Hash::make($this->nouveau)])->save();

        return $this->ouvrirSession($compte);
    }

    public function changerDeNumero(): void
    {
        $this->reset();
    }

    private function ouvrirSession(EspaceClient $compte)
    {
        $compte->enregistrerConnexion();
        Auth::guard('client')->login($compte);
        session()->regenerate();

        return $this->redirectRoute('client.accueil');
    }

    public function render()
    {
        return view('livewire.client.connexion');
    }
}
