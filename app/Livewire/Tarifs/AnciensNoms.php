<?php

namespace App\Livewire\Tarifs;

use App\Exceptions\RegleMetier;
use App\Services\Tarifs\AnciensNoms as Service;
use App\Services\Tarifs\CatalogueService;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Onglet « Anciens noms » de Tarifs & artistes : noms écrits dans les réservations qui ne sont pas dans la
 * liste (orthographe de l'ancienne application). Chacun est rattaché à un élément de la liste, ou ajouté à la liste.
 */
class AnciensNoms extends Component
{
    /** Choix ajouté à la liste : le nom devient un nouvel élément. */
    public const AJOUTER = '__ajouter__';

    /** @var array<string, array<string, string>> liste => (md5 du nom => nom choisi dans la liste, AJOUTER ou '') */
    public array $choix = [];

    public function mount(): void
    {
        $this->authorize('artiste');
        $this->preremplir();
    }

    /** @return array<string, list<array{nom: string, nombre: int, suggestion: ?string}>> */
    #[Computed]
    public function orphelins(): array
    {
        $s = app(Service::class);

        return collect(array_keys(CatalogueService::CATALOGUES))->mapWithKeys(fn ($t) => [$t => $s->orphelins($t)])->all();
    }

    /** @return array<string, list<string>> noms de chaque liste, pour le menu */
    #[Computed]
    public function listes(): array
    {
        return collect(CatalogueService::CATALOGUES)
            ->map(fn ($c) => $c['modele']::query()->orderBy($c['modele']::COLONNE_NOM)->pluck($c['modele']::COLONNE_NOM)->map(fn ($n) => trim((string) $n))->all())
            ->all();
    }

    public static function code(string $nom): string
    {
        return md5(Service::cle($nom));
    }

    /** Rattache un nom (ou l'ajoute à la liste). */
    public function rattacher(string $type, string $code): void
    {
        $this->authorize('artiste');
        $ligne = collect($this->orphelins[$type] ?? [])->first(fn ($o) => self::code($o['nom']) === $code);
        abort_unless($ligne !== null, 404);
        try {
            $n = $this->appliquer($type, $ligne['nom'], (string) ($this->choix[$type][$code] ?? ''));
        } catch (RegleMetier $e) {
            $this->addError("choix.$type.$code", $e->getMessage());

            return;
        }
        if ($n === null) {
            $this->addError("choix.$type.$code", 'Choisissez un nom de la liste.');

            return;
        }
        $this->fini("« {$ligne['nom']} » corrigé dans $n réservation".($n > 1 ? 's' : '').'.');
    }

    /** Applique tous les choix remplis d'une liste. */
    public function toutRattacher(string $type): void
    {
        $this->authorize('artiste');
        $noms = $reservations = 0;
        foreach ($this->orphelins[$type] ?? [] as $o) {
            try {
                $n = $this->appliquer($type, $o['nom'], (string) ($this->choix[$type][self::code($o['nom'])] ?? ''));
            } catch (RegleMetier $e) {
                $this->addError("choix.$type.".self::code($o['nom']), $e->getMessage());

                continue;
            }
            if ($n !== null) {
                $noms++;
                $reservations += $n;
            }
        }
        $this->fini($noms ? "$noms nom".($noms > 1 ? 's' : '')." corrigé".($noms > 1 ? 's' : '')." dans $reservations réservation".($reservations > 1 ? 's' : '').'.' : 'Aucun nom choisi.');
    }

    /** @return int|null réservations modifiées, null si rien n'est choisi */
    private function appliquer(string $type, string $ancien, string $choix): ?int
    {
        if ($choix === '') {
            return null;
        }
        if ($choix === self::AJOUTER) {
            [$x] = app(CatalogueService::class)->enregistrer($type, null, [
                'nom' => $ancien, 'prix' => 0, 'telephone' => null, 'couleur' => Catalogues::LISTES[$type]['couleur'],
            ]);
            $choix = $x->nom; // orthographe enregistrée (majuscules)
        }

        return app(Service::class)->rattacher($type, $ancien, $choix);
    }

    private function fini(string $message): void
    {
        unset($this->orphelins, $this->listes);
        $this->preremplir();
        session()->flash('anciens', $message);
        $this->dispatch('anciens-noms-corriges');
    }

    /** Chaque ligne part de la suggestion (sans écraser un choix déjà fait). */
    private function preremplir(): void
    {
        $choix = [];
        foreach ($this->orphelins as $type => $lignes) {
            foreach ($lignes as $o) {
                $c = self::code($o['nom']);
                $choix[$type][$c] = $this->choix[$type][$c] ?? ($o['suggestion'] ?? '');
            }
        }
        $this->choix = $choix;
    }

    public function render()
    {
        return view('livewire.tarifs.anciens-noms');
    }
}
