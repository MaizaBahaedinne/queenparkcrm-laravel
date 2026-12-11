<?php

namespace App\Livewire\Client;

use App\Models\EspaceClient;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion à l'espace client :
 *  1. le numéro (celui d'un contrat : téléphone 1, 2, 3 ou WhatsApp) ;
 *  2. le code d'accès à 6 chiffres de ce numéro, donné par Queen Park (message du contrat, ou l'équipe le lit sur la fiche).
 */
#[Layout('layouts::client')]
#[Title('Espace client')]
class Connexion extends Component
{
    /** telephone | code */
    #[Locked]
    public string $etape = 'telephone';

    #[Locked]
    public string $numero = '';

    public string $telephone = '';

    public string $code = '';

    private function limiter(string $cle, int $max, string $champ): void
    {
        $cle = 'espace-client:'.$cle.':'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, $max)) {
            throw ValidationException::withMessages([$champ => 'Trop d\'essais. Réessayez dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60)).' minute(s).']);
        }
        RateLimiter::hit($cle, 600);
    }

    /** Étape 1 : le numéro. */
    public function continuer(ContratsClient $contrats): void
    {
        $this->validate(['telephone' => 'required|string|max:30'], [], ['telephone' => 'numéro de téléphone']);
        $this->limiter('numero', 20, 'telephone');
        $numero = ContratsClient::normaliser($this->telephone);
        if ($numero === null) {
            throw ValidationException::withMessages(['telephone' => 'Tapez un numéro tunisien à 8 chiffres.']);
        }
        if (! $contrats->existe($numero)) {
            throw ValidationException::withMessages(['telephone' => "Ce numéro n'est lié à aucun contrat Queen Park. Utilisez le numéro donné lors de la réservation, ou contactez-nous."]);
        }
        // Le compte (et son code) existe dès maintenant : l'équipe peut le lire et le donner au client
        EspaceClient::pourTelephone($numero);
        $this->numero = $numero;
        $this->etape = 'code';
        $this->resetErrorBag();
    }

    /** Étape 2 : le code d'accès. */
    public function connecter()
    {
        abort_if($this->numero === '', 400);
        $this->validate(['code' => 'required|string|max:10'], [], ['code' => 'code d\'accès']);
        $this->limiter('code', 30, 'code');
        $compte = EspaceClient::firstWhere('telephone', $this->numero) ?? abort(400);

        if ($compte->estBloque()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($compte->bloque_jusqu) / 60));
            throw ValidationException::withMessages(['code' => "Trop de tentatives. Réessayez dans {$minutes} minute(s), ou contactez Queen Park."]);
        }
        if (! $compte->verifierCode($this->code)) {
            $compte->enregistrerEchec();
            $this->reset('code');
            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }

        $compte->enregistrerConnexion();
        Auth::guard('client')->login($compte);
        session()->regenerate();

        return $this->redirectRoute('client.accueil');
    }

    public function changerDeNumero(): void
    {
        $this->reset();
    }

    public function render()
    {
        return view('livewire.client.connexion', ['societe' => config('queenpark.societe')]);
    }
}
