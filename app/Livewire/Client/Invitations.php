<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\Invitation;
use App\Models\Reservation;
use App\Services\EspaceClient\Journal;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * « Mes invitations » : la carte d'invitation en ligne du contrat de salle (même modèle que Queen Park),
 * les prénoms affichés, un lien personnalisé par invité, et le partage (Facebook, Messenger, WhatsApp, Instagram, TikTok…).
 */
#[Layout('layouts::client')]
#[Title('Mes invitations')]
class Invitations extends Component
{
    use ContratOuvert;

    public string $prenom_1 = '';

    public string $prenom_2 = '';

    /** Nom de l'invité, pour un lien personnalisé (« Cher(e) Sami et famille »). */
    public string $invite = '';

    public function mount(): void
    {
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
        return $this->mesContrats()->firstWhere('id', $this->compte()->id_reservation);
    }

    #[Computed]
    public function invitation(): ?Invitation
    {
        $c = $this->contrat();
        if (! $c || $c->type_service !== 'salle' || $c->estAnnulee()) {
            return null;
        }

        return Invitation::pourContrat($c)->setRelation('reservation', $c);
    }

    private function charger(): void
    {
        $this->prenom_1 = (string) $this->invitation?->prenom_1;
        $this->prenom_2 = (string) $this->invitation?->prenom_2;
        $this->invite = '';
    }

    protected function apresChoixContrat(): void
    {
        unset($this->invitation);
        $this->resetErrorBag();
        $this->charger();
    }

    public function enregistrer(): void
    {
        $i = $this->invitation ?? abort(404);
        $this->validate([
            'prenom_1' => ['required', 'string', 'max:60', 'regex:/^[^<>{}]*$/u'],
            'prenom_2' => ['nullable', 'string', 'max:60', 'regex:/^[^<>{}]*$/u'],
        ], [], ['prenom_1' => 'premier prénom', 'prenom_2' => 'second prénom']);
        $i->update(['prenom_1' => trim($this->prenom_1), 'prenom_2' => trim($this->prenom_2)]);
        Journal::action('invitation_modifiee', null, $i->id_reservation);
        $this->resetErrorBag();
        session()->now('succes', 'Carte mise à jour.');
    }

    /** Nouveau lien : l'ancien ne marche plus (lien partagé par erreur, par exemple). */
    public function nouveauLien(): void
    {
        $i = $this->invitation ?? abort(404);
        $i->update(['jeton' => Invitation::nouveauJeton(), 'vues' => 0]);
        session()->now('succes', 'Nouveau lien créé : l\'ancien ne marche plus.');
    }

    public function activer(bool $actif): void
    {
        ($this->invitation ?? abort(404))->update(['actif' => $actif]);
        session()->now('succes', $actif ? 'Votre carte est de nouveau en ligne.' : 'Votre carte est hors ligne : le lien ne s\'ouvre plus.');
    }

    /** 📊 Une invitation envoyée (WhatsApp, Facebook…) ou son lien copié. */
    public function envoyee(string $canal): void
    {
        $i = $this->invitation;
        if (! $i) {
            return;
        }
        $canal = mb_substr(preg_replace('/[^\p{L}\p{N} -]/u', '', $canal), 0, 30);
        $perso = trim($this->invite) !== '' ? ' · personnalisée' : '';
        $canal === 'Copier'
            ? Journal::action('invitation_lien', trim($this->invite) !== '' ? 'personnalisée' : 'générale', $i->id_reservation)
            : Journal::action('invitation_partagee', $canal.$perso, $i->id_reservation);
    }

    public function render()
    {
        return view('livewire.client.invitations');
    }
}
