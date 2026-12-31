<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\Reservation;
use App\Services\EspaceClient\EspaceClientService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Avis du couple sur chacune de ses fêtes passées (salle et service), avec une réclamation facultative. */
#[Layout('layouts::client')]
#[Title('Mes avis')]
class Avis extends Component
{
    use ContratOuvert;

    #[Locked]
    public ?int $edite = null;

    public int $noteSalle = 0;

    public int $noteService = 0;

    public string $reclamation = '';

    /** Fêtes de salle terminées, la plus récente d'abord, avec l'avis déjà donné. */
    #[Computed]
    public function fetes(): Collection
    {
        $fetes = $this->mesContrats()->filter(fn (Reservation $r) => $r->type_service === 'salle' && ! $r->estAnnulee() && EspaceClientService::soireeFinie($r))
            ->sortByDesc('date_reservation')->values();
        $avis = DB::table('clients_avis')->whereIn('id_reservation', $fetes->pluck('id'))->get()->keyBy('id_reservation');

        return $fetes->map(fn (Reservation $r) => ['contrat' => $r, 'avis' => $avis[$r->id] ?? null]);
    }

    /** Contrats de salle à venir : l'avis s'ouvrira après la fête. */
    #[Computed]
    public function aVenir(): Collection
    {
        return $this->mesContrats()->filter(fn (Reservation $r) => $r->type_service === 'salle' && ! $r->estAnnulee() && ! EspaceClientService::soireeFinie($r))->values();
    }

    public function mount(): void
    {
        $premier = $this->fetes->first(fn ($f) => $f['avis'] === null) ?? null;
        if ($premier) {
            $this->editer($premier['contrat']->id);
        }
    }

    public function editer(int $id): void
    {
        $f = $this->fetes->first(fn ($f) => $f['contrat']->id === $id) ?? abort(404);
        $this->edite = $id;
        $this->noteSalle = (int) ($f['avis']->note_salle ?? 0);
        $this->noteService = (int) ($f['avis']->note_service ?? 0);
        $this->reclamation = (string) ($f['avis']->reclamation ?? '');
        $this->resetErrorBag();
    }

    public function donnerAvis(EspaceClientService $service): void
    {
        $f = $this->fetes->first(fn ($f) => $f['contrat']->id === $this->edite) ?? abort(404);
        try {
            $service->donnerAvis($f['contrat'], $this->noteSalle, $this->noteService, $this->reclamation);
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        \App\Services\EspaceClient\Journal::action('avis', null, $f['contrat']->id);
        $this->resetErrorBag();
        $this->edite = null;
        unset($this->fetes);
        session()->now('succes', 'Merci, votre avis est enregistré.');
    }

    public function render()
    {
        return view('livewire.client.avis');
    }
}
