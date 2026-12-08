<?php

namespace App\Livewire\Personnel;

use App\Models\Utilisateur;
use App\Support\MotDePasse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts::invite')]
#[Title('Connexion')]
class Connexion extends Component
{
    /** 🔒 QA R16 : 5 essais ratés → 15 minutes d'attente (par e-mail et adresse IP). */
    public const ESSAIS_MAX = 5;

    public const SECONDES_BLOCAGE = 900;

    #[Validate('required|email', as: 'e-mail')]
    public string $email = '';

    #[Validate('required|string', as: 'mot de passe')]
    public string $mot_de_passe = '';

    public function connecter()
    {
        $this->validate();

        $cle = 'connexion-personnel:'.mb_strtolower(trim($this->email)).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($cle, self::ESSAIS_MAX)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($cle) / 60));
            throw ValidationException::withMessages(['email' => "Trop de tentatives. Réessayez dans {$minutes} minute(s)."]);
        }

        $utilisateur = Utilisateur::where('email', trim($this->email))->first();

        if (! $utilisateur || ! MotDePasse::verifier($this->mot_de_passe, (string) $utilisateur->mot_de_passe)) {
            RateLimiter::hit($cle, self::SECONDES_BLOCAGE);
            $this->reset('mot_de_passe');
            throw ValidationException::withMessages(['email' => 'E-mail ou mot de passe incorrect.']);
        }

        RateLimiter::clear($cle);

        if (MotDePasse::doitEtreRehache((string) $utilisateur->mot_de_passe)) {
            $utilisateur->forceFill(['mot_de_passe' => Hash::make($this->mot_de_passe)])->save();
        }

        Auth::guard('web')->login($utilisateur);
        session()->regenerate();

        return $this->redirectIntended(route('accueil'));
    }

    public function render()
    {
        return view('livewire.personnel.connexion');
    }
}
