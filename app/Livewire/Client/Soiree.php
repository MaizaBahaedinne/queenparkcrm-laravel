<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Http\Middleware\DemoEspaceClient;
use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\EspaceClientService;
use App\Services\JourJ\JourJService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * « Votre soirée » (ancien espace_client/jour_j.php), ouverte à partir du jour de l'événement :
 * l'équipe à votre service, les entrées reçues, votre avis (après la soirée), l'évaluation & décharge.
 */
#[Layout('layouts::client')]
#[Title('Votre soirée')]
class Soiree extends Component
{
    public int $noteSalle = 0;

    public int $noteService = 0;

    public string $reclamation = '';

    public function mount(): void
    {
        // ouverte à partir du jour de l'événement ; en démo (écran de la remise du contrat), montrée en aperçu
        abort_unless(EspaceClientService::jourJOuvert($this->contrat) || DemoEspaceClient::actif(), 404);
        if ($a = app(EspaceClientService::class)->avis($this->contrat->id)) {
            $this->noteSalle = (int) $a->note_salle;
            $this->noteService = (int) $a->note_service;
            $this->reclamation = (string) $a->reclamation;
        }
    }

    #[Computed]
    public function contrat(): Reservation
    {
        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();

        return Reservation::with('salle')->findOrFail($compte->id_reservation);
    }

    public function donnerAvis(): void
    {
        try {
            app(EspaceClientService::class)->donnerAvis($this->contrat, $this->noteSalle, $this->noteService, $this->reclamation);
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        $this->resetErrorBag();
        session()->now('succes', 'Merci, votre avis est enregistré.');
    }

    public function render(JourJService $jourJ)
    {
        $c = $this->contrat;

        return view('livewire.client.soiree', [
            'equipe' => $jourJ->equipe($c), 'entrees' => $jourJ->entrees($c), 'evaluation' => $jourJ->evaluation($c),
            'finie' => EspaceClientService::soireeFinie($c),
        ]);
    }
}
