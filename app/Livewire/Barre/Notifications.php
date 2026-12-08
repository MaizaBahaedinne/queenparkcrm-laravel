<?php

namespace App\Livewire\Barre;

use App\Models\Utilisateur;
use App\Services\Personnel\CentreNotifications;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** 🔔 Cloche de la barre du haut : impayés à 30 jours, pré-réservations qui expirent, WhatsApp à envoyer. Relue chaque minute. */
class Notifications extends Component
{
    public static function visible(?Utilisateur $u): bool
    {
        return $u !== null && ! $u->estServeur() && ! $u->estPartenaire() && $u->peutVoirUne(['salle', 'revenu', 'pre_reservation', 'whatsapp', 'crm']);
    }

    public function render(CentreNotifications $centre)
    {
        $groupes = $centre->pour(Auth::user());

        return view('livewire.barre.notifications', ['groupes' => $groupes, 'total' => array_sum(array_column($groupes, 'total'))]);
    }
}
