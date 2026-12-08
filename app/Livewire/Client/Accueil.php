<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Models\CompteClient;
use App\Services\EspaceClient\EspaceClientService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Accueil de l'espace client (ancien espace_client/index.php) : toujours SON contrat.
 * Compte à rebours, lignes du contrat, paiements, discussion avec Queen Park (texte, photos, vidéos), contact.
 */
#[Layout('layouts::client')]
#[Title('Mon contrat')]
class Accueil extends Component
{
    private function idContrat(): int
    {
        /** @var CompteClient $compte */
        $compte = Auth::guard('client')->user();

        return (int) $compte->id_reservation;
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function donnees(): array
    {
        return app(EspaceClientService::class)->contrat($this->idContrat());
    }

    #[Computed]
    public function discussion(): Collection
    {
        return app(EspaceClientService::class)->discussion($this->idContrat());
    }

    /** Limousines à venir du contrat : le couple peut donner sa localisation. */
    #[Computed]
    public function limousines(): Collection
    {
        $d = $this->donnees;
        $lignes = $d['annule'] ? $d['services'] : $d['services']->concat([$d['contrat']]);

        return $lignes->filter(fn ($l) => $l->type_service === 'limousine' && $l->date_reservation->gte(today()) && ! $l->estAnnulee())->values();
    }

    /**
     * Appelé par le formulaire après l'envoi des fichiers.
     *
     * @param  list<string>  $jetons
     * @return array{ok: bool, erreur?: string}
     */
    public function ecrire(string $texte, array $jetons = []): array
    {
        try {
            app(EspaceClientService::class)->ecrire($this->idContrat(), $texte, array_values(array_filter(array_map('strval', $jetons))));
        } catch (RegleMetier $e) {
            return ['ok' => false, 'erreur' => $e->getMessage()];
        }
        unset($this->discussion);

        return ['ok' => true];
    }

    public function render()
    {
        return view('livewire.client.accueil');
    }
}
