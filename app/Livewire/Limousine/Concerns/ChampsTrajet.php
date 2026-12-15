<?php

namespace App\Livewire\Limousine\Concerns;

use App\Models\LieuSauvegarde;
use App\Services\Lieux\LieuxService;
use App\Services\Limousine\CalculItineraire;
use App\Support\TrajetLimousine;
use App\Support\Tunisie;
use Closure;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;

/**
 * Champs du trajet de la limousine : heure de départ, étapes, arrivée, retour éventuel et prix.
 * Chaque lieu (toujours en Tunisie) a un type, une adresse, un gouvernorat et une ville, et peut avoir un point sur la carte.
 * L'itinéraire (Queen Park → étapes → arrivée → Queen Park, puis le retour des mariés) est calculé en direct.
 * Utilisé par la nouvelle réservation et la fiche (modification). Vue : livewire/limousine/partials/champs-trajet.
 */
trait ChampsTrajet
{
    public string $heure_debut = '';

    /** @var list<array{type: string, adresse: string, gouvernorat: string, ville: string, coords: string}> */
    public array $etapes = [self::LIEU_VIDE];

    /** Arrivée d'une limousine sans contrat de salle (sinon : la salle du contrat). */
    public array $arrivee_lieu = ['type' => 'salle', 'adresse' => '', 'gouvernorat' => '', 'ville' => '', 'coords' => ''];

    public bool $a_retour = false;

    public array $retour = self::LIEU_VIDE;

    /** Départ du transfert des mariés après la fête. */
    public string $heure_transfert = '';

    public string $prix_total = '';

    public const LIEU_VIDE = ['type' => '', 'adresse' => '', 'gouvernorat' => '', 'ville' => '', 'coords' => ''];

    public const MAX_ETAPES = 8;

    /** L'arrivée est la salle du contrat (donc Queen Park). */
    abstract protected function arriveeALaSalle(): bool;

    public function ajouterEtape(): void
    {
        if (count($this->etapes) < self::MAX_ETAPES) {
            $this->etapes[] = self::LIEU_VIDE;
        }
    }

    public function retirerEtape(int $i): void
    {
        if (count($this->etapes) > 1 && isset($this->etapes[$i])) {
            unset($this->etapes[$i]);
            $this->etapes = array_values($this->etapes);
        }
    }

    public function updatedEtapes(mixed $valeur, string $cle): void
    {
        if (preg_match('/^(\d+)\.(adresse|gouvernorat)$/', $cle, $m) && isset($this->etapes[(int) $m[1]])) {
            $this->etapes[(int) $m[1]] = $this->apresChangement($this->etapes[(int) $m[1]], $m[2]);
        }
    }

    public function updatedArriveeLieu(mixed $valeur, string $cle): void
    {
        $this->arrivee_lieu = $this->apresChangement($this->arrivee_lieu, $cle);
    }

    public function updatedRetour(mixed $valeur, string $cle): void
    {
        $this->retour = $this->apresChangement($this->retour, $cle);
    }

    /** Un lieu enregistré choisi dans la liste : on reprend son point ; un autre gouvernorat : on rechoisit la ville. */
    private function apresChangement(array $lieu, string $champ): array
    {
        if ($champ === 'adresse') {
            // lieu de la base choisi dans la liste : son point, et son type / gouvernorat / ville s'ils sont vides
            $connu = LieuxService::trouverEtCompter((string) $lieu['adresse']);
            $lieu['coords'] = $connu ? $connu->coords() : '';
            if ($connu) {
                $lieu['type'] = ($lieu['type'] ?? '') ?: (string) $connu->type;
                if (($lieu['gouvernorat'] ?? '') === '' && $connu->gouvernorat) {
                    $lieu['gouvernorat'] = $connu->gouvernorat;
                    $lieu['ville'] = Tunisie::villeValide($connu->gouvernorat, (string) $connu->ville) ? (string) $connu->ville : '';
                }
            }
        } elseif ($champ === 'gouvernorat' && ! Tunisie::villeValide($lieu['gouvernorat'], $lieu['ville'])) {
            $lieu['ville'] = '';
        }

        return $lieu;
    }

