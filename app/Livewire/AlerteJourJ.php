<?php

namespace App\Livewire;

use App\Models\MessageClient;
use App\Models\Utilisateur;
use App\Services\Messages\MessagesClientsService;
use App\Support\LienReservation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * 📌 Alerte du jour J (ancien alerte_messages.php), en haut de toutes les pages :
 * les demandes « importantes » des clients dont l'événement est aujourd'hui, avec « C'est bon ».
 * Relue chaque minute : l'alerte apparaît à minuit même si la page est restée ouverte.
 */
class AlerteJourJ extends Component
{
    public static function visible(?Utilisateur $u): bool
    {
        return $u !== null && $u->peutVoirUne(['messages', 'salle']);
    }

    public function fait(int $id, MessagesClientsService $messages): void
    {
        abort_unless(self::visible(Auth::user()), 403);
        $m = MessageClient::findOrFail($id);
        $messages->regler($m, Auth::user()->nom ?: Auth::user()->email);
    }

    public function lien(object $d): string
    {
        return Auth::user()->peutVoir('messages') ? route('messages.discussion', $d->id_reservation) : LienReservation::fiche($d->type_service, $d->id_reservation);
    }

    public function render(MessagesClientsService $messages)
    {
        $aujourdhui = $messages->demandesDuJour(today()->toDateString());
        $hier = $messages->demandesDuJour(today()->subDay()->toDateString());

        return view('livewire.alerte-jour-j', [
            'aFaire' => $aujourdhui->whereNull('date_regle')->values(),
            'faites' => $hier->merge($aujourdhui)->whereNotNull('date_regle')->sortBy('date_regle')->values(),
        ]);
    }
}
