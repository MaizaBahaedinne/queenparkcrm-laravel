<?php

namespace App\Livewire\Salles;

use App\Livewire\Concerns\AideEcritureEntrees;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EspaceServeur\EspaceServeurService;
use App\Services\JourJ\JourJService;
use App\Services\Salles\DistributionEntrees;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * 📦 Entrées du couple & leur distribution, dans une seule fenêtre : on note chaque entrée directement dans sa phase
 * de la soirée (dîner, début, milieu, fin…), dans l'ordre où elle est servie ; plusieurs entrées dans une étape = en même temps.
 * Le moment de l'entrée = sa phase : rien à saisir deux fois. Le planning de la soirée se met à jour.
 *
 * Administration de la salle : tout (ajouter, modifier, retirer). Chef d'équipe des serveurs : ajouter et placer.
 */
class Distribution extends Component
{
    use AideEcritureEntrees;

    public const VIDE = ['id' => '', 'quantite' => '', 'nature' => ''];

    #[Locked]
    public int $contratId;

    public bool $ouvert = false;

    /** @var array<int, list<list<array{id: string, quantite: string, nature: string}>>> [phase => [étape => [entrée…]]] */
    public array $plan = [];

    /** @var list<array{id: string, quantite: string, nature: string, moment: string}> entrées sans phase reconnue */
    public array $aPlacer = [];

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

    /** « complet » (administration), « chef » (chef d'équipe des serveurs) ou null (lecture seule). */
    public function droit(): ?string
    {
        $c = $this->contrat;
        if ($c->estAnnulee() || $c->estPreContrat()) {
            return null;
        }
        $u = $this->moi();
        if ($u->peutVoir('salle') && ! $u->estPartenaire()) {
            return 'complet';
        }
        $espace = app(EspaceServeurService::class);
        $fiche = $espace->fiche($u);
        $chef = $fiche !== null && $espace->profil($fiche) === 'chef' && $espace->peutOuvrir($fiche, $c);

        // après les sorties (compte de fin de soirée), l'équipe de salle ne touche plus aux entrées
        return $chef && ! JourJService::clotureFaite(app(JourJService::class)->entrees($c)) ? 'chef' : null;
    }

    private function exiger(): void
    {
        abort_if($this->droit() === null, 403);
    }

    /** Ouverte aussi par les boutons « Entrées » de la fiche (Jour J). */
    #[On('ouvrir-distribution')]
    public function ouvrir(DistributionEntrees $distribution): void
    {
        $this->exiger();
        $c = $this->contrat;
        $entrees = $distribution->entrees($c);
        $item = fn ($e) => ['id' => (string) $e->id, 'quantite' => (string) $e->quantite, 'nature' => (string) $e->nature];
        $plan = $distribution->plan($c, $distribution->phases($c));
        $places = collect($plan)->flatten(2)->pluck('entree')->map(fn ($v) => (int) $v)->all();
        $this->plan = array_map(fn ($etapes) => array_map(fn ($ens) => array_map(fn ($d) => $item($entrees[(int) $d['entree']]), $ens), $etapes), $plan);
        $this->aPlacer = $entrees->reject(fn ($e, $id) => in_array((int) $id, $places, true))->map(fn ($e) => $item($e) + ['moment' => (string) $e->moment])->values()->all();
        $this->ouvert = true;
        $this->resetValidation();
    }

    public function fermer(): void
    {
        $this->ouvert = false;
        $this->plan = [];
        $this->aPlacer = [];
        $this->aides = [];
        $this->resetValidation();
    }

    /** Nouvelle entrée, servie après les autres dans la phase. */
    public function ajouterEtape(int $p): void
    {
        $this->exiger();
        if (count($this->plan[$p] ?? []) < DistributionEntrees::MAX_PAR_PHASE) {
            $this->plan[$p][] = [self::VIDE];
        }
    }

    /** Nouvelle entrée servie en même temps que celles de l'étape. */
    public function ajouterParallele(int $p, int $e): void
    {
        $this->exiger();
        if (isset($this->plan[$p][$e]) && count($this->plan[$p][$e]) < 10) {
            $this->plan[$p][$e][] = self::VIDE;
        }
    }

