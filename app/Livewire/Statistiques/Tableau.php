<?php

namespace App\Livewire\Statistiques;

use App\Services\Statistiques\StatistiquesService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Statistiques (ancien statistiques_services.php) : trois vues (Salles, Comptes, Prestataires),
 * filtre année / mois, comparaison entre années (salles), impression de la vue affichée.
 */
#[Title('Statistiques')]
class Tableau extends Component
{
    public const VUES = ['salles' => ['Salles', 'bi-houses-fill'], 'comptes' => ['Comptes', 'bi-person-badge-fill'], 'prestataires' => ['Prestataires', 'bi-people-fill']];

    #[Url(except: 'salles')]
    public string $vue = 'salles';

    /** Année, ou « tout » pour toutes les années. */
    #[Url]
    public string $annee = '';

    #[Url(except: 0)]
    public int $mois = 0;

    /** @var list<int> */
    #[Url]
    public array $comparer = [];

    public function mount(StatistiquesService $stats): void
    {
        $this->authorize('statistiques');
        $this->vue = isset(self::VUES[$this->vue]) ? $this->vue : 'salles';
        $this->verifierPeriode($stats);
        $this->comparer = $this->comparerValide($stats, $this->comparer);
    }

    private function verifierPeriode(StatistiquesService $stats): void
    {
        $annees = $this->annees($stats);
        if ($this->annee !== 'tout' && ! in_array((int) $this->annee, $annees, true)) {
            $this->annee = (string) today()->year;
        }
        $this->mois = $this->mois >= 1 && $this->mois <= 12 ? $this->mois : 0;
    }

    /** @return list<int> */
    private function comparerValide(StatistiquesService $stats, array $choix): array
    {
        $possibles = $stats->anneesSalles();
        $c = array_values(array_intersect(array_map('intval', $choix), $possibles));
        $c = $c ?: array_slice($possibles, 0, 2); // par défaut : les 2 dernières années
        sort($c);

        return $c;
    }

    /** @return list<int> l'année en cours et celles où il y a des réservations */
    private function annees(StatistiquesService $stats): array
    {
        $a = array_values(array_unique([(int) today()->year, ...$stats->annees($this->vue === 'prestataires')]));
        rsort($a);

        return $a;
    }

    public function choisirVue(string $vue, StatistiquesService $stats): void
    {
        $this->vue = isset(self::VUES[$vue]) ? $vue : 'salles';
        $this->verifierPeriode($stats);
    }

    public function updatedAnnee(): void
    {
        $this->verifierPeriode(app(StatistiquesService::class));
    }

    public function updatedMois(): void
    {
        $this->mois = $this->mois >= 1 && $this->mois <= 12 ? $this->mois : 0;
    }

    public function basculerComparaison(int $annee, StatistiquesService $stats): void
    {
        $choix = in_array($annee, $this->comparer, true) ? array_diff($this->comparer, [$annee]) : [...$this->comparer, $annee];
        $this->comparer = $choix === [] ? [] : $this->comparerValide($stats, $choix);
    }

    private function anneeFiltre(): ?int
    {
        return $this->annee === 'tout' ? null : (int) $this->annee;
    }

    #[Computed]
    public function listeAnnees(): array
    {
        return $this->annees(app(StatistiquesService::class));
    }

    #[Computed]
    public function donnees(): array
    {
        $stats = app(StatistiquesService::class);

        return match ($this->vue) {
            'comptes' => $stats->comptes($this->anneeFiltre(), $this->mois),
            'prestataires' => $stats->prestataires($this->anneeFiltre(), $this->mois),
            default => $stats->salles($this->anneeFiltre(), $this->mois, $this->comparer) + ['anneesSalles' => $stats->anneesSalles()],
        };
    }

    public function periode(): string
    {
        return ($this->mois ? StatistiquesService::nomsMois()[$this->mois].' ' : '').($this->annee === 'tout' ? 'toutes les années' : $this->annee);
    }

    public function render()
    {
        return view('livewire.statistiques.tableau');
    }
}
