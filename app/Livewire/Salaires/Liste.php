<?php

namespace App\Livewire\Salaires;

use App\Exceptions\RegleMetier;
use App\Models\Serveur;
use App\Services\Salaires\AvancesService;
use App\Services\Statistiques\SalairesService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Salaires du personnel mensuel (ancien comptabilite.php) : salaire fixe, avances du cycle (06 → 05) et reste à payer.
 * On peut ajouter une avance (elle s'additionne) ou corriger le total exact ; un reçu s'imprime pour la signature.
 * 👁 Montants cachés à l'ouverture (écran visible par d'autres) : affichés à la demande, tout ou ligne par ligne.
 * Un montant caché n'est pas envoyé au navigateur.
 */
#[Title('Salaires')]
class Liste extends Component
{
    /** 'ajouter' | 'fixer' | null */
    #[Locked]
    public ?string $action = null;

    #[Locked]
    public ?int $employeId = null;

    public string $montant = '';

    /** Tous les montants affichés (totaux compris) */
    public bool $tout = false;

    /** @var list<int> lignes affichées une par une */
    public array $visibles = [];

    public function mount(AvancesService $avances): void
    {
        $this->authorize('comptabilite');
        if ($avances->remettreAZero() > 0) {
            session()->now('succes', 'Un nouveau cycle de paie commence : les avances sont remises à zéro.');
        }
    }

    /** @return array{cycle: string, du: Carbon, au: Carbon} */
    #[Computed]
    public function cycle(): array
    {
        $cycle = SalairesService::cycle();
        $du = Carbon::createFromFormat('!Y-m-d', $cycle.'-06');

        return ['cycle' => $cycle, 'du' => $du, 'au' => $du->copy()->addMonthNoOverflow()->subDay()];
    }

    /** @return Collection<int, Serveur> */
    #[Computed]
    public function employes(): Collection
    {
        return Serveur::where('type_employe', 'personnel')->orderBy('nom')->get();
    }

    public function basculerTout(): void
    {
        $this->tout = ! $this->tout;
        $this->visibles = [];
    }

    public function basculer(int $id): void
    {
        $this->visibles = in_array($id, $this->visibles, true)
            ? array_values(array_diff($this->visibles, [$id]))
            : [...$this->visibles, $id];
    }

    public function voit(int $id): bool
    {
        return $this->tout || in_array($id, $this->visibles, true);
    }

    public function ouvrir(string $action, int $id): void
    {
        abort_unless(in_array($action, ['ajouter', 'fixer'], true), 404);
        $e = $this->employes->firstWhere('id', $id) ?? abort(404);
        $this->resetValidation();
        $this->action = $action;
        $this->employeId = $e->id;
        $this->montant = $action === 'fixer' ? rtrim(rtrim(number_format((float) $e->avance, 3, '.', ''), '0'), '.') : '';
    }

    public function enregistrer(AvancesService $avances): void
    {
        $this->authorize('comptabilite');
        $e = Serveur::find($this->employeId) ?? abort(404);
        $auteur = Auth::user()->nom ?: Auth::user()->email;
        try {
            $e = $this->action === 'fixer'
                ? $avances->fixer($e, $this->montant, $auteur)
                : $avances->ajouter($e, $this->montant, $auteur);
        } catch (RegleMetier $ex) {
            $this->addError($ex->champ === 'general' ? 'montant' : $ex->champ, $ex->getMessage());

            return;
        }
        $message = $this->action === 'fixer'
            ? "L'avance de « {$e->nom} » est corrigée : ".self::tnd($e->avance).'.'
            : "Avance donnée à « {$e->nom} ». Total du mois : ".self::tnd($e->avance).'.';
        $this->fermer();
        unset($this->employes);
        session()->now('succes', $message);
    }

    public function fermer(): void
    {
        $this->reset('action', 'employeId', 'montant');
        $this->resetValidation();
    }

    public static function tnd(mixed $v): string
    {
        return number_format((float) $v, 3, ',', ' ').' TND';
    }

    public function render()
    {
        return view('livewire.salaires.liste');
    }
}