    /**
     * Point choisi sur la carte (composant Alpine « carte »).
     *
     * @param  string  $cible  « etape.N », « arrivee » ou « retour »
     */
    public function placerSurCarte(string $cible, string $nom, string $coords, bool $enregistrer = false): void
    {
        $nom = mb_substr(trim($nom), 0, 255);
        if ($nom === '' || ! Tunisie::contient($coords)) {
            return;
        }
        $placer = function (array $lieu) use ($nom, $coords): array {
            $lieu['coords'] = $coords;
            if (trim($lieu['adresse']) === '') {
                $lieu['adresse'] = $nom;
            }

            return $lieu;
        };
        if ($cible === 'retour') {
            $this->retour = $placer($this->retour);
            $this->a_retour = true;
        } elseif ($cible === 'arrivee') {
            $this->arrivee_lieu = $placer($this->arrivee_lieu);
        } elseif (preg_match('/^etape\.(\d+)$/', $cible, $m) && isset($this->etapes[(int) $m[1]])) {
            $this->etapes[(int) $m[1]] = $placer($this->etapes[(int) $m[1]]);
        } else {
            return;
        }

        if ($enregistrer) {
            $details = match (true) {
                $cible === 'retour' => $this->retour,
                $cible === 'arrivee' => $this->arrivee_lieu,
                default => $this->etapes[(int) $m[1]],
            };
            // jamais la maison d'un client dans la base des lieux
            if (! LieuxService::garderDepuisTrajet($nom, $coords, $details)) {
                session()->now('erreur', "Point placé, mais pas gardé dans la base des lieux : la maison d'un client reste seulement sur sa réservation.");
            }
            unset($this->lieux);
        }
    }

    public function retirerPoint(string $cible): void
    {
        if ($cible === 'retour') {
            $this->retour['coords'] = '';
        } elseif ($cible === 'arrivee') {
            $this->arrivee_lieu['coords'] = '';
        } elseif (preg_match('/^etape\.(\d+)$/', $cible, $m) && isset($this->etapes[(int) $m[1]])) {
            $this->etapes[(int) $m[1]]['coords'] = '';
        }
    }

    /** Lieux de la base (coiffeur, hôtel, salle…), proposés dans les champs d'adresse, les plus utilisés d'abord. */
    #[Computed]
    public function lieux()
    {
        return LieuSauvegarde::proposes()->limit(500)->get(['nom_lieu', 'type', 'ville', 'latitude', 'longitude']);
    }

    /** Distance et durée du trajet saisi (recalculées à chaque changement). */
    #[Computed]
    public function itineraire(): array
    {
        return app(CalculItineraire::class)->calculer(
            $this->trajetSaisi(),
            $this->arriveeALaSalle() ? (string) config('queenpark.limousine.itineraire.queen_park') : null,
            preg_match('/^\d{2}:\d{2}$/', $this->heure_debut) ? $this->heure_debut : null,
        );
    }

