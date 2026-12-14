<?php

namespace App\Livewire\Barre;

use App\Models\Utilisateur;
use App\Services\Activite\Push;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * 📱 « Préparer mon téléphone » : à la connexion sur un mobile, demande d'installer l'application,
 * d'autoriser les notifications et la caméra. Tout se passe dans le navigateur (resources/js/preparer-telephone.js) ;
 * ici seulement l'enregistrement de l'abonnement push.
 */
class PreparerTelephone extends Component
{
    public static function visible(?Utilisateur $u): bool
    {
        return $u !== null && ! $u->estPartenaire();
    }

    public function abonner(array $abonnement, ?string $appareil = null, bool $silencieux = false): void
    {
        Push::abonner((int) Auth::id(), $abonnement, $appareil);
    }

    public function render()
    {
        return view('livewire.barre.preparer-telephone', ['clePublique' => Push::actif() ? (string) config('queenpark.push.publique') : '']);
    }
}
