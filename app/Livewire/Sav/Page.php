<?php

namespace App\Livewire\Sav;

use App\Exceptions\RegleMetier;
use App\Models\SavDemande;
use App\Services\Sav\SavService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Service après-vente côté équipe : demandes des clients (à traiter / toutes), réponse et statut. */
#[Title('Service après-vente')]
class Page extends Component
{
    use WithPagination;

    #[Url(except: 'a_traiter')]
    public string $filtre = 'a_traiter';

    #[Url(as: 'demande', except: null)]
    public ?int $ouverte = null;

    public string $reponse = '';

    public function mount(): void
    {
        $this->authorize('messages');
        if ($this->ouverte) {
            $this->ouvrir($this->ouverte);
        }
    }

    public function filtrer(string $filtre): void
    {
        $this->filtre = in_array($filtre, ['a_traiter', 'toutes', 'closes'], true) ? $filtre : 'a_traiter';
        $this->resetPage();
    }

    public function ouvrir(int $id): void
    {
        $d = SavDemande::findOrFail($id);
        $this->ouverte = $d->id;
        $this->reponse = '';
        $this->resetErrorBag();
        if (! $d->lu_equipe) {
            $d->update(['lu_equipe' => true]);
        }
        unset($this->demande);
    }

    public function fermer(): void
    {
        $this->ouverte = null;
    }

    #[Computed]
    public function demande(): ?SavDemande
    {
        return $this->ouverte ? SavDemande::with(['messages', 'reservation.salle'])->find($this->ouverte) : null;
    }

    public function repondre(SavService $sav): void
    {
        $this->authorize('messages');
        $d = $this->demande ?? abort(404);
        try {
            $sav->repondreEquipe($d, $this->reponse, Auth::user()->nom ?: Auth::user()->email);
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        $this->resetErrorBag();
        $this->reponse = '';
        unset($this->demande);
        session()->now('succes', 'Réponse envoyée : le client la voit dans son espace.');
    }

    public function changerStatut(string $statut, SavService $sav): void
    {
        $this->authorize('messages');
        $sav->changerStatut($this->demande ?? abort(404), $statut);
        unset($this->demande);
    }

    public function render()
    {
        $requete = SavDemande::with('reservation')->latest('updated_at');
        match ($this->filtre) {
            'closes' => $requete->whereIn('statut', ['resolue', 'fermee']),
            'toutes' => null,
            default => $requete->where(fn ($q) => $q->whereIn('statut', ['ouverte', 'en_cours'])->orWhere('lu_equipe', false)),
        };

        return view('livewire.sav.page', ['demandes' => $requete->paginate(25), 'nonLues' => SavService::nombreNonLus()]);
    }
}
