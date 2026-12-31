<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\MessageClient;
use App\Models\PreparationMariage;
use App\Models\Reservation;
use App\Services\EspaceClient\EspaceClientService;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * « Préparer mon mariage » : horaires du jour J, musiques, invités, plan des tables, régimes, contact du jour J,
 * demandes à l'équipe et checklist. L'équipe la voit sur la fiche du contrat ; modifiable jusqu'à la veille de la fête.
 */
#[Layout('layouts::client')]
#[Title('Préparer mon mariage')]
class Preparation extends Component
{
    use ContratOuvert;

    /** @var array<string, mixed> */
    public array $fiche = [];

    /** @var list<string> */
    public array $checklist = [];

    public function mount(): void
    {
        // Le contrat ouvert n'est pas une salle active : on prend la prochaine salle (sinon la dernière)
        $ouvert = $this->contrat();
        if (! $ouvert || $ouvert->type_service !== 'salle' || $ouvert->estAnnulee()) {
            $salles = $this->contratsSalle();
            $c = $salles->first(fn (Reservation $r) => $r->date_reservation->gte(today())) ?? $salles->first();
            if ($c) {
                $this->compte()->ouvrirContrat($c->id);
            }
        }
        $this->charger();
    }

    /** @return Collection<int, Reservation> */
    private function contratsSalle(): Collection
    {
        return $this->mesContrats()->filter(fn (Reservation $r) => $r->type_service === 'salle' && ! $r->estAnnulee())->values();
    }

    private function contrat(): ?Reservation
    {
        $id = $this->compte()->id_reservation;

        return $this->mesContrats()->firstWhere('id', $id);
    }

    #[Computed]
    public function contratPrepare(): ?Reservation
    {
        $c = $this->contrat();

        return $c && $c->type_service === 'salle' && ! $c->estAnnulee() ? $c : null;
    }

    public function modifiable(): bool
    {
        return $this->contratPrepare !== null && $this->contratPrepare->date_reservation->gt(today());
    }

    private function charger(): void
    {
        $p = $this->contratPrepare ? PreparationMariage::firstWhere('id_reservation', $this->contratPrepare->id) : null;
        $donnees = (array) ($p?->donnees ?? []);
        $this->fiche = [];
        foreach (PreparationMariage::CHAMPS as $cle => $_) {
            $this->fiche[$cle] = (string) ($donnees[$cle] ?? '');
        }
        if ($this->fiche['invites_confirmes'] === '' && $this->contratPrepare?->nombre_invites) {
            $this->fiche['invites_confirmes'] = (string) $this->contratPrepare->nombre_invites;
        }
        $this->checklist = array_values(array_intersect((array) ($donnees['checklist'] ?? []), array_keys(PreparationMariage::CHECKLIST)));
    }

    protected function apresChoixContrat(): void
    {
        unset($this->contratPrepare);
        $this->resetErrorBag();
        $this->charger();
    }

    public function enregistrer(): void
    {
        abort_unless($this->modifiable(), 403);
        $regles = ['checklist' => ['array'], 'checklist.*' => [Rule::in(array_keys(PreparationMariage::CHECKLIST))]];
        foreach (PreparationMariage::CHAMPS as $cle => [, $type]) {
            $regles["fiche.$cle"] = match ($type) {
                'nombre' => ['nullable', 'integer', 'min:0', 'max:5000'],
                'heure' => ['nullable', 'date_format:H:i'],
                'tel' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +().-]*$/'],
                'long' => ['nullable', 'string', 'max:2000'],
                default => ['nullable', 'string', 'max:200'],
            };
        }
        $this->validate($regles, [], collect(PreparationMariage::CHAMPS)->mapWithKeys(fn ($v, $k) => ["fiche.$k" => mb_strtolower($v[0])])->all());

        $c = $this->contratPrepare;
        $donnees = array_map(fn ($v) => trim((string) $v), $this->fiche) + ['checklist' => array_values(array_unique($this->checklist))];
        $p = PreparationMariage::firstOrNew(['id_reservation' => $c->id]);
        $nouvelle = ! $p->exists;
        $p->forceFill(['donnees' => $donnees, 'modifie_par' => $this->compte()->telephone, 'vu_equipe_a' => null])->save();

        // L'équipe est prévenue dans les messages du contrat (une fois par jour au plus)
        $dejaPrevenu = MessageClient::where('id_reservation', $c->id)->where('auteur', 'client')->where('message', 'like', '📋 Préparation du mariage%')
            ->where('date_message', '>=', now()->subDay())->exists();
        if (! $dejaPrevenu) {
            MessageClient::create(['id_reservation' => $c->id, 'auteur' => 'client', 'lu' => false, 'date_message' => now(),
                'message' => '📋 Préparation du mariage '.($nouvelle ? 'remplie' : 'mise à jour').' par le couple (voir la fiche du contrat).']);
            EspaceClientService::prevenirMessage($c->id, 'Préparation du mariage '.($nouvelle ? 'remplie' : 'mise à jour').' par le couple');
        }
        \App\Services\EspaceClient\Journal::action('preparation', $nouvelle ? 'remplie' : 'mise à jour', $c->id);
        session()->now('succes', 'Enregistré. L\'équipe Queen Park voit vos informations.');
    }

    public function render()
    {
        return view('livewire.client.preparation');
    }
}
