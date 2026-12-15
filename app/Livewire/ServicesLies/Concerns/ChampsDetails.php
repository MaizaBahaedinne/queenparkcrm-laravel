<?php

namespace App\Livewire\ServicesLies\Concerns;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\LieuSauvegarde;
use App\Models\PackPhoto;
use App\Models\Reservation;
use App\Models\TarifMusiciens;
use App\Support\DetailsService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Champs d'une troupe, d'un artiste ou d'un photographe : heures, lieu, musiciens et chanteurs, artiste, pack, prix.
 * Le prix est proposé à partir des tarifs (page Tarifs & artistes) et reste modifiable, comme avant.
 * Vue : livewire/services-lies/partials/champs-details.
 */
trait ChampsDetails
{
    #[Locked]
    public string $type = '';

    public string $heure_debut = '';

    public string $heure_fin = '';

    public string $lieu_evenement = '';

    public string $musiciens = '';

    /** @var list<string> */
    public array $chanteurs = [];

    public string $artiste = '';

    public string $pack = '';

    public string $prix_total = '';

    /** Prix tapé à la main : on ne le remplace plus par le prix des tarifs. */
    public bool $prixManuel = false;

    /** Musiciens, chanteurs, artiste ou pack choisis : le prix suit les tarifs tant qu'il n'a pas été tapé à la main. */
    public function updated(string $propriete): void
    {
        if ($propriete === 'prix_total') {
            $this->prixManuel = trim($this->prix_total) !== '';

            return;
        }
        if (! $this->prixManuel && in_array(explode('.', $propriete)[0], ['musiciens', 'chanteurs', 'artiste', 'pack'], true)) {
            $prix = $this->prixSuggere();
            $this->prix_total = $prix > 0 ? (string) $prix : '';
        }
    }

    public function appliquerPrixSuggere(): void
    {
        $this->prix_total = (string) $this->prixSuggere();
    }

    /** Prix selon les tarifs : musiciens + chanteurs (troupe), prix de l'artiste, prix du pack. */
    public function prixSuggere(): float
    {
        $nom = fn ($v) => mb_strtolower(trim((string) $v));

        return round(match ($this->type) {
            'troupe' => (float) ($this->tarifsMusiciens->firstWhere('nombre', (int) $this->musiciens)?->prix ?? 0)
                + (float) $this->catalogueChanteurs->filter(fn ($c) => in_array($nom($c->nom), array_map($nom, $this->chanteurs), true))->sum('prix'),
            'prestation' => (float) ($this->catalogueArtistes->first(fn ($a) => $nom($a->nom) === $nom($this->artiste))?->prix ?? 0),
            'photographe' => (float) ($this->cataloguePacks->first(fn ($p) => $nom($p->nom) === $nom($this->pack))?->prix ?? 0),
            default => 0,
        }, 3);
    }

    /** 📍 Lieux de la base (salles, hôtels…) proposés pour le lieu de l'événement. */
    #[Computed]
    public function lieuxProposes()
    {
        return LieuSauvegarde::proposes()->limit(500)->get(['nom_lieu', 'ville']);
    }

    #[Computed]
    public function tarifsMusiciens()
    {
        return TarifMusiciens::orderBy('nombre')->get();
    }

    #[Computed]
    public function catalogueChanteurs()
    {
        return Chanteur::tries()->get();
    }

    #[Computed]
    public function catalogueArtistes()
    {
        return Artiste::tries()->get();
    }

    #[Computed]
    public function cataloguePacks()
    {
        return PackPhoto::tries()->get();
    }

    /** @return array<string, mixed> */
    protected function reglesDetails(bool $lie): array
    {
        $regles = ['lieu_evenement' => [$lie ? 'nullable' : 'required', 'string', 'max:255'], 'prix_total' => ['required', 'numeric', 'min:0', 'max:9999999']];

        return $regles + match ($this->type) {
            'troupe' => [
                'heure_debut' => ['required', 'date_format:H:i'],
                'heure_fin' => ['required', 'date_format:H:i', 'different:heure_debut'],
                'musiciens' => ['required', 'integer', 'min:1', 'max:30'],
                'chanteurs' => ['array', 'max:10'],
                'chanteurs.*' => ['string', 'max:255'],
            ],
            'prestation' => [
                'heure_debut' => ['required', 'date_format:H:i'],
                'artiste' => ['required', 'string', 'max:255'],
            ],
            default => ['pack' => ['required', 'string', 'max:255']],
        };
    }

    /** @return array<string, string> */
    protected function nomsChampsDetails(): array
    {
        return [
            'heure_debut' => $this->type === 'prestation' ? "heure d'entrée" : 'heure de début', 'heure_fin' => 'heure de fin',
            'lieu_evenement' => 'lieu', 'musiciens' => 'nombre de musiciens', 'artiste' => 'artiste', 'pack' => 'pack',
            'prix_total' => 'prix total', 'avance' => 'avance', 'date_reservation' => 'date',
        ];
    }

    /** @return array<string, string> */
    protected function messagesDetails(): array
    {
        return ['heure_fin.different' => "L'heure de fin ne peut pas être la même que l'heure de début (après minuit, c'est permis)."];
    }

    protected function details(): DetailsService
    {
        return new DetailsService(
            type: $this->type,
            lieu: trim($this->lieu_evenement),
            musiciens: $this->type === 'troupe' && (int) $this->musiciens > 0 ? (int) $this->musiciens : null,
            chanteurs: $this->type === 'troupe' ? array_values(array_unique(array_filter(array_map('trim', $this->chanteurs)))) : [],
            artiste: $this->type === 'prestation' ? trim($this->artiste) : '',
            pack: $this->type === 'photographe' ? trim($this->pack) : '',
        );
    }

    protected function remplirDetails(Reservation $s): void
    {
        $d = DetailsService::depuis($s);
        $this->heure_debut = substr((string) $s->heure_debut, 0, 5);
        $this->heure_fin = substr((string) $s->heure_fin, 0, 5);
        $this->lieu_evenement = $d->lieu;
        $this->musiciens = (string) ($d->musiciens ?? '');
        $this->chanteurs = $d->chanteurs;
        $this->artiste = $d->artiste;
        $this->pack = $d->pack;
        $this->prix_total = (string) (float) $s->prix_total;
        $this->prixManuel = true;
    }
}
