<?php

namespace App\Livewire\Crm;

use App\Exceptions\RegleMetier;
use App\Livewire\Crm\Concerns\FormulaireProspect;
use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\PackPhoto;
use App\Models\Prospect;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\TarifMusiciens;
use App\Services\Crm\DossierTelephone;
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

    /** Étape dont la fenêtre est ouverte (contacte, visite, devis, gagne, perdu), null = fermée */
    public ?string $etapeOuverte = null;

    // Détail de l'étape
    public string $resultat = '';

    public string $visite = '';

    public string $canal = '';

    public string $detail = '';

    public string $motif = '';

    public string $precision = '';

    /** Gagné : recherche de la réservation à rattacher */
    public string $rechercheReservation = '';

    /** Agent en charge (id du compte, '' = personne) : choisi par la direction */
    public string $agent = '';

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
        $this->agent = (string) ($this->prospect->id_agent ?? '');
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

    /** Un clic sur une étape du parcours : « Nouveau » directement, les autres demandent leur détail. */
    public function statut(string $statut, ProspectsService $service): void
    {
        $this->authorize('crm');
        abort_unless(array_key_exists($statut, config('queenpark.crm.statuts')), 400);
        if ($statut === 'nouveau') {
            $service->passerA($this->prospect, 'nouveau', [], $this->utilisateur());
            $this->prospect->refresh();

            return;
        }
        $p = $this->prospect;
        $this->resetValidation();
        $this->etapeOuverte = $statut;
        $this->resultat = (string) $p->contact_resultat;
        $this->visite = $p->date_visite ? $p->date_visite->format('Y-m-d\TH:i') : '';
        $this->canal = (string) $p->devis_canal;
        $this->detail = (string) ($p->devis_detail ?: ($p->estimation ? 'Estimation : '.Format::montant($this->calcul['total']) : ''));
        [$this->motif, $this->precision] = str_starts_with((string) $p->motif_perte, 'Autre : ')
            ? ['Autre', mb_substr((string) $p->motif_perte, 8)] : [(string) $p->motif_perte, ''];
        $this->rechercheReservation = '';
    }

    public function fermerEtape(): void
    {
        $this->etapeOuverte = null;
        $this->resetValidation();
    }

    /** Enregistre l'étape et son détail. */
    public function confirmerEtape(ProspectsService $service): void
    {
        $this->authorize('crm');
        abort_unless(in_array($this->etapeOuverte, ['contacte', 'visite', 'devis', 'perdu'], true), 400);
        try {
            $service->passerA($this->prospect, $this->etapeOuverte, [
                'resultat' => $this->resultat, 'visite' => $this->visite, 'canal' => $this->canal,
                'detail' => $this->detail, 'motif' => $this->motif, 'precision' => $this->precision,
            ], $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        $this->prospect->refresh();
        $this->fermerEtape();
    }

    /** Gagné : contrats et pré-réservations de salle trouvés. */
    #[Computed]
    public function reservationsTrouvees()
    {
        return $this->etapeOuverte === 'gagne' ? app(ProspectsService::class)->reservationsARattacher($this->rechercheReservation) : collect();
    }

    /** Gagné : rattache une réservation existante. */
    public function rattacher(int $id, ProspectsService $service): void
    {
        $this->authorize('crm');
        $this->resetValidation('rechercheReservation');
        $r = Reservation::findOrFail($id);
        try {
            $service->lierReservation($this->prospect, $r, $this->utilisateur(), gagne: true);
        } catch (RegleMetier $e) {
            $this->addError('rechercheReservation', $e->getMessage());

            return;
        }
        $this->prospect->refresh();
        $this->fermerEtape();
        session()->now('succes', 'Prospect gagné.');
    }

    /** Gagné : créer le contrat ou la pré-réservation (formulaire prérempli, le prospect passe à « gagné » à l'enregistrement). */
    public function lienGagne(string $type): string
    {
        return route('salles.nouveau', array_filter([
            'type' => $type === 'pre_contrat' ? 'pre_contrat' : 'contrat',
            'date' => $this->prospect->date_souhaitee && $this->prospect->date_souhaitee->gte(today()) ? $this->prospect->date_souhaitee->toDateString() : null,
            'prospect' => $this->prospect->id, 'gagne' => 1,
        ]));
    }

    // ── Même numéro de téléphone : client, pré-réservations, réservations, autres prospects ──

    /** @return array{numeros: list<string>, client: ?object, pre: \Illuminate\Support\Collection, reservations: \Illuminate\Support\Collection, prospects: \Illuminate\Support\Collection} */
    #[Computed]
    public function dossier(): array
    {
        $d = app(DossierTelephone::class);
        $numeros = DossierTelephone::numeros($this->prospect->telephone, $this->prospect->telephone2);
        $toutes = $d->reservations($numeros);
        [$pre, $reservations] = $toutes->partition(fn (Reservation $r) => $r->estPreContrat());

        return [
            'numeros' => $numeros,
            'client' => $d->client($toutes),
            'pre' => $pre->values(),
            'reservations' => $reservations->values(),
            'prospects' => $d->prospects($numeros, $this->prospect->id),
        ];
    }

    /** Lien vers la fiche d'une réservation (salle, pré-réservation, limousine, autre service). */
    public function lienReservation(Reservation $r): string
    {
        return match ($r->type_service) {
            'salle' => $r->estPreContrat() && $this->utilisateur()->peutVoir('pre_reservation') ? route('pre-reservations.valider', $r) : route('contrats.fiche', $r),
            'limousine' => route('limousine.fiche', $r),
            default => route('services.fiche', $r),
        };
    }

    // ── Agent en charge ─────────────────────────────────────────────────

    #[Computed]
    public function peutDesigner(): bool
    {
        return ProspectsService::estDirection($this->utilisateur());
    }

    #[Computed]
    public function agents()
    {
        return $this->peutDesigner ? app(ProspectsService::class)->agentsPossibles() : collect();
    }

    public function updatedAgent(ProspectsService $service): void
    {
        $this->authorize('crm');
        $this->resetValidation('agent');
        try {
            $service->designerAgent($this->prospect, $this->agent !== '' ? (int) $this->agent : null, $this->utilisateur());
        } catch (RegleMetier $e) {
            $this->agent = (string) ($this->prospect->id_agent ?? '');
            $this->addError('agent', $e->getMessage());

            return;
        }
        $this->prospect->refresh();
        session()->now('succes', $this->prospect->id_agent ? 'Agent en charge enregistré.' : 'Plus d\'agent en charge.');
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
            'agentEnCharge' => $this->prospect->agent()->with('serveur')->first(),
        ])->title('Prospect · '.$this->prospect->nomComplet());
    }
}
