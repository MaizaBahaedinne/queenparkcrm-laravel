<?php

namespace App\Livewire\Limousine\Concerns;

use App\Models\LieuSauvegarde;
use App\Support\TrajetLimousine;
use Livewire\Attributes\Computed;

/**
 * Champs du trajet de la limousine : heure de départ, étapes (adresse + point sur la carte),
 * arrivée, retour éventuel et prix. Utilisé par la nouvelle réservation et la fiche (modification).
 * Vue : livewire/limousine/partials/champs-trajet.
 */
trait ChampsTrajet
{
    public string $heure_debut = '';

    /** @var list<array{nom: string, coords: string}> */
    public array $etapes = [['nom' => '', 'coords' => '']];

    public string $arrivee = '';

    public bool $a_retour = false;

    /** @var array{nom: string, coords: string} */
    public array $retour = ['nom' => '', 'coords' => ''];

    public string $prix_total = '';

    public function ajouterEtape(): void
    {
        if (count($this->etapes) < 8) {
            $this->etapes[] = ['nom' => '', 'coords' => ''];
        }
    }

    public function retirerEtape(int $i): void
    {
        if (count($this->etapes) > 1 && isset($this->etapes[$i])) {
            unset($this->etapes[$i]);
            $this->etapes = array_values($this->etapes);
        }
    }

    /** Un lieu enregistré choisi dans la liste : on reprend son point sur la carte. */
    public function updatedEtapes(mixed $valeur, string $cle): void
    {
        if (preg_match('/^(\d+)\.nom$/', $cle, $m) && isset($this->etapes[(int) $m[1]])) {
            $this->etapes[(int) $m[1]]['coords'] = $this->coordsConnues((string) $valeur) ?? '';
        }
    }

    public function updatedRetour(mixed $valeur, string $cle): void
    {
        if ($cle === 'nom') {
            $this->retour['coords'] = $this->coordsConnues((string) $valeur) ?? '';
        }
    }

    /**
     * Point choisi sur la carte (composant Alpine « carte »).
     *
     * @param  string  $cible  « etape.N » ou « retour »
     */
    public function placerSurCarte(string $cible, string $nom, string $coords, bool $enregistrer = false): void
    {
        $nom = mb_substr(trim($nom), 0, 255);
        if ($nom === '' || ! TrajetLimousine::coordsValides($coords)) {
            return;
        }
        $point = ['nom' => $nom, 'coords' => $coords];
        if ($cible === 'retour') {
            $this->retour = $point;
            $this->a_retour = true;
        } elseif (preg_match('/^etape\.(\d+)$/', $cible, $m) && isset($this->etapes[(int) $m[1]])) {
            $this->etapes[(int) $m[1]] = $point;
        } else {
            return;
        }

        if ($enregistrer) {
            [$lat, $lng] = explode(',', $coords);
            LieuSauvegarde::updateOrCreate(['nom_lieu' => $nom], ['latitude' => $lat, 'longitude' => $lng]);
            unset($this->lieux);
        }
    }

    public function retirerPoint(string $cible): void
    {
        if ($cible === 'retour') {
            $this->retour['coords'] = '';
        } elseif (preg_match('/^etape\.(\d+)$/', $cible, $m) && isset($this->etapes[(int) $m[1]])) {
            $this->etapes[(int) $m[1]]['coords'] = '';
        }
    }

    /** Lieux enregistrés (maison de la mariée, coiffeur…), proposés dans les champs d'adresse. */
    #[Computed]
    public function lieux()
    {
        return LieuSauvegarde::orderBy('nom_lieu')->get(['nom_lieu', 'latitude', 'longitude']);
    }

    private function coordsConnues(string $nom): ?string
    {
        $lieu = $this->lieux->first(fn ($l) => mb_strtolower(trim($l->nom_lieu)) === mb_strtolower(trim($nom)));

        return $lieu ? $lieu->latitude.','.$lieu->longitude : null;
    }

    /** @return array<string, mixed> */
    protected function reglesTrajet(bool $arriveeFixe): array
    {
        return [
            'heure_debut' => ['required', 'date_format:H:i'],
            'etapes' => ['required', 'array', 'min:1', 'max:8'],
            'etapes.0.nom' => ['required', 'string', 'max:255'],
            'etapes.*.nom' => ['nullable', 'string', 'max:255'],
            'etapes.*.coords' => ['nullable', 'string', 'max:60'],
            'arrivee' => [$arriveeFixe ? 'nullable' : 'required', 'string', 'max:255'],
            'a_retour' => ['boolean'],
            'retour.nom' => ['nullable', 'required_if:a_retour,true', 'string', 'max:255'],
            'retour.coords' => ['nullable', 'string', 'max:60'],
            'prix_total' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    /** @return array<string, string> */
    protected function nomsChampsTrajet(): array
    {
        return [
            'heure_debut' => 'heure de départ', 'etapes.0.nom' => 'première adresse', 'arrivee' => "lieu d'arrivée",
            'retour.nom' => 'lieu du retour', 'prix_total' => 'prix total', 'avance' => 'avance', 'date_reservation' => 'date',
        ];
    }

    protected function trajet(): TrajetLimousine
    {
        return new TrajetLimousine(
            voiture: (string) config('queenpark.limousine.voiture'),
            etapes: array_values(array_map(fn ($e) => TrajetLimousine::point(TrajetLimousine::texte(['nom' => (string) ($e['nom'] ?? ''), 'coords' => (string) ($e['coords'] ?? '')])), $this->etapes)),
            arrivee: trim($this->arrivee),
            aRetour: $this->a_retour,
            retour: TrajetLimousine::point(TrajetLimousine::texte(['nom' => (string) ($this->retour['nom'] ?? ''), 'coords' => (string) ($this->retour['coords'] ?? '')])),
        );
    }

    /** Remplit les champs depuis une réservation existante. */
    protected function remplirTrajet(TrajetLimousine $t): void
    {
        $this->etapes = $t->etapes ?: [['nom' => '', 'coords' => '']];
        $this->arrivee = $t->arrivee;
        $this->a_retour = $t->aRetour;
        $this->retour = $t->retour;
    }
}
