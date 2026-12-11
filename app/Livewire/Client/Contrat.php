<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\Reservation;
use App\Models\Satisfaction;
use App\Services\EspaceClient\ContratsClient;
use App\Services\EspaceClient\EspaceClientService;
use App\Services\JourJ\JourJService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Un contrat du client, affiché à part même s'il est lié à un contrat de salle (limousine, troupe, artiste, photographe) :
 * tous ses détails, ses paiements ; pour une salle, les entrées, les retours et l'évaluation à chaud de la soirée.
 * Ouvrir un contrat le choisit aussi (son contrat de salle, pour un service lié) pour la messagerie, les documents, la préparation.
 */
#[Layout('layouts::client')]
#[Title('Mon contrat')]
class Contrat extends Component
{
    use ContratOuvert;

    #[Locked]
    public int $affiche = 0;

    public function mount(int $contrat, ContratsClient $contrats): void
    {
        $r = Reservation::find($contrat) ?? abort(404);
        abort_unless($contrats->peutVoir((string) $this->compte()->telephone, $r), 404);
        $this->compte()->ouvrirContrat((int) ($r->id_contrat_salle ?: $r->id));
        $this->affiche = $r->id;
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function donnees(): array
    {
        return app(EspaceClientService::class)->fiche($this->affiche);
    }

    /** Soirée d'un contrat de salle (à partir du jour J) : entrées avec ce qui a été consommé et rendu, évaluation à chaud. */
    #[Computed]
    public function soiree(): ?array
    {
        $c = $this->donnees['contrat'];
        if (! EspaceClientService::jourJOuvert($c)) {
            return null;
        }
        $jourJ = app(JourJService::class);
        /** @var ?Satisfaction $evaluation */
        $evaluation = $jourJ->evaluation($c);

        return ['entrees' => $jourJ->entrees($c), 'evaluation' => $evaluation];
    }

    /** Limousine à venir : le couple peut donner sa localisation. */
    #[Computed]
    public function limousine(): ?Reservation
    {
        $c = $this->donnees['contrat'];

        return $c->type_service === 'limousine' && $c->date_reservation->gte(today()) && ! $c->estAnnulee() ? $c : null;
    }

    public function render()
    {
        return view('livewire.client.contrat');
    }
}
