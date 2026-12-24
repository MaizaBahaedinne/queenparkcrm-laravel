<?php

namespace App\Livewire\Apporteur;

use App\Models\PartenaireApporteur;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Connexion à l'espace partenaire (hôtels, agences…) : le numéro du partenaire et son code à 6 chiffres,
 * donné par Queen Park. Pas de SMS, pas de mot de passe.
 */
#[Layout('layouts::apporteur')]
#[Title('Espace partenaire')]
class Connexion extends Component
{
    public string $telephone = '';

    public string $code = '';

    public function connecter()
    {
        $this->validate(['telephone' => 'required|string|max:30', 'code' => 'required|string|max:10'], [], ['telephone' => 'numéro', 'code' => 'code d\'accès']);
        $cle = 'espace-partenaire:'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, 20)) {
            throw ValidationException::withMessages(['code' => 'Trop d\'essais. Réessayez dans '.max(1, (int) ceil(RateLimiter::availableIn($cle) / 60)).' minute(s).']);
        }
        RateLimiter::hit($cle, 600);

        $numero = ContratsClient::normaliser($this->telephone);
        $p = $numero ? PartenaireApporteur::firstWhere('telephone', $numero) : null;
        if (! $p || ! $p->actif) {
            throw ValidationException::withMessages(['telephone' => "Ce numéro n'est pas celui d'un partenaire Queen Park. Contactez-nous."]);
        }
        if ($p->estBloque()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($p->bloque_jusqu) / 60));
            throw ValidationException::withMessages(['code' => "Trop de tentatives. Réessayez dans {$minutes} minute(s), ou contactez Queen Park."]);
        }
        if (! $p->verifierCode($this->code)) {
            $p->enregistrerEchec();
            $this->reset('code');
            throw ValidationException::withMessages(['code' => 'Code incorrect.']);
        }

        $p->enregistrerConnexion();
        Auth::guard('apporteur')->login($p);
        session()->regenerate();

        return $this->redirectRoute('apporteur.accueil');
    }

    public function render()
    {
        return view('livewire.apporteur.connexion', ['societe' => config('queenpark.societe')]);
    }
}
