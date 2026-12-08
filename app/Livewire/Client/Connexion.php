<?php

namespace App\Livewire\Client;

use App\Models\CompteClient;
use App\Support\MotDePasse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts::client')]
#[Title('Espace client')]
class Connexion extends Component
{
    #[Validate('required|string|max:80', as: 'identifiant')]
    public string $identifiant = '';

    #[Validate('required|string', as: 'mot de passe')]
    public string $mot_de_passe = '';

    public function connecter()
    {
        $this->validate();

        $compte = CompteClient::where('identifiant', trim($this->identifiant))->where('actif', true)->first();

        if ($compte?->estBloque()) {
            $minutes = max(1, (int) ceil(now()->diffInSeconds($compte->bloque_jusqu) / 60));
            throw ValidationException::withMessages(['identifiant' => "Trop de tentatives. Réessayez dans {$minutes} minute(s)."]);
        }

        if (! $compte || ! MotDePasse::verifier($this->mot_de_passe, (string) $compte->mot_de_passe)) {
            // 🔒 5 essais ratés → compte bloqué 15 minutes (même règle qu'avant)
            $compte?->enregistrerEchec();
            $this->reset('mot_de_passe');
            throw ValidationException::withMessages(['identifiant' => 'Identifiant ou mot de passe incorrect.']);
        }

        $compte->enregistrerConnexion();
        Auth::guard('client')->login($compte);
        session()->regenerate();

        return $this->redirectRoute($compte->doit_changer ? 'client.mot-de-passe' : 'client.accueil');
    }

    public function render()
    {
        return view('livewire.client.connexion');
    }
}
