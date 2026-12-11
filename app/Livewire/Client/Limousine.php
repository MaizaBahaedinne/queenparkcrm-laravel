<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\EspaceClient\EspaceClientService;
use App\Support\TrajetLimousine;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Le couple met sa localisation comme point 1, 2… du trajet de sa limousine (ancien espace_client/limousine.php). */
#[Layout('layouts::client')]
#[Title('Trajet de la limousine')]
class Limousine extends Component
{
    #[Locked]
    public int $limousineId;

    public function mount(int $limousine): void
    {
        $this->limousineId = $limousine;
        abort_unless($this->limousine !== null, 404);
    }

    private function idContrat(): int
    {
        /** @var EspaceClient $compte */
        $compte = Auth::guard('client')->user();

        return (int) $compte->id_reservation;
    }

    #[Computed]
    public function limousine(): ?Reservation
    {
        return app(EspaceClientService::class)->limousine($this->idContrat(), $this->limousineId);
    }

    /** @return array{ok: bool} */
    public function placer(int $point, float $lat, float $lng): array
    {
        try {
            $n = app(EspaceClientService::class)->placerPoint($this->idContrat(), $this->limousineId, $point, $lat, $lng);
        } catch (RegleMetier $e) {
            session()->now('erreur', $e->getMessage());

            return ['ok' => false];
        }
        unset($this->limousine);
        session()->now('succes', "Localisation du point $n enregistrée. Le chauffeur la recevra le jour de la fête.");

        return ['ok' => true];
    }

    public function render()
    {
        $l = $this->limousine ?? abort(404);
        $t = TrajetLimousine::depuis($l);

        return view('livewire.client.limousine', ['trajet' => $t, 'nbPoints' => max(2, count($t->etapes))]);
    }
}
