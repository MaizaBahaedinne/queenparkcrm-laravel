<?php

namespace App\Livewire\Limousine;

use App\Models\DepenseLimousine;
use App\Models\Reservation;
use App\Support\Format;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Caisse de la limousine (ancien caisse_limousine.php) : dépenses (essence, chauffeur, entretien…),
 * chiffre d'affaires des courses, bénéfice, et le détail mois par mois d'une année.
 */
#[Title('Caisse limousine')]
class Caisse extends Component
{
    #[Url(as: 'annee')]
    public int $annee = 0;

    /** 0 = toute l'année */
    #[Url(as: 'mois')]
    public int $mois = 0;

    public string $categorie = 'Essence';

    public string $montant = '';

    public string $description = '';

    public string $date_depense = '';

    public function mount(): void
    {
        $this->annee = $this->annee >= 2000 && $this->annee <= 2100 ? $this->annee : (int) today()->year;
        $this->mois = $this->mois >= 1 && $this->mois <= 12 ? $this->mois : 0;
        $this->date_depense = today()->toDateString();
    }

    public function updatedMois(): void
    {
        $this->mois = max(0, min(12, $this->mois));
    }

    public function ajouter(): void
    {
        $this->authorize('caisse_limousine');
        $d = $this->validate([
            'categorie' => ['required', Rule::in(array_keys(config('queenpark.limousine.categories_depenses')))],
            'montant' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'description' => ['nullable', 'string', 'max:255'],
            'date_depense' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->addDays(1)->toDateString()],
        ], [], ['date_depense' => 'date', 'categorie' => 'catégorie']);

        DepenseLimousine::create([
            'categorie' => $d['categorie'],
            'montant' => round((float) $d['montant'], 3),
            'description' => trim((string) $d['description']),
            'date_depense' => $d['date_depense'],
            'ajoute_par' => Auth::user()->nom,
        ]);

        $this->reset('montant', 'description');
        $this->resetComputed();
        session()->flash('succes', 'Dépense de '.Format::montant($d['montant']).' enregistrée.');
    }

    public function supprimer(int $id): void
    {
        $this->authorize('caisse_limousine');
        $depense = DepenseLimousine::findOrFail($id);
        $depense->delete();
        $this->resetComputed();
        session()->flash('succes', 'Dépense supprimée ('.Format::montant($depense->montant).', '.$depense->categorie.').');
    }

    private function resetComputed(): void
    {
        unset($this->depenses, $this->resume, $this->parMois);
    }

    private function filtrer($q, string $colonne)
    {
        return $q->whereYear($colonne, $this->annee)->when($this->mois, fn ($q) => $q->whereMonth($colonne, $this->mois));
    }

    #[Computed]
    public function depenses()
    {
        return $this->filtrer(DepenseLimousine::query(), 'date_depense')->orderByDesc('date_depense')->orderByDesc('id')->get();
    }

    /** @return array{revenu: float, encaisse: float, courses: int, depenses: float, benefice: float, parCategorie: array<string, float>} */
    #[Computed]
    public function resume(): array
    {
        $courses = $this->filtrer(Reservation::deType('limousine')->actives(), 'date_reservation')
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(prix_total), 0) AS revenu, COALESCE(SUM(avance), 0) AS encaisse')->first();
        $parCategorie = $this->depenses->groupBy(fn ($d) => $d->categorie ?: 'Autre')->map(fn ($g) => round($g->sum('montant'), 3));
        $total = round($this->depenses->sum('montant'), 3);

        return [
            'revenu' => (float) $courses->revenu,
            'encaisse' => (float) $courses->encaisse,
            'courses' => (int) $courses->n,
            'depenses' => $total,
            'benefice' => round((float) $courses->revenu - $total, 3),
            'parCategorie' => $parCategorie->all(),
        ];
    }

    /** Détail mois par mois de l'année choisie. */
    #[Computed]
    public function parMois()
    {
        $courses = Reservation::deType('limousine')->actives()->whereYear('date_reservation', $this->annee)
            ->selectRaw('MONTH(date_reservation) AS m, COUNT(*) AS n, COALESCE(SUM(prix_total), 0) AS revenu')
            ->groupBy(DB::raw('MONTH(date_reservation)'))->get()->keyBy('m');
        $depenses = DepenseLimousine::whereYear('date_depense', $this->annee)
            ->selectRaw('MONTH(date_depense) AS m, SUM(montant) AS total')
            ->groupBy(DB::raw('MONTH(date_depense)'))->get()->keyBy('m');

        return collect(range(1, 12))->map(fn ($m) => [
            'mois' => $m,
            'courses' => (int) ($courses[$m]->n ?? 0),
            'revenu' => (float) ($courses[$m]->revenu ?? 0),
            'depenses' => (float) ($depenses[$m]->total ?? 0),
        ])->map(fn ($l) => $l + ['benefice' => round($l['revenu'] - $l['depenses'], 3)]);
    }

    /** @return list<int> */
    #[Computed]
    public function annees(): array
    {
        $min = min(
            (int) (Reservation::deType('limousine')->min(DB::raw('YEAR(date_reservation)')) ?: today()->year),
            (int) (DepenseLimousine::min(DB::raw('YEAR(date_depense)')) ?: today()->year),
        );

        return range(today()->year + 1, max(2000, $min));
    }

    public function render()
    {
        return view('livewire.limousine.caisse');
    }
}
