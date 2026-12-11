<?php

namespace App\Livewire\Client;

use App\Models\EspaceClient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Changer le mot de passe de l'espace client (mot de passe oublié : un code depuis la page de connexion). */
#[Layout('layouts::client')]
#[Title('Mot de passe')]
class MotDePasse extends Component
{
    public string $actuel = '';

    public string $nouveau = '';

    public string $nouveau_confirmation = '';

    public function enregistrer()
    {
        $this->validate([
            'actuel' => 'required|string',
            'nouveau' => 'required|string|min:8|max:100|confirmed|different:actuel',
        ], [
            'nouveau.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'nouveau.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
            'nouveau.different' => "Choisissez un mot de passe différent de l'ancien.",
        ], ['actuel' => 'mot de passe actuel', 'nouveau' => 'nouveau mot de passe']);

        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();
        if (! Hash::check($this->actuel, (string) $compte->mot_de_passe)) {
            throw ValidationException::withMessages(['actuel' => 'Le mot de passe actuel est incorrect.']);
        }

        $compte->forceFill(['mot_de_passe' => Hash::make($this->nouveau)])->save();
        session()->regenerate();
        session()->flash('succes', 'Mot de passe changé.');

        return $this->redirectRoute('client.accueil');
    }

    public function render()
    {
        return view('livewire.client.mot-de-passe');
    }
}
