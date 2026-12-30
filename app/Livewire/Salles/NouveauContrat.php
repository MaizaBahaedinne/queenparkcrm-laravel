<?php

namespace App\Livewire\Salles;

use App\Exceptions\RegleMetier;
use App\Exceptions\SalleOccupee;
use App\Livewire\Salles\Concerns\ChampsContratSalle;
use App\Models\Prospect;
use App\Models\Salle;
use App\Services\Crm\ProspectsService;
use App\Services\Salles\ContratSalleService;
use App\Services\Salles\Disponibilite;
use App\Services\Tarifs\GrilleTarifaire;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * Nouveau contrat ou pré-contrat de salle (ancien ajouter_salles.php + traiter_salles.php).
 *  Étape 1 : date et horaire → salles libres.  Étape 2 : événement, client, prix.
 */
class NouveauContrat extends Component
{
    use ChampsContratSalle;

    #[Url(as: 'type')]
    public string $typeContrat = 'contrat';

    #[Url(as: 'date')]
    public string $date_reservation = '';

    /** dispo : ouvert depuis la page Disponibilité → on y revient après une pré-réservation (confirmation + fiche à imprimer). */
    #[Url(as: 'retour', except: '')]
    public string $retour = '';

    public string $heure_debut = '';

    public string $heure_fin = '';

    #[Locked]
    public int $etape = 1;

    #[Locked]
    public ?int $service_id = null;

    public string $date_limite = '';

    /** Pré-réservation (devis) faite pour ce prospect du CRM : formulaire prérempli, prospect relié ensuite. */
    #[Url(as: 'prospect', except: null)]
    public ?int $idProspect = null;

    /** Venu de l'étape « Gagné » du prospect : à l'enregistrement, le prospect passe à « gagné ». */
    #[Url(as: 'gagne', except: false)]
    public bool $pourGagne = false;

    public function mount(): void
    {
        $this->authorize('gerer');
        $this->typeContrat = $this->typeContrat === 'pre_contrat' ? 'pre_contrat' : 'contrat';
        if ($this->date_reservation && ($this->date_reservation < today()->toDateString() || ! strtotime($this->date_reservation))) {
            $this->date_reservation = '';
        }
        $this->remplirDepuisProspect();
        $this->remplirDepuisDisponibilite();
    }

