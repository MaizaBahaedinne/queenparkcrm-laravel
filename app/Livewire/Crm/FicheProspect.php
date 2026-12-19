<?php

namespace App\Livewire\Crm;

use App\Livewire\Crm\Concerns\FormulaireProspect;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Prospect;
use App\Models\Salle;
use App\Models\TarifMusiciens;
use App\Services\Crm\EstimationCouts;
use App\Services\Crm\ProspectsService;
use App\Services\Tarifs\GrilleTarifaire;
use App\Services\Vitrine\SiteVitrine;
use App\Support\Format;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** 🎯 CRM · fiche d'un prospect : informations, statut, échanges et relance, estimation des coûts, passage en pré-réservation (devis). */
class FicheProspect extends Component
{
    use FormulaireProspect;

    #[Locked]
    public Prospect $prospect;

    // Nouvel échange
    public string $typeEchange = 'appel';

    public string $texteEchange = '';

    public string $relance = '';

    // Passage à « perdu »
    public bool $perteOuverte = false;

    public string $motif = '';

    /** Estimation des coûts (voir EstimationCouts::vide()) */
    public array $estimation = [];

    /** L'estimation a changé depuis le dernier enregistrement */
    public bool $estimationModifiee = false;

    public function mount(Prospect $prospect, ProspectsService $service): void
    {
        $this->authorize('crm');
        if (! auth()->user()->estLectureSeule()) {
            $service->suivreReservations();
        }
        $this->prospect = $prospect->fresh();
        $this->estimation = $this->prospect->estimation
            ? EstimationCouts::normaliser($this->prospect->estimation)
            : app(EstimationCouts::class)->initiale($this->prospect);
        $this->relance = today()->addDays((int) config('queenpark.crm.jours_relance'))->toDateString();
    }

    public function modifier(): void
    {
        $this->remplirFormulaire($this->prospect);
    }

    public function enregistrer(): void
    {
        $this->prospect = $this->enregistrerFormulaire($this->prospect)->fresh();
        session()->now('succes', 'Prospect enregistré.');
    }

    public function ajouterEchange(ProspectsService $service): void
    {
        $this->authorize('crm');
        $this->texteEchange = trim($this->texteEchange);
        $this->validate([
            'typeEchange' => ['required', Rule::in(['appel', 'whatsapp', 'visite', 'note'])],
            'texteEchange' => ['required', 'string', 'max:2000'],
            'relance' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], ['relance.after_or_equal' => "La relance doit être aujourd'hui ou plus tard."], ['texteEchange' => 'compte rendu', 'relance' => 'prochaine relance']);

        $service->ajouterEchange($this->prospect, $this->typeEchange, $this->texteEchange, $this->relance ?: null, $this->utilisateur());
        $this->prospect->refresh();
        $this->texteEchange = '';
        $this->relance = today()->addDays((int) config('queenpark.crm.jours_relance'))->toDateString();
        session()->now('succes', 'Échange noté.');
    }

    public function statut(string $statut, ProspectsService $service): void
    {
        $this->authorize('crm');
        abort_unless(array_key_exists($statut, config('queenpark.crm.statuts')), 400);
        if ($statut === 'perdu') {
            $this->perteOuverte = true;
            $this->motif = '';

            return;
        }
        $service->changerStatut($this->prospect, $statut, null, $this->utilisateur());
        $this->prospect->refresh();
    }

    public function confirmerPerte(ProspectsService $service): void
    {
        $this->authorize('crm');
        $this->validate(['motif' => ['required', Rule::in(config('queenpark.crm.motifs_perte'))]], [], ['motif' => 'raison']);
        $service->changerStatut($this->prospect, 'perdu', $this->motif, $this->utilisateur());
        $this->prospect->refresh();
        $this->perteOuverte = false;
    }

    // ── Estimation des coûts ────────────────────────────────────────────

    public function updatedEstimation(): void
    {
        $this->estimationModifiee = true;
    }

    /** @return array{saison: ?object, lignes: list<array>, total: float, manquants: int} */
    #[Computed]
    public function calcul(): array
    {
        return app(EstimationCouts::class)->calculer($this->estimation);
    }

