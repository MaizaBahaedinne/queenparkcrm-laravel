<?php

namespace App\Livewire\Salles;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EspaceServeur\EspaceServeurService;
use App\Services\Salles\DistributionEntrees;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * 📦 Organisation de la distribution des entrées du couple, phase par phase (dîner, début, milieu, fin de soirée) :
 * des étapes dans l'ordre, plusieurs entrées dans une étape = servies en parallèle.
 * Sur la fiche contrat (administration) et dans l'espace salle (chef d'équipe des serveurs).
 */
class Distribution extends Component
{
    #[Locked]
    public int $contratId;

    public bool $ouvert = false;

    /** @var array<int, list<list<array{entree: string, quantite: string}>>> */
    public array $plan = [];

    public function mount(int $contratId): void
    {
        $this->contratId = $contratId;
    }

    #[Computed]
    public function contrat(): Reservation
    {
        return Reservation::findOrFail($this->contratId);
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    /** L'administration de la salle, ou le chef d'équipe des serveurs. */
    public function peutOrganiser(): bool
    {
        $c = $this->contrat;
        if ($c->estAnnulee() || $c->estPreContrat()) {
            return false;
        }
        $u = $this->moi();
        if ($u->peutVoir('salle') && ! $u->estPartenaire()) {
            return true;
        }
        $espace = app(EspaceServeurService::class);
        $fiche = $espace->fiche($u);

        return $fiche !== null && $espace->profil($fiche) === 'chef' && $espace->peutOuvrir($fiche, $c);
    }

    private function exiger(): void
    {
        abort_unless($this->peutOrganiser(), 403);
    }

    public function ouvrir(DistributionEntrees $distribution): void
    {
        $this->exiger();
        $this->plan = $distribution->plan($this->contrat, $distribution->phases($this->contrat));
        $this->ouvert = true;
        $this->resetValidation();
    }

    public function fermer(): void
    {
        $this->ouvert = false;
        $this->plan = [];
    }

    /** Nouvelle étape à la fin de la phase, avec la première entrée pas encore prévue. */
    public function ajouterEtape(int $p, DistributionEntrees $distribution): void
    {
        $this->exiger();
        if (count($this->plan[$p] ?? []) < DistributionEntrees::MAX_PAR_PHASE) {
            $this->plan[$p][] = [['entree' => $this->prochaine($distribution), 'quantite' => '']];
        }
    }

    /** Une entrée de plus dans l'étape : servie en même temps. */
    public function ajouterParallele(int $p, int $e, DistributionEntrees $distribution): void
    {
        $this->exiger();
        if (isset($this->plan[$p][$e]) && count($this->plan[$p][$e]) < 10) {
            $this->plan[$p][$e][] = ['entree' => $this->prochaine($distribution), 'quantite' => ''];
        }
    }

    public function retirer(int $p, int $e, int $i): void
    {
        $this->exiger();
        unset($this->plan[$p][$e][$i]);
        $this->plan[$p][$e] = array_values($this->plan[$p][$e] ?? []);
        if (! $this->plan[$p][$e]) {
            unset($this->plan[$p][$e]);
        }
        $this->plan[$p] = array_values($this->plan[$p] ?? []);
    }

    /** Monte (-1) ou descend (+1) une étape dans sa phase. */
    public function deplacer(int $p, int $e, int $sens): void
    {
        $this->exiger();
        $f = $e + ($sens < 0 ? -1 : 1);
        if (isset($this->plan[$p][$e], $this->plan[$p][$f])) {
            [$this->plan[$p][$e], $this->plan[$p][$f]] = [$this->plan[$p][$f], $this->plan[$p][$e]];
        }
    }

    public function enregistrer(DistributionEntrees $distribution): void
    {
        $this->exiger();
        $this->validate(['plan.*.*.*.quantite' => ['nullable', 'string', 'max:50'], 'plan.*.*.*.entree' => ['nullable', 'integer']],
            attributes: ['plan.*.*.*.quantite' => 'quantité', 'plan.*.*.*.entree' => 'entrée']);
        $distribution->enregistrer($this->contrat, $distribution->phases($this->contrat), $this->plan, $this->moi());
        $this->fermer();
        session()->now('succes-distribution', 'Distribution des entrées enregistrée.');
        $this->dispatch('distribution-modifiee');
    }

    /** La liste des entrées a changé (fenêtre « Entrées ») : le résumé suit. */
    #[On('jour-j-modifie')]
    public function rafraichir(): void {}

    private function prochaine(DistributionEntrees $distribution): string
    {
        $ids = $distribution->entrees($this->contrat)->keys()->map(fn ($id) => (string) $id);
        $prises = collect($this->plan)->flatten(2)->pluck('entree')->filter()->map(fn ($v) => (string) $v);

        return (string) ($ids->diff($prises)->first() ?? $ids->first() ?? '');
    }

    public function render(DistributionEntrees $distribution)
    {
        $entrees = $distribution->entrees($this->contrat);
        $prevues = DB::table('reservation_distributions')->where('id_reservation', $this->contratId)->whereIn('id_entree', $entrees->keys())
            ->distinct()->count('id_entree');

        return view('livewire.salles.distribution', [
            'entrees' => $entrees,
            'prevues' => $prevues,
            'phases' => $this->ouvert ? $distribution->phases($this->contrat) : [],
            'peutOrganiser' => $this->peutOrganiser(),
        ]);
    }
}
