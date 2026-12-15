<?php

namespace App\Livewire\Lieux;

use App\Exceptions\RegleMetier;
use App\Models\LieuSauvegarde;
use App\Services\Lieux\LieuxService;
use App\Support\Tunisie;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * 📍 Base des lieux (permission « lieux ») : coiffeurs, hôtels, salles, points shooting… avec leur point sur la carte,
 * proposés dans les trajets de la limousine et les lieux des services. Pas les maisons des clients.
 */
#[Title('Lieux')]
class Page extends Component
{
    public const AFFICHES = 300;

    #[Url(as: 'q', except: '')]
    public string $recherche = '';

    /** '' | un type | 'a_completer' | 'archives' */
    #[Url(except: '')]
    public string $filtre = '';

    /** null : fermé · 0 : nouveau · id : modification */
    #[Locked]
    public ?int $edite = null;

    public string $nom_lieu = '';

    public string $type = '';

    public string $adresse = '';

    public string $gouvernorat = '';

    public string $ville = '';

    public string $telephone = '';

    public string $note = '';

    public string $coords = '';

    #[Locked]
    public ?int $fusionDe = null;

    public string $fusionVers = '';

    public function mount(): void
    {
        $this->authorize('lieux');
    }

    /** @return Collection<int, LieuSauvegarde> */
    #[Computed]
    public function lieux(): Collection
    {
        return $this->requete()->orderByDesc('utilisations')->orderBy('nom_lieu')->limit(self::AFFICHES)->get();
    }

    #[Computed]
    public function total(): int
    {
        return $this->requete()->count();
    }

    /** @return array{tous: int, a_completer: int, archives: int} */
    #[Computed]
    public function compteurs(): array
    {
        return [
            'tous' => LieuSauvegarde::where('archive', false)->count(),
            'a_completer' => LieuSauvegarde::where('archive', false)->where(fn ($q) => $q->whereNull('type')->orWhereNull('ville'))->count(),
            'archives' => LieuSauvegarde::where('archive', true)->count(),
        ];
    }

    private function requete()
    {
        $mots = trim($this->recherche);

        return LieuSauvegarde::query()
            ->where('archive', $this->filtre === 'archives')
            ->when($this->filtre === 'a_completer', fn ($q) => $q->where(fn ($q) => $q->whereNull('type')->orWhereNull('ville')))
            ->when(array_key_exists($this->filtre, LieuSauvegarde::typesPublics()), fn ($q) => $q->where('type', $this->filtre))
            ->when($mots !== '', fn ($q) => $q->where(fn ($q) => $q->where('nom_lieu', 'like', "%{$mots}%")
                ->orWhere('adresse', 'like', "%{$mots}%")->orWhere('ville', 'like', "%{$mots}%")->orWhere('gouvernorat', 'like', "%{$mots}%")));
    }

    public function updated(string $propriete): void
    {
        if (in_array($propriete, ['recherche', 'filtre'], true)) {
            unset($this->lieux, $this->total);
        }
        if ($propriete === 'gouvernorat' && ! Tunisie::villeValide($this->gouvernorat, $this->ville)) {
            $this->ville = '';
        }
    }

    public function ouvrir(int $id = 0): void
    {
        $this->resetValidation();
        $this->fermerFusion();
        $l = $id ? LieuSauvegarde::findOrFail($id) : null;
        $this->edite = $l?->id ?? 0;
        $this->nom_lieu = (string) $l?->nom_lieu;
        $this->type = LieuSauvegarde::typePrive($l?->type) ? '' : (string) $l?->type;
        $this->adresse = (string) $l?->adresse;
        $this->gouvernorat = (string) $l?->gouvernorat;
        $this->ville = (string) $l?->ville;
        $this->telephone = (string) $l?->telephone;
        $this->note = (string) $l?->note;
        $this->coords = $l ? $l->coords() : '';
    }

