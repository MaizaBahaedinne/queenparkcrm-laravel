<?php

namespace App\Livewire\Partenaire;

use App\Exceptions\RegleMetier;
use App\Models\Chanteur;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Troupe\ProgrammeScene;
use App\Support\DetailsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Fenêtre « Programme de scène » de l'espace troupe : l'heure de passage de chaque chanteur, de l'artiste ou de l'extra
 * (45 min par défaut) et les pauses techniques (15 min par défaut), les heures se suivant à partir du début.
 */
class Programme extends Component
{
    #[Locked]
    public ?int $reservationId = null;

    public string $debut = '21:00';

    /** @var list<array{type: string, nom: string, duree: int|string}> */
    public array $lignes = [];

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    private function reservation(): Reservation
    {
        abort_unless($this->moi()->peutVoir('troupe'), 403);

        return Reservation::query()->deType('troupe')->actives()->with('contratSalle')->findOrFail((int) $this->reservationId);
    }

    /** L'extra (artiste réservé sur le même contrat). */
    private function extra(Reservation $r): string
    {
        if (! $r->id_contrat_salle) {
            return '';
        }
        $p = Reservation::query()->deType('prestation')->actives()->where('id_contrat_salle', $r->id_contrat_salle)->first();

        return $p ? DetailsService::depuis($p)->artiste : '';
    }

    #[On('ouvrir-programme')]
    public function ouvrir(int $id): void
    {
        $programme = app(ProgrammeScene::class);
        $this->reservationId = $id;
        $r = $this->reservation();
        $existant = $programme->lignes($r);
        if ($existant->isNotEmpty()) {
            $this->debut = substr((string) $existant->first()->heure_debut, 0, 5);
            $this->lignes = $existant->map(fn ($l) => ['type' => $l->type, 'nom' => (string) $l->nom, 'duree' => (int) $l->duree])->all();
        } else {
            $this->debut = ProgrammeScene::debutSoiree($r);
            $this->lignes = $programme->proposition($r, $this->extra($r));
        }
        $this->resetValidation();
    }

    public function proposer(ProgrammeScene $programme): void
    {
        $r = $this->reservation();
        $this->debut = ProgrammeScene::debutSoiree($r);
        $this->lignes = $programme->proposition($r, $this->extra($r));
    }

    public function ajouter(string $type): void
    {
        if (isset(ProgrammeScene::TYPES[$type]) && count($this->lignes) < ProgrammeScene::MAX_LIGNES) {
            $this->lignes[] = ['type' => $type, 'nom' => $type === 'extra' ? $this->extra($this->reservation()) : '', 'duree' => ProgrammeScene::TYPES[$type][2]];
        }
    }

    public function retirer(int $i): void
    {
        unset($this->lignes[$i]);
        $this->lignes = array_values($this->lignes);
    }

    public function deplacer(int $i, int $sens): void
    {
        $j = $i + ($sens < 0 ? -1 : 1);
        if (isset($this->lignes[$i], $this->lignes[$j])) {
            [$this->lignes[$i], $this->lignes[$j]] = [$this->lignes[$j], $this->lignes[$i]];
        }
    }

    public function enregistrer(ProgrammeScene $programme): void
    {
        $r = $this->reservation();
        try {
            $programme->enregistrer($r, $this->debut, $this->lignes, $this->moi());
        } catch (RegleMetier $ex) {
            $this->addError($ex->champ === 'general' ? 'lignes' : $ex->champ, $ex->getMessage());

            return;
        }
        $this->dispatch('programme-enregistre', id: $r->id);
        $this->fermer();
    }

    public function fermer(): void
    {
        $this->reset('reservationId', 'lignes');
        $this->debut = '21:00';
        $this->resetValidation();
    }

    public function render()
    {
        if (! $this->reservationId) {
            return view('livewire.partenaire.programme', ['r' => null]);
        }
        $r = $this->reservation();
        $details = DetailsService::depuis($r);

        return view('livewire.partenaire.programme', [
            'r' => $r,
            'horaires' => ProgrammeScene::horaires($this->debut, $this->lignes),
            'finSoiree' => preg_match('/^\d{2}:\d{2}/', (string) $r->heure_fin) && substr((string) $r->heure_fin, 0, 5) !== '00:00' ? substr((string) $r->heure_fin, 0, 5) : null,
            'noms' => collect($details->chanteurs)->concat(Chanteur::query()->tries()->get()->map->nom)->push($this->extra($r))
                ->map(fn ($n) => trim((string) $n))->filter()->unique()->values(),
        ]);
    }
}
