<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Livewire\Client\Concerns\ContratOuvert;
use App\Services\EspaceClient\EspaceClientService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Messagerie avec Queen Park (texte, photos, vidéos), pour le contrat choisi. */
#[Layout('layouts::client')]
#[Title('Messagerie')]
class Messagerie extends Component
{
    use ContratOuvert;

    #[Computed]
    public function discussion(): Collection
    {
        return app(EspaceClientService::class)->discussion($this->idContrat());
    }

    protected function apresChoixContrat(): void
    {
        unset($this->discussion);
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
        \App\Services\EspaceClient\Journal::action('message', $jetons ? 'avec fichier' : null, $this->idContrat());

        return ['ok' => true];
    }

    public function render()
    {
        return view('livewire.client.messagerie');
    }
}
