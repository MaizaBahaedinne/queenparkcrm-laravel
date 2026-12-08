<?php

namespace App\Livewire\Satisfaction;

use App\Exceptions\RegleMetier;
use App\Models\Salle;
use App\Models\Satisfaction;
use App\Services\Satisfaction\SatisfactionService;
use App\Support\LienReservation;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Évaluation & satisfaction (ancien satisfaction.php) : moyennes par salle, évaluations de fin de soirée
 * (avec le choix des photos montrées sur l'écran diaporama) et avis des mariés depuis leur espace client.
 */
#[Title('Satisfaction')]
class Page extends Component
{
    use WithPagination;

    public const ONGLETS = ['salles' => 'Par salle', 'evaluations' => 'Évaluations & écran TV', 'avis' => 'Avis des mariés'];

    #[Url(except: 'salles')]
    public string $onglet = 'salles';

    #[Url(except: 0)]
    public int $salle = 0;

    #[Url(except: false)]
    public bool $reclamations = false;

    public function mount(): void
    {
        $this->authorize('satisfaction');
        $this->onglet = isset(self::ONGLETS[$this->onglet]) ? $this->onglet : 'salles';
    }

    public function choisirOnglet(string $onglet): void
    {
        $this->onglet = isset(self::ONGLETS[$onglet]) ? $onglet : 'salles';
        $this->resetPage();
    }

    /** Depuis une carte « par salle » : voir les évaluations de cette salle. */
    public function voirSalle(int $id): void
    {
        $this->salle = $id;
        $this->choisirOnglet('evaluations');
    }

    public function updatedSalle(): void
    {
        $this->resetPage();
    }

    public function updatedReclamations(): void
    {
        $this->resetPage();
    }

    public function diaporama(int $id, bool $afficher, SatisfactionService $service): void
    {
        $this->authorize('satisfaction');
        try {
            $service->diaporama(Satisfaction::findOrFail($id), $afficher);
        } catch (RegleMetier $ex) {
            session()->now('erreur', $ex->getMessage());

            return;
        }
        unset($this->resume);
        session()->now('succes', $afficher ? 'La photo est maintenant montrée sur l\'écran diaporama.' : 'La photo est retirée de l\'écran diaporama.');
    }

    #[Computed]
    public function resume(): array
    {
        return app(SatisfactionService::class)->resume();
    }

    #[Computed]
    public function salles()
    {
        return Salle::orderBy('nom')->get(['id', 'nom']);
    }

    public static function lienFiche(object $r): string
    {
        return LienReservation::fiche($r->type_service ?? 'salle', (int) $r->id_reservation);
    }

    public function render(SatisfactionService $service)
    {
        return view('livewire.satisfaction.page', [
            'parSalle' => $this->onglet === 'salles' ? $service->parSalle() : null,
            'evaluations' => $this->onglet === 'evaluations' ? $service->evaluations($this->salle ?: null) : null,
            'avis' => $this->onglet === 'avis' ? $service->avisMaries($this->reclamations) : null,
        ]);
    }
}
