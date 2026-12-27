<?php

namespace App\Livewire\Barre;

use App\Models\Utilisateur;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Avatar et menu du compte (barre du haut) : mon profil (nom, photo — ancien « Modifier Profil »),
 * mon mot de passe, déconnexion.
 */
class Profil extends Component
{
    use WithFileUploads;

    /** profil · mot_de_passe */
    public ?string $fenetre = null;

    public string $nom = '';

    public $photo = null;

    public string $actuel = '';

    public string $nouveau = '';

    public string $nouveau_confirmation = '';

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    public function ouvrir(string $fenetre): void
    {
        abort_unless(in_array($fenetre, ['profil', 'mot_de_passe'], true), 404);
        $this->resetValidation();
        $this->reset('photo', 'actuel', 'nouveau', 'nouveau_confirmation');
        $this->nom = (string) $this->moi()->nom;
        $this->fenetre = $fenetre;
    }

    public function fermer(): void
    {
        $this->fenetre = null;
        $this->reset('photo', 'actuel', 'nouveau', 'nouveau_confirmation');
        $this->resetValidation();
    }

    public function enregistrerProfil(): void
    {
        $this->validate([
            'nom' => ['required', 'string', 'max:100'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], attributes: ['nom' => __('nom'), 'photo' => __('photo')]);
        $u = $this->moi();
        $u->nom = trim($this->nom);
        if ($this->photo) {
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$this->photo->getMimeType()] ?? null;
            if (! $ext || ! @getimagesize($this->photo->getRealPath())) {
                $this->addError('photo', __('La photo doit être une vraie image (JPG, PNG, WEBP).'));

                return;
            }
            $ancienne = basename((string) $u->photo);
            $fichier = 'avatar_'.$u->id.'_'.Str::random(8).'.'.$ext;
            Storage::disk('avatars')->putFileAs('', $this->photo, $fichier);
            $u->photo = $fichier;
            if ($ancienne !== '' && $ancienne !== $fichier) {
                Storage::disk('avatars')->delete($ancienne);
            }
        }
        $u->save();
        $this->fermer();
        session()->now('succes-profil', __('Profil enregistré.'));
    }

    public function retirerPhoto(): void
    {
        $u = $this->moi();
        if ($u->photo) {
            Storage::disk('avatars')->delete(basename($u->photo));
            $u->forceFill(['photo' => null])->save();
        }
    }

    public function changerMotDePasse(): void
    {
        $this->validate([
            'actuel' => ['required', 'string'],
            'nouveau' => ['required', 'string', 'confirmed', Password::min(8)],
        ], attributes: ['actuel' => __('mot de passe actuel'), 'nouveau' => __('nouveau mot de passe')]);
        $u = $this->moi();
        if (! Hash::check($this->actuel, $u->mot_de_passe)) {
            $this->addError('actuel', __('Le mot de passe actuel est faux.'));

            return;
        }
        $u->forceFill(['mot_de_passe' => Hash::make($this->nouveau)])->save();
        $this->fermer();
        session()->now('succes-profil', __('Mot de passe changé.'));
    }

    public function render()
    {
        return view('livewire.barre.profil', ['u' => $this->moi()]);
    }
}