    /** Retire une entrée (le chef d'équipe ne retire que celles qu'il vient d'ajouter). */
    public function retirer(int $p, int $e, int $i): void
    {
        $this->exiger();
        $item = $this->plan[$p][$e][$i] ?? null;
        if ($item === null || ($item['id'] !== '' && $this->droit() !== 'complet')) {
            return;
        }
        unset($this->plan[$p][$e][$i]);
        $this->nettoyer($p, $e);
    }

    /** Envoie une entrée dans une autre phase (à la fin). */
    public function changerPhase(int $p, int $e, int $i, int $vers): void
    {
        $this->exiger();
        $item = $this->plan[$p][$e][$i] ?? null;
        if ($item === null || $vers === $p || ! array_key_exists($vers, $this->plan)) {
            return;
        }
        unset($this->plan[$p][$e][$i]);
        $this->nettoyer($p, $e);
        $this->plan[$vers][] = [$item];
    }

    /** Place une entrée « à placer » à la fin d'une phase. */
    public function placer(int $j, int $vers): void
    {
        $this->exiger();
        if (! isset($this->aPlacer[$j]) || ! array_key_exists($vers, $this->plan)) {
            return;
        }
        $item = $this->aPlacer[$j];
        unset($this->aPlacer[$j]);
        $this->aPlacer = array_values($this->aPlacer);
        $this->plan[$vers][] = [['id' => $item['id'], 'quantite' => $item['quantite'], 'nature' => $item['nature']]];
    }

    /** Monte (-1) ou descend (+1) une étape dans sa phase. */
    public function deplacer(int $p, int $e, int $sens): void
    {
        $this->exiger();
        $f = $e + ($sens < 0 ? -1 : 1);
        if (isset($this->plan[$p][$e], $this->plan[$p][$f])) {
            [$this->plan[$p][$e], $this->plan[$p][$f]] = [$this->plan[$p][$f], $this->plan[$p][$e]];
            $this->aides = [];
        }
    }

    private function nettoyer(int $p, int $e): void
    {
        $this->aides = []; // les places ont bougé
        $this->plan[$p][$e] = array_values($this->plan[$p][$e] ?? []);
        if (! $this->plan[$p][$e]) {
            unset($this->plan[$p][$e]);
        }
        $this->plan[$p] = array_values($this->plan[$p] ?? []);
    }

    public function enregistrer(DistributionEntrees $distribution): void
    {
        $this->exiger();
        $this->validate(['plan.*.*.*.quantite' => ['nullable', 'string', 'max:50'], 'plan.*.*.*.nature' => ['nullable', 'string', 'max:255']],
            attributes: ['plan.*.*.*.quantite' => 'quantité', 'plan.*.*.*.nature' => 'nature']);
        foreach ($this->plan as $p => $etapes) {
            foreach ($etapes as $e => $ensemble) {
                foreach ($ensemble as $i => $item) {
                    if ((trim($item['quantite']) === '') !== (trim($item['nature']) === '')) {
                        throw ValidationException::withMessages(["plan.$p.$e.$i.".(trim($item['quantite']) === '' ? 'quantite' : 'nature') => 'Mettez la quantité et la nature.']);
                    }
                }
            }
        }
        $distribution->enregistrerTout($this->contrat, $distribution->phases($this->contrat), $this->plan, $this->aPlacer, $this->moi(), $this->droit() === 'complet');
        $this->fermer();
        session()->now('succes-distribution', 'Entrées et distribution enregistrées.');
        $this->dispatch('distribution-modifiee');
    }

    /** La liste des entrées a changé ailleurs (serveurs) : le résumé suit. */
    #[On('jour-j-modifie')]
    public function rafraichir(): void {}

    public function render(DistributionEntrees $distribution)
    {
        $c = $this->contrat;
        $entrees = $distribution->entrees($c);
        $phases = $distribution->phases($c);
        $places = collect($distribution->plan($c, $phases))->flatten(2)->pluck('entree')->unique()->count();

        return view('livewire.salles.distribution', [
            'entrees' => $entrees,
            'places' => $places,
            'phases' => $phases,
            'droit' => $this->droit(),
        ]);
    }
}
