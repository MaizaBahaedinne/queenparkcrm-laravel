<?php

namespace App\Livewire\Messages;

use App\Exceptions\RegleMetier;
use App\Models\MessageClient;
use App\Models\NoteService;
use App\Models\Reservation;
use App\Services\Messages\MessagesClientsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Discussion avec le client d'un contrat (ancien conversation.php et bloc « messages » de voir_contrat.php) :
 * écrire au client, noter une demande dite au bureau, marquer « important » (rappel le jour J), « C'est bon ».
 * La page se met à jour toute seule pour montrer les nouveaux messages du client.
 */
#[Title('Discussion client')]
class Discussion extends Component
{
    #[Locked]
    public int $reservationId;

    /** 'ecrire' = message au client · 'demande' = demande dite au bureau, notée pour le jour J */
    public string $mode = 'ecrire';

    public string $texte = '';

    /** Services concernés par la demande notée (mode « demande ») */
    public array $servicesDemande = ['salle'];

    public function mount(Reservation $reservation, MessagesClientsService $service): void
    {
        $this->authorize('messages');
        $this->reservationId = $reservation->id;
        $this->servicesDemande = [array_key_first($this->servicesDuContrat($reservation))];
        if (! Auth::user()->estLectureSeule()) {
            $service->marquerVus($reservation, $this->moi());
        }
    }

    private function moi(): string
    {
        return Auth::user()->nom ?: Auth::user()->email;
    }

    private function reservation(): Reservation
    {
        return Reservation::with('salle')->findOrFail($this->reservationId);
    }

    private function message(int $id): MessageClient
    {
        return MessageClient::where('id_reservation', $this->reservationId)->findOrFail($id);
    }

    /** Appelé par le rafraîchissement automatique : les nouveaux messages du client sont vus. */
    public function rafraichir(MessagesClientsService $service): void
    {
        $service->marquerVus($this->reservation(), $this->moi());
    }

    public function envoyer(MessagesClientsService $service): void
    {
        $this->authorize('messages');
        try {
            $this->mode === 'demande'
                ? $service->noterDemande($this->reservation(), $this->texte, $this->moi(), $this->servicesDemande)
                : $service->ecrire($this->reservation(), $this->texte, $this->moi());
        } catch (RegleMetier $ex) {
            $this->addError($ex->champ === 'general' ? 'texte' : $ex->champ, $ex->getMessage());

            return;
        }
        session()->now('succes', $this->mode === 'demande' ? 'Demande notée : elle sera rappelée le jour de l\'événement.' : 'Message envoyé : le client le verra dans son espace.');
        $this->reset('texte', 'mode');
        $this->servicesDemande = [array_key_first($this->servicesDuContrat($this->reservation()))];
        $this->resetValidation();
        $this->dispatch('discussion-envoyee');
    }

    public function traiter(MessagesClientsService $service): void
    {
        $this->authorize('messages');
        if ($service->traiter($this->reservation(), $this->moi())) {
            session()->now('succes', 'Les messages du client sont marqués comme traités.');
        }
    }

    /** @param list<string> $services services concernés (salle, troupe, limousine…) */
    public function important(int $id, bool $important, ?string $note, array $services = ['salle']): void
    {
        $this->authorize('messages');
        try {
            app(MessagesClientsService::class)->important($this->message($id), $important, $note, $this->moi(), $services);
        } catch (RegleMetier $ex) {
            session()->now('erreur', $ex->getMessage());
        }
    }

    public function regler(int $id, MessagesClientsService $service): void
    {
        $this->authorize('messages');
        $service->regler($this->message($id), $this->moi());
    }

    public function render(MessagesClientsService $service)
    {
        $r = $this->reservation();

        return view('livewire.messages.discussion', ['r' => $r, 'messages' => $service->conversation($r), 'servicesContrat' => $this->servicesDuContrat($r)]);
    }

    /**
     * Services réservés sur ce contrat (la salle, puis troupe, limousine… liés), pour choisir à qui s'adresse une demande importante.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private function servicesDuContrat(Reservation $r): array
    {
        $types = Reservation::query()->where('id_contrat_salle', $r->id)->actives()->pluck('type_service')
            ->prepend($r->type_service)->unique()->all();

        return array_intersect_key(NoteService::SERVICES, array_flip($types)) ?: ['salle' => NoteService::SERVICES['salle']];
    }
}
