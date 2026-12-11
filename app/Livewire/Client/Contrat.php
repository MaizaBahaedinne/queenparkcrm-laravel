<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Services\EspaceClient\EspaceClientService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Un contrat du client (ancien espace_client/index.php) : compte à rebours, lignes du contrat, services, paiements, contact.
 * Ouvrir un contrat le choisit aussi pour la messagerie, les documents et la préparation.
 */
#[Layout('layouts::client')]
#[Title('Mon contrat')]
class Contrat extends Component
{
    use ContratOuvert;

    public function mount(int $contrat): void
    {
        abort_unless($this->compte()->ouvrirContrat($contrat), 404);
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function donnees(): array
    {
        return app(EspaceClientService::class)->contrat($this->idContrat());
    }

    /** Limousines à venir du contrat : le couple peut donner sa localisation. */
    #[Computed]
    public function limousines(): Collection
    {
        $d = $this->donnees;
        $lignes = $d['annule'] ? $d['services'] : $d['services']->concat([$d['contrat']]);

        return $lignes->filter(fn ($l) => $l->type_service === 'limousine' && $l->date_reservation->gte(today()) && ! $l->estAnnulee())->values();
    }

    public function render()
    {
        return view('livewire.client.contrat');
    }
}
