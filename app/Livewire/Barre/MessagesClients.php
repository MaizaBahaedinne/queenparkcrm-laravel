<?php

namespace App\Livewire\Barre;

use App\Models\Utilisateur;
use App\Services\Messages\MessagesClientsService;
use Livewire\Component;

/** 💬 Messages des clients non lus (espace client), avec les dernières discussions à traiter. Relu toutes les 30 secondes. */
class MessagesClients extends Component
{
    public static function visible(?Utilisateur $u): bool
    {
        return $u !== null && $u->peutVoir('messages');
    }

    public function render(MessagesClientsService $messages)
    {
        return view('livewire.barre.messages-clients', [
            'nonLus' => MessagesClientsService::nombreNonLus(),
            'discussions' => $messages->discussions(false, '', 6),
        ]);
    }
}