    /** ?debut=HH:MM&fin=HH:MM[&salle=ID] : horaire (et salle) venus de la page Disponibilité. Salle libre → étape 2 directement. */
    private function remplirDepuisDisponibilite(): void
    {
        $heure = fn (string $p) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) request()->query($p)) ? (string) request()->query($p) : '';
        if (($debut = $heure('debut')) === '' || ($fin = $heure('fin')) === '') {
            return;
        }
        $this->heure_debut = $debut;
        $this->heure_fin = $fin;
        $salle = request()->integer('salle');
        if ($salle > 0 && $this->date_reservation !== '' && $fin > $debut && $this->sallesLibres?->contains('id', $salle)) {
            $this->service_id = $salle;
            $this->etape = 2;
        }
    }

    #[Computed]
    public function prospect(): ?Prospect
    {
        return $this->idProspect && $this->utilisateur()->can('crm') ? Prospect::find($this->idProspect) : null;
    }

    private function remplirDepuisProspect(): void
    {
        $p = $this->prospect;
        if (! $p) {
            $this->idProspect = null;

            return;
        }
        $this->nom_client = (string) $p->nom;
        $this->prenom_client = (string) $p->prenom;
        $this->wilaya = (string) $p->wilaya;
        $this->email = (string) $p->email;
        $this->source_client = (string) $p->source;
        $this->type_evenement = (string) $p->type_evenement;
        $this->nombre_invites = $p->nombre_invites;
        $this->telephones[1]['numero'] = (string) $p->telephone;
        $this->telephones[2]['numero'] = (string) $p->telephone2;
        if ($p->budget !== null) {
            $this->prix_total = (string) (float) $p->budget;
        }
    }

    public function estPreContrat(): bool
    {
        return $this->typeContrat === 'pre_contrat';
    }

    // ── Étape 1 ─────────────────────────────────────────────────────────

    public function chercher(): void
    {
        $this->validerHoraire();
        $this->service_id = null;
        $this->etape = 1;
        unset($this->sallesLibres);
        $this->dispatch('salles-cherchees');
    }

    #[Computed]
    public function sallesLibres()
    {
        if (! $this->date_reservation || ! $this->heure_debut || ! $this->heure_fin || $this->getErrorBag()->hasAny(['date_reservation', 'heure_debut', 'heure_fin'])) {
            return null;
        }

        return app(Disponibilite::class)->sallesLibres($this->date_reservation, $this->heure_debut, $this->heure_fin);
    }

    public function choisirSalle(int $id): void
    {
        $this->validerHoraire();
        abort_unless($this->sallesLibres?->contains('id', $id), 422);
        $this->service_id = $id;
        $this->etape = 2;
        unset($this->prixConseille);
        if ($this->prix_total === '' && $p = $this->prixConseille) {
            $this->prix_total = (string) $p['total']; // prix de la grille, modifiable
        }
    }

    public function changerHoraire(): void
    {
        $this->etape = 1;
        $this->service_id = null;
    }

    /** Formules de la grille tarifaire (Réception, Soirée…), par heure de départ. */
    #[Computed]
    public function formules()
    {
        return app(GrilleTarifaire::class)->formules();
    }

    /** Une formule remplit l'horaire (modifiable ensuite) et montre les salles libres. */
    public function choisirFormule(int $id): void
    {
        $f = $this->formules->firstWhere('id', $id);
        abort_unless($f, 404);
        $this->heure_debut = substr((string) $f->heure_debut, 0, 5);
        $this->heure_fin = substr((string) $f->heure_fin, 0, 5);
        $this->resetValidation(['heure_debut', 'heure_fin']);
        $this->date_reservation !== '' ? $this->chercher() : $this->service_id = null;
    }

    /**
     * Prix de la grille de chaque salle pour la date et la formule de l'horaire.
     *
     * @return array{formule: ?object, saison: ?object, prix: array<int, object>}
     */
    #[Computed]
    public function prixSalles(): array
    {
        $grille = app(GrilleTarifaire::class);
        $formule = $this->heure_debut && $this->heure_fin ? $grille->formulePour($this->heure_debut, $this->heure_fin) : null;
        if (! $formule || ! $this->date_reservation) {
            return ['formule' => $formule, 'saison' => null, 'prix' => []];
        }
        $g = $grille->grille($this->date_reservation);

        return ['formule' => $formule, 'saison' => $g['saison'], 'prix' => $g['prix'][(int) $formule->id] ?? []];
    }

    #[Computed]
    public function salle(): ?Salle
    {
        return $this->service_id ? Salle::find($this->service_id) : null;
    }

    // ── Enregistrement ──────────────────────────────────────────────────

    public function enregistrer(ContratSalleService $service)
    {
        $this->authorize('gerer');
        $this->validerHoraire();
        abort_if($this->service_id === null, 422);

        $regles = $this->reglesContrat();
        if ($this->estPreContrat()) {
            $regles['date_limite'] = ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:date_reservation'];
        }
        $donnees = $this->completerDonnees($this->validate($regles, [], $this->nomsChamps()));
        if ($donnees === null) {
            return null;
        }

        try {
            $contrat = $service->creer($donnees + ['type_contrat' => $this->typeContrat, 'service_id' => $this->service_id], $this->utilisateur());
        } catch (SalleOccupee $e) {
            // Quelqu'un vient de prendre la salle : on revient au choix des salles.
            $this->etape = 1;
            $this->service_id = null;
            unset($this->sallesLibres);
            $this->addError('salle', $e->getMessage());

            return null;
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return null;
        } catch (RuntimeException $e) {
            $this->addError('salle', $e->getMessage());

            return null;
        }

        if ($this->prospect) {
            app(ProspectsService::class)->lierReservation($this->prospect, $contrat, $this->utilisateur(), $this->pourGagne);
        }
        session()->flash('succes', $this->estPreContrat() ? 'Pré-réservation enregistrée.' : 'Contrat enregistré.');
        if ($this->estPreContrat() && $this->retour === 'dispo') {
            return $this->redirectRoute('disponibilite', ['service' => 'salle', 'date' => $contrat->date_reservation->toDateString(), 'ok' => $contrat->id], navigate: true);
        }

        return $this->redirectRoute('contrats.fiche', $contrat, navigate: true);
    }

    /** Date à venir, heure de début pas encore passée aujourd'hui, fin après le début. */
    private function validerHoraire(): void
    {
        $this->validate([
            'date_reservation' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i', 'after:heure_debut'],
        ], [
            'date_reservation.after_or_equal' => 'Choisissez la date du jour ou une date à venir.',
            'heure_fin.after' => "L'heure de fin doit être après l'heure de début (un événement ne passe pas minuit).",
        ], ['date_reservation' => 'date', 'heure_debut' => 'heure de début', 'heure_fin' => 'heure de fin']);

        if ($this->date_reservation === today()->toDateString() && $this->heure_debut < now()->format('H:i')) {
            throw ValidationException::withMessages(['heure_debut' => 'Cette heure est déjà passée (il est '.now()->format('H\hi').').']);
        }
    }

    /** Prix de la grille tarifaire pour la salle, la date, l'horaire et les options choisis (null : pas de prix dans la grille). */
    #[Computed]
    public function prixConseille(): ?array
    {
        if (! $this->service_id || ! $this->date_reservation || ! $this->heure_debut || ! $this->heure_fin) {
            return null;
        }
        $grille = app(GrilleTarifaire::class);
        $formule = $grille->formulePour($this->heure_debut, $this->heure_fin);

        return $formule ? $grille->prix($this->service_id, $this->date_reservation, $formule->id, $this->options) : null;
    }

    /** Reprend le prix de la grille dans « Prix total ». */
    public function appliquerPrixConseille(): void
    {
        if ($p = $this->prixConseille) {
            $this->prix_total = (string) $p['total'];
        }
    }

    public function render()
    {
        return view('livewire.salles.nouveau-contrat')
            ->title($this->estPreContrat() ? 'Nouvelle pré-réservation' : 'Nouveau contrat');
    }
}