    public function fermer(): void
    {
        $this->edite = null;
        $this->reset('nom_lieu', 'type', 'adresse', 'gouvernorat', 'ville', 'telephone', 'note', 'coords');
        $this->resetValidation();
    }

    /** Point choisi dans la fenêtre « carte » (même composant que les trajets de la limousine). */
    public function placerSurCarte(string $cible, string $nom, string $coords, bool $enregistrer = false): void
    {
        if ($this->edite === null || ! Tunisie::contient($coords)) {
            return;
        }
        $this->coords = $coords;
        $nom = mb_substr(trim($nom), 0, 255);
        if ($this->nom_lieu === '') {
            $this->nom_lieu = $nom;
        }
        if ($this->adresse === '' && $nom !== $this->nom_lieu) {
            $this->adresse = $nom;
        }
    }

    public function enregistrer(LieuxService $service): void
    {
        $this->validate([
            'nom_lieu' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:'.implode(',', array_keys(LieuSauvegarde::typesPublics()))],
            'adresse' => ['nullable', 'string', 'max:255'],
            'gouvernorat' => ['nullable', 'in:'.implode(',', Tunisie::gouvernorats())],
            'ville' => ['nullable', 'string', 'max:100'],
            'telephone' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
            'coords' => ['required', 'string'],
        ], ['coords.required' => 'Placez le lieu sur la carte.'], ['nom_lieu' => 'nom', 'type' => 'type de lieu']);

        try {
            $lieu = $service->enregistrer($this->only(['nom_lieu', 'type', 'adresse', 'gouvernorat', 'ville', 'telephone', 'note', 'coords']),
                $this->edite ? LieuSauvegarde::findOrFail($this->edite) : null);
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        $nouveau = $this->edite === 0;
        $this->fermer();
        unset($this->lieux, $this->total, $this->compteurs);
        session()->now('succes', "« {$lieu->nom_lieu} » ".($nouveau ? 'ajouté à la base des lieux.' : 'enregistré.'));
    }

    public function archiver(int $id, bool $archive = true): void
    {
        $l = LieuSauvegarde::findOrFail($id);
        $l->forceFill(['archive' => $archive, 'modifie_le' => now()])->save();
        unset($this->lieux, $this->total, $this->compteurs);
        session()->now('succes', "« {$l->nom_lieu} » ".($archive ? 'archivé : il n\'est plus proposé dans les formulaires.' : 'de nouveau proposé.'));
    }

    /** Suppression définitive, seulement depuis les archivés (ex. maison d'un client gardée par erreur). */
    public function supprimer(int $id): void
    {
        $l = LieuSauvegarde::where('archive', true)->findOrFail($id);
        $l->delete();
        unset($this->lieux, $this->total, $this->compteurs);
        session()->now('succes', "« {$l->nom_lieu} » est supprimé.");
    }

    public function ouvrirFusion(int $id): void
    {
        $this->fermer();
        $this->fusionDe = LieuSauvegarde::findOrFail($id)->id;
        $this->fusionVers = '';
    }

    public function fermerFusion(): void
    {
        $this->fusionDe = null;
        $this->fusionVers = '';
        $this->resetValidation('fusionVers');
    }

    public function fusionner(LieuxService $service): void
    {
        $this->validate(['fusionVers' => ['required', 'integer', 'exists:lieux_sauvegardes,id', 'not_in:'.$this->fusionDe]], [], ['fusionVers' => 'lieu à garder']);
        $doublon = LieuSauvegarde::findOrFail($this->fusionDe);
        $garde = LieuSauvegarde::findOrFail((int) $this->fusionVers);
        $service->fusionner($doublon, $garde);
        $this->fermerFusion();
        unset($this->lieux, $this->total, $this->compteurs);
        session()->now('succes', "« {$doublon->nom_lieu} » est fusionné dans « {$garde->nom_lieu} ».");
    }

    public function render()
    {
        return view('livewire.lieux.page', ['types' => LieuSauvegarde::typesPublics()]);
    }
}
