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
 * Fenêtre « Programme de scène » (espace troupe et fiche de la réservation dans l'administration) : l'heure de passage de chaque chanteur, de l'artiste ou de l'extra
 * (45 min par défaut), l'entrée (45 min), les pauses techniques et la clôture (15 min) ; les heures se suivent à partir
 * du début. Le planning s'organise par glisser-déposer (wire:sort), aussi au doigt sur téléphone.
 */
class Programme extends Component
{
    #[Locked]
    public ?int $reservationId = null;

    public string $debut = '21:00';

    /** @var list<array{type: string, nom: string, duree: int|string}> */
    public array $lignes = [];

    /** Change à chaque ajout / déplacement / retrait : les éléments glissés sont redessinés à neuf. */
    public int $tour = 0;

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    private function reservation(): Reservation
    {
        $u = $this->moi();
        $r = Reservation::query()->deType('troupe')->actives()->with('contratSalle')->findOrFail((int) $this->reservationId);
        // la troupe, ou l'administration (fiche de la réservation, contrat de salle)
        abort_unless($u->peutVoir('troupe') || (! $u->estPartenaire() && ! $u->estServeur() && $r->id_contrat_salle && $u->peutVoir('salle')), 403);

        return $r;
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
        $this->tour++;
    }

    /** Ajoute à la fin (clic sur un élément de la liste « À placer »). Clé : « type » ou « type|nom ». */
    public function ajouter(string $cle): void
    {
        $this->inserer($cle, count($this->lignes));
    }

    /**
     * Glisser-déposer (wire:sort) : une ligne du planning déplacée (clé « L3 ») ou un élément de la liste
     * « À placer » déposé dans le planning (clé « P:type|nom »), à la position donnée.
     */
    public function placer(string $cle, int $position): void
    {
        if (str_starts_with($cle, 'P:')) {
            $this->inserer(substr($cle, 2), $position);

            return;
        }
        $i = (int) ltrim($cle, 'L');
        if (! isset($this->lignes[$i])) {
            return;
        }
        $ligne = $this->lignes[$i];
        unset($this->lignes[$i]);
        $this->lignes = array_values($this->lignes);
        array_splice($this->lignes, max(0, min($position, count($this->lignes))), 0, [$ligne]);
        $this->tour++;
    }

    private function inserer(string $cle, int $position): void
    {
        [$type, $nom] = array_pad(explode('|', $cle, 2), 2, '');
        if (! isset(ProgrammeScene::TYPES[$type]) || count($this->lignes) >= ProgrammeScene::MAX_LIGNES) {
            return;
        }
        if ($type === 'extra' && $nom === '') {
            $nom = $this->extra($this->reservation());
        }
        $ligne = ['type' => $type, 'nom' => ProgrammeScene::sansNom($type) ? '' : mb_substr(trim($nom), 0, 120), 'duree' => ProgrammeScene::TYPES[$type][2]];
        array_splice($this->lignes, max(0, min($position, count($this->lignes))), 0, [$ligne]);
        $this->tour++;
    }

    /** Durée ± 5 minutes. */
    public function duree(int $i, int $delta): void
    {
        if (isset($this->lignes[$i])) {
            $this->lignes[$i]['duree'] = max(5, min(240, (int) $this->lignes[$i]['duree'] + ($delta < 0 ? -5 : 5)));
        }
    }

    public function retirer(int $i): void
    {
        unset($this->lignes[$i]);
        $this->lignes = array_values($this->lignes);
        $this->tour++;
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
        $soiree = collect($details->chanteurs)->map(fn ($n) => trim((string) $n))->filter()->unique()->values();
        $extra = trim($this->extra($r));
        $troupe = Chanteur::query()->tries()->get()->toBase()->map(fn ($c) => trim((string) $c->nom))->filter()->unique()->diff($soiree)->values();
        $places = collect($this->lignes)->pluck('nom')->map(fn ($n) => trim((string) $n))->filter()->all();

        return view('livewire.partenaire.programme', [
            'r' => $r,
            'horaires' => ProgrammeScene::horaires($this->debut, $this->lignes),
            'finSoiree' => preg_match('/^\d{2}:\d{2}/', (string) $r->heure_fin) && substr((string) $r->heure_fin, 0, 5) !== '00:00' ? substr((string) $r->heure_fin, 0, 5) : null,
            'noms' => $soiree->concat($troupe)->push($extra)->filter()->unique()->values(),
            // liste « À placer » : groupe => [[clé, type, nom, déjà dans le planning ?]]
            'palette' => array_filter([
                'Chanteurs de la soirée' => $soiree->map(fn ($n) => ['chanteur|'.$n, 'chanteur', $n, in_array($n, $places, true)])->all(),
                'Artiste · Extra' => array_values(array_filter([
                    $extra !== '' ? ['extra|'.$extra, 'extra', $extra, in_array($extra, $places, true)] : null,
                    ['artiste', 'artiste', 'Artiste', false],
                    ['extra', 'extra', 'Extra', false],
                ])),
                'Moments de la soirée' => [['entree', 'entree', 'Entrée', false], ['pause', 'pause', 'Pause technique', false], ['cloture', 'cloture', 'Clôture', false]],
                'Autres chanteurs de la troupe' => $troupe->map(fn ($n) => ['chanteur|'.$n, 'chanteur', $n, in_array($n, $places, true)])->all(),
            ]),
        ]);
    }
}