    /** @return array<string, mixed> */
    protected function reglesTrajet(bool $arriveeFixe): array
    {
        $types = array_keys(config('queenpark.limousine.types_lieux'));
        $regles = [
            'heure_debut' => ['required', 'date_format:H:i'],
            'etapes' => ['required', 'array', 'min:1', 'max:'.self::MAX_ETAPES],
            'a_retour' => ['boolean'],
            'prix_total' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
        $lieu = function (string $prefixe, string $obligatoire) use ($types, &$regles): void {
            $regles += [
                "$prefixe.type" => [$obligatoire, Rule::in($types)],
                "$prefixe.adresse" => [$obligatoire, 'string', 'max:200'],
                "$prefixe.gouvernorat" => [$obligatoire, Rule::in(Tunisie::gouvernorats())],
                "$prefixe.ville" => [$obligatoire, 'string', $this->regleVille($prefixe)],
                "$prefixe.coords" => ['nullable', 'string', 'max:60', function (string $attr, mixed $v, Closure $echec) {
                    if (filled($v) && ! Tunisie::contient((string) $v)) {
                        $echec('Le point sur la carte doit être en Tunisie.');
                    }
                }],
            ];
        };
        $lieu('etapes.*', 'required');
        if (! $arriveeFixe) {
            $lieu('arrivee_lieu', 'required');
        }
        $lieu('retour', 'required_if:a_retour,true');
        $regles['heure_transfert'] = ['nullable', 'required_if:a_retour,true', 'date_format:H:i'];

        return $regles;
    }

    /** La ville doit être une ville du gouvernorat choisi. */
    private function regleVille(string $prefixe): Closure
    {
        return function (string $attribut, mixed $ville, Closure $echec) {
            $gouvernorat = data_get($this, preg_replace('/\.ville$/', '.gouvernorat', $attribut));
            if (filled($ville) && ! Tunisie::villeValide((string) $gouvernorat, (string) $ville)) {
                $echec('Choisissez une ville du gouvernorat.');
            }
        };
    }

    /** @return array<string, string> */
    protected function nomsChampsTrajet(): array
    {
        $noms = [
            'heure_debut' => 'heure de départ', 'prix_total' => 'prix total', 'avance' => 'avance', 'date_reservation' => 'date',
            'heure_transfert' => 'heure de départ du transfert',
        ];
        foreach (['type' => 'type de lieu', 'adresse' => 'adresse', 'gouvernorat' => 'gouvernorat', 'ville' => 'ville'] as $champ => $libelle) {
            $noms["etapes.*.$champ"] = $libelle;
            $noms["arrivee_lieu.$champ"] = $libelle." de l'arrivée";
            $noms["retour.$champ"] = $libelle.' du retour';
        }

        return $noms;
    }

    /** Trajet tel que saisi, sans le calcul. */
    private function trajetSaisi(): TrajetLimousine
    {
        $point = fn (array $l) => TrajetLimousine::point(TrajetLimousine::texte(['nom' => TrajetLimousine::libelle($l), 'coords' => (string) ($l['coords'] ?? '')]))
            + TrajetLimousine::lieu($l);
        $arriveeFixe = $this->arriveeALaSalle();

        return new TrajetLimousine(
            voiture: (string) config('queenpark.limousine.voiture'),
            etapes: array_values(array_map($point, $this->etapes)),
            arrivee: $arriveeFixe ? '' : TrajetLimousine::libelle($this->arrivee_lieu),
            aRetour: $this->a_retour,
            retour: $point($this->retour),
            arriveeLieu: $arriveeFixe ? [] : TrajetLimousine::lieu($this->arrivee_lieu) + ['coords' => Tunisie::contient($this->arrivee_lieu['coords'] ?? '') ? $this->arrivee_lieu['coords'] : ''],
            heureTransfert: $this->a_retour && preg_match('/^\d{2}:\d{2}$/', $this->heure_transfert) ? $this->heure_transfert : '',
        );
    }

    /** Trajet à enregistrer, avec le résumé du calcul (km, durée). */
    protected function trajet(): TrajetLimousine
    {
        $t = $this->trajetSaisi();
        $t->itineraire = app(CalculItineraire::class)->resume($this->itineraire);

        return $t;
    }

    /** Remplit les champs depuis une réservation existante (les anciennes n'ont qu'un nom : il devient l'adresse). */
    protected function remplirTrajet(TrajetLimousine $t): void
    {
        $lieu = fn (array $p) => [
            'type' => (string) ($p['type'] ?? ''), 'adresse' => (string) (($p['adresse'] ?? '') ?: ($p['nom'] ?? '')),
            'gouvernorat' => (string) ($p['gouvernorat'] ?? ''), 'ville' => (string) ($p['ville'] ?? ''), 'coords' => (string) ($p['coords'] ?? ''),
        ];
        $this->etapes = array_values(array_map($lieu, $t->etapes)) ?: [self::LIEU_VIDE];
        $this->arrivee_lieu = $lieu($t->arriveeLieu + ['nom' => $t->arrivee]);
        $this->arrivee_lieu['type'] = $this->arrivee_lieu['type'] ?: 'salle';
        $this->a_retour = $t->aRetour;
        $this->retour = $lieu($t->retour);
        $this->heure_transfert = $t->heureTransfert;
    }
}
