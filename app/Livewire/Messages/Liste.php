<?php

namespace App\Livewire\Messages;

use App\Models\MessageClient;
use App\Services\Messages\MessagesClientsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Discussions avec les clients (ancien messages_clients.php) : « à traiter » (messages non lus, demandes importantes)
 * ou toutes, recherche, et les demandes importantes des événements d'aujourd'hui avec « C'est bon ».
 */
#[Title('Messages clients')]
class Liste extends Component
{
    use WithPagination;

    #[Url(except: false)]
    public bool $tous = false;

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    public function mount(): void
    {
        $this->authorize('messages');
    }

    public function voir(bool $tous): void
    {
        $this->tous = $tous;
        $this->resetPage();
    }

    public function updatedRecherche(): void
    {
        $this->resetPage();
    }

    public function regler(int $id, MessagesClientsService $service): void
    {
        $this->authorize('messages');
        if ($service->regler(MessageClient::findOrFail($id), Auth::user()->nom ?: Auth::user()->email)) {
            session()->now('succes', "C'est noté : la demande est faite.");
        }
    }

    public function render(MessagesClientsService $service)
    {
        return view('livewire.messages.liste', [
            'discussions' => $service->discussions($this->tous, $this->recherche),
            'duJour' => $service->demandesDuJour(today()->toDateString()),
            'nonLus' => MessagesClientsService::nombreNonLus(),
        ]);
    }
}
