<?php

namespace App\Livewire\Serveur;

use App\Exceptions\RegleMetier;
use App\Livewire\Concerns\AideEcritureEntrees;
use App\Models\MessageClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\EspaceServeur\EspaceServeurService;
use App\Services\JourJ\JourJService;
use App\Services\Salles\PlanningSoiree;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Une soirée vue par un serveur (ancien voir_reservation.php) :
 *  1. Entrées : ce que le couple apporte, modifiables jusqu'au compte de fin de soirée ;
 *  2. Sorties : le reste de chaque entrée (le consommé est calculé) — ensuite tout est fermé pour le serveur ;
 *  3. Évaluation & décharge avec le couple (une seule fois ; l'administration peut la corriger sur la fiche du contrat).
 */
#[Layout('layouts.serveur')]
class Soiree extends Component
{
    use AideEcritureEntrees;
    use WithFileUploads;

    #[Locked]
    public int $reservationId;

    /** entrees · sorties · evaluation · decharge */
    public ?string $fenetre = null;

    /** @var list<array{id: ?int, quantite: string, nature: string, moment: string}> */
    public array $lignes = [];

    /** [id entrée => reste] */
    public array $restes = [];

    public int $noteSalle = 5;

    public int $noteService = 5;

    public string $receptionnaire = '';

    /** Lien du réceptionnaire avec les mariés (JourJService::RELATIONS) */
    public string $relation = '';

    public string $remarque = '';

    public $photo = null;

    public function mount(Reservation $reservation, EspaceServeurService $espace): void
    {
        abort_unless($espace->peutOuvrir($espace->fiche($this->moi()), $reservation), 403);
        $this->reservationId = $reservation->id;
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    #[Computed]
    public function soiree(): Reservation
    {
        $r = Reservation::with('salle')->findOrFail($this->reservationId);
        $espace = app(EspaceServeurService::class);
        abort_unless($espace->peutOuvrir($espace->fiche($this->moi()), $r), 403);

        return $r;
    }

    private function exigerOuvert(JourJService $jourJ): void
    {
        abort_if(JourJService::clotureFaite($jourJ->entrees($this->soiree)), 403);
    }

    public function ouvrir(string $fenetre, JourJService $jourJ): void
    {
        $this->resetValidation();
        $this->reset('photo');
        $r = $this->soiree;
        $entrees = $jourJ->entrees($r);
        $evaluation = $jourJ->evaluation($r);
        match ($fenetre) {
            'entrees' => $this->exigerOuvert($jourJ),
            'sorties' => abort_if(JourJService::clotureFaite($entrees) || $entrees->isEmpty(), 403),
            'evaluation' => abort_if($evaluation !== null, 403),
            'decharge' => abort_if($evaluation === null, 404),
            default => abort(404),
        };
        if ($fenetre === 'entrees') {
            // Les serveurs ajoutent seulement : les entrées déjà enregistrées restent affichées en lecture seule.
            $this->lignes = [['id' => null, 'quantite' => '', 'nature' => '', 'moment' => '']];
        } elseif ($fenetre === 'sorties') {
            $this->restes = $entrees->mapWithKeys(fn ($e) => [$e->id => ''])->all();
        } elseif ($fenetre === 'evaluation') {
            $this->noteSalle = $this->noteService = 5;
            $this->receptionnaire = $this->relation = ''; // à remplir sur place : qui récupère le reste
            $this->remarque = '';
        }
        $this->fenetre = $fenetre;
    }

    public function fermer(): void
    {
        $this->fenetre = null;
        $this->resetValidation();
    }

    public function ajouterLigne(): void
    {
        $this->lignes[] = ['id' => null, 'quantite' => '', 'nature' => '', 'moment' => ''];
    }

    public function retirerLigne(int $i): void
    {
        unset($this->lignes[$i]);
        $this->lignes = array_values($this->lignes);
        $this->aides = [];
    }

    public function enregistrerEntrees(JourJService $jourJ): void
    {
        $this->exigerOuvert($jourJ);
        $this->validate(['lignes.*.quantite' => ['nullable', 'string', 'max:50'], 'lignes.*.nature' => ['nullable', 'string', 'max:255'], 'lignes.*.moment' => ['nullable', 'string', 'max:50']],
            attributes: ['lignes.*.quantite' => 'quantité', 'lignes.*.nature' => 'nature', 'lignes.*.moment' => 'moment']);
        foreach ($this->lignes as $i => $l) {
            if ((trim($l['quantite']) === '') !== (trim($l['nature']) === '')) {
                $this->addError("lignes.$i.".(trim($l['quantite']) === '' ? 'quantite' : 'nature'), 'Mettez la quantité et la nature.');

                return;
            }
        }
        $n = $jourJ->ajouterEntrees($this->soiree, $this->lignes, $this->moi());
        if ($n === 0) {
            $this->addError('lignes.0.nature', 'Ajoutez au moins une entrée (quantité et nature).');

            return;
        }
        session()->now('succes', $n === 1 ? 'Entrée ajoutée.' : "{$n} entrées ajoutées.");
        $this->fermer();
    }

    public function enregistrerSorties(JourJService $jourJ): void
    {
        $this->exigerOuvert($jourJ);
        try {
            $jourJ->enregistrerSorties($this->soiree, $this->restes, $this->moi());
        } catch (RegleMetier $e) {
            $this->addError($e->champ ?? 'restes', $e->getMessage());

            return;
        }
        session()->now('succes', 'Sorties enregistrées. Les entrées sont maintenant fermées.');
        $this->fermer();
    }

    /** Le selfie vient d'arriver : on retire le message « Prenez le selfie… ». */
    public function updatedPhoto(): void
    {
        $this->resetValidation('photo');
    }

    public function enregistrerEvaluation(JourJService $jourJ): void
    {
        abort_if($jourJ->evaluation($this->soiree) !== null, 403);
        $this->validate([
            'noteSalle' => ['required', 'integer', 'between:1,5'], 'noteService' => ['required', 'integer', 'between:1,5'],
            'receptionnaire' => ['required', 'string', 'max:255'], 'relation' => ['required', 'in:'.implode(',', array_keys(JourJService::RELATIONS))], 'remarque' => ['nullable', 'string', 'max:'.JourJService::LONGUEUR_REMARQUE],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], ['photo.required' => 'Prenez le selfie du client avant de valider.'], ['receptionnaire' => 'nom du réceptionnaire', 'relation' => 'relation avec les mariés', 'photo' => 'selfie']);
        try {
            $jourJ->evaluer($this->soiree, ['note_salle' => $this->noteSalle, 'note_service' => $this->noteService, 'nom_receptionnaire' => $this->receptionnaire, 'relation_receptionnaire' => $this->relation, 'remarque' => $this->remarque],
                [], $this->photo, $this->moi());
        } catch (RegleMetier $e) {
            $this->addError(['note_salle' => 'noteSalle', 'note_service' => 'noteService', 'nom_receptionnaire' => 'receptionnaire', 'relation_receptionnaire' => 'relation'][$e->champ] ?? $e->champ, $e->getMessage());

            return;
        }
        session()->now('succes', 'Évaluation & décharge enregistrées.');
        $this->reset('photo');
        $this->fenetre = 'decharge';
    }

    /** La distribution des entrées a changé : le planning suit. */
    #[On('distribution-modifiee')]
    public function rafraichir(): void {}

    public function render(JourJService $jourJ, EspaceServeurService $espace, PlanningSoiree $planning)
    {
        $r = $this->soiree;
        $entrees = $jourJ->entrees($r);

        return view('livewire.serveur.soiree', [
            'entrees' => $entrees,
            'cloture' => JourJService::clotureFaite($entrees),
            'evaluation' => $jourJ->evaluation($r),
            'equipe' => $jourJ->equipe($r),
            // planning général de la soirée : salle, troupe, artiste, photographe, limousine
            'planning' => $planning->pour($r),
            'phases' => $planning->phases($r),
            'moiServeur' => $espace->fiche($this->moi())?->id,
            // Demandes que l'administration a épinglées « importantes » dans les messages du couple (non réglées d'abord)
            'demandes' => MessageClient::where('id_reservation', $r->id)->where('important', true)->where(fn ($q) => MessageClient::conditionService($q, 'salle'))
                ->orderByRaw('date_regle IS NOT NULL')->orderBy('date_message')->get(),
        ])->title($r->noms_maries ?: 'Soirée');
    }
}