    /** @return array<string, mixed> listes des choix de l'estimation */
    #[Computed]
    public function choixEstimation(): array
    {
        return [
            'formules' => app(GrilleTarifaire::class)->formules(),
            'options' => config('queenpark.options_salle'),
            'musiciens' => TarifMusiciens::orderBy('nombre')->get(['nombre', 'prix']),
            // Chanteurs et artistes choisis sur leur photo : par ordre alphabétique
            'chanteurs' => Chanteur::get()->sortBy(fn (Chanteur $c) => mb_strtolower(SiteVitrine::nomPropre($c->nom)), SORT_NATURAL)->values(),
            'artistes' => Artiste::get()->sortBy(fn (Artiste $a) => mb_strtolower(SiteVitrine::nomPropre($a->nom)), SORT_NATURAL)->values(),
            'packs' => PackPhoto::tries()->get(),
        ];
    }

    public function ajouterLigne(): void
    {
        $this->estimation['lignes'][] = ['libelle' => '', 'montant' => ''];
        $this->estimationModifiee = true;
    }

    public function retirerLigne(int $i): void
    {
        unset($this->estimation['lignes'][$i]);
        $this->estimation['lignes'] = array_values($this->estimation['lignes']);
        $this->estimationModifiee = true;
    }

    /** Repart de la demande du client (salle, date, réponses du site). */
    public function recalculerEstimation(EstimationCouts $service): void
    {
        $this->estimation = $service->initiale($this->prospect);
        $this->estimationModifiee = true;
    }

    public function enregistrerEstimation(): void
    {
        $this->authorize('crm');
        $this->authorize('gerer');
        $this->estimation = EstimationCouts::normaliser($this->estimation);
        if ($this->estimation['musiciens'] === '') {
            $this->estimation['chanteurs'] = []; // sans troupe, pas de chanteurs
        }
        $choix = $this->choixEstimation;
        $ids = fn ($liste, $cle = 'id') => $liste->pluck($cle)->map(fn ($v) => (string) $v)->all();
        $this->validate([
            'estimation.salle' => ['nullable', Rule::exists('salles', 'id')],
            'estimation.date' => ['nullable', 'date_format:Y-m-d'],
            'estimation.formules.*' => [Rule::in($ids($choix['formules']))],
            'estimation.options.*' => [Rule::in($choix['options'])],
            'estimation.musiciens' => ['nullable', Rule::in($ids($choix['musiciens'], 'nombre'))],
            'estimation.chanteurs.*' => [Rule::in($ids($choix['chanteurs']))],
            'estimation.artistes.*' => [Rule::in($ids($choix['artistes']))],
            'estimation.pack' => ['nullable', Rule::in($ids($choix['packs']))],
            'estimation.limousine' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'estimation.remise' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'estimation.lignes' => ['array', 'max:20'],
            'estimation.lignes.*.libelle' => ['nullable', 'string', 'max:100'],
            'estimation.lignes.*.montant' => ['nullable', 'numeric', 'min:-9999999', 'max:9999999'],
        ], [], ['estimation.limousine' => 'prix de la limousine', 'estimation.remise' => 'remise', 'estimation.lignes.*.montant' => 'montant',
            'estimation.lignes.*.libelle' => 'libellé', 'estimation.date' => 'date', 'estimation.salle' => 'salle']);
        $e = $this->estimation;
        $this->prospect->forceFill(['estimation' => $e])->save();
        $this->estimationModifiee = false;
        session()->now('succes', 'Estimation enregistrée ('.Format::montant($this->calcul['total']).').');
    }

    /** Le détail en texte, à copier (WhatsApp, e-mail). */
    public function texteEstimation(): string
    {
        return app(EstimationCouts::class)->texte($this->prospect, $this->calcul, $this->estimation);
    }

    /** Lien « Créer la pré-réservation (devis) » : le formulaire est prérempli avec ce prospect. */
    public function lienDevis(): string
    {
        $date = $this->prospect->date_souhaitee && $this->prospect->date_souhaitee->gte(today()) ? $this->prospect->date_souhaitee->toDateString() : null;

        return route('salles.nouveau', array_filter(['type' => 'pre_contrat', 'date' => $date, 'prospect' => $this->prospect->id]));
    }

    #[Computed]
    public function salles()
    {
        return Salle::orderBy('id')->get(['id', 'nom']);
    }

    public function render()
    {
        return view('livewire.crm.fiche-prospect', [
            'echanges' => $this->prospect->echanges()->get(),
            'reservation' => $this->prospect->reservation,
        ])->title('Prospect · '.$this->prospect->nomComplet());
    }
}
