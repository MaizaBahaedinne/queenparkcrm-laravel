<?php

namespace App\Livewire\Tarifs;

use App\Exceptions\RegleMetier;
use App\Models\Artiste;
use App\Models\TarifMusiciens;
use App\Services\Tarifs\AnciensNoms;
use App\Services\Tarifs\CatalogueService;
use App\Support\Telephone;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Tarifs & artistes (ancien artistes.php) : artistes, packs photo, chanteurs de la troupe et tarifs par nombre
 * de musiciens. Prix proposés dans les réservations, couleurs du planning, numéros WhatsApp, photos.
 */
#[Title('Tarifs & artistes')]
class Catalogues extends Component
{
    use WithFileUploads;

    /** Titre, icône, couleur, texte d'exemple. */
    public const LISTES = [
        'artiste' => ['titre' => 'Artistes & prestations', 'icone' => 'bi-person-video3', 'couleur' => '#f59e0b', 'exemple' => 'Ex. DJ Amin', 'prix' => 'Prix'],
        'pack' => ['titre' => 'Packs photographe', 'icone' => 'bi-camera-fill', 'couleur' => '#64748b', 'exemple' => 'Ex. Pack VIP 2 caméras', 'prix' => 'Prix'],
        'chanteur' => ['titre' => 'Chanteurs (troupe)', 'icone' => 'bi-mic-fill', 'couleur' => '#ec4899', 'exemple' => 'Ex. Adel Tlili', 'prix' => 'Supplément'],
    ];

    /** Onglet affiché : artiste, pack, chanteur ou musicien. */
    #[Url(except: 'artiste')]
    public string $onglet = 'artiste';

    /** @var array<string, string> recherche par liste */
    public array $recherche = ['artiste' => '', 'pack' => '', 'chanteur' => '', 'musicien' => ''];

    /** Liste dont le formulaire est ouvert (artiste, pack, chanteur, musicien), et l'élément modifié (null = ajout). */
    #[Locked]
    public ?string $liste = null;

    #[Locked]
    public ?int $elementId = null;

    public string $nom = '';

    public string $telephone = '';

    /** Type d'un artiste (chanteur, animation…) : liste « artiste » seulement. */
    public string $typeArtiste = '';

    public string $prix = '';

    public string $couleur = '';

    public string $nombre = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    /** Cadre choisi dans l'outil de recadrage : « x,y,côté » en fractions de la photo. */
    public string $cadre = '';

    public bool $enleverPhoto = false;

    public function mount(): void
    {
        $this->authorize('artiste');
        $this->onglet = in_array($this->onglet, [...array_keys(self::LISTES), 'musicien', 'anciens'], true) ? $this->onglet : 'artiste';
    }

    /** @return array<string, Collection> */
    #[Computed]
    public function elements(): array
    {
        return collect(CatalogueService::CATALOGUES)->map(function ($conf, $type) {
            $q = $conf['modele']::query()->orderBy('prix')->orderBy('ordre')->orderBy('id');
            $texte = trim($this->recherche[$type] ?? '');

            return $q->get()->when($texte !== '', fn ($c) => $c->filter(fn ($x) => str_contains(self::sansAccent($x->nom), self::sansAccent($texte)))->values());
        })->all();
    }

    #[Computed]
    public function totaux(): array
    {
        return collect(CatalogueService::CATALOGUES)->map(fn ($c) => $c['modele']::count())->all() + ['musicien' => TarifMusiciens::count(), 'anciens' => app(AnciensNoms::class)->total()];
    }

    #[Computed]
    public function tarifs()
    {
        $texte = trim($this->recherche['musicien']);

        return TarifMusiciens::orderBy('prix')->orderBy('nombre')->get()
            ->when($texte !== '', fn ($c) => $c->filter(fn ($t) => str_contains($t->nombre.' musiciens', $texte))->values());
    }

    /** Des noms ont été corrigés (onglet « Anciens noms ») : les compteurs changent. */
    #[On('anciens-noms-corriges')]
    public function nomsCorriges(): void
    {
        unset($this->elements, $this->totaux);
    }

    public function ajouter(string $liste): void
    {
        abort_unless($liste === 'musicien' || isset(self::LISTES[$liste]), 404);
        $this->onglet = $liste; // la liste modifiée reste affichée
        $this->ouvrir($liste, null);
        $this->couleur = self::LISTES[$liste]['couleur'] ?? '';
    }

    public function modifier(string $liste, int $id): void
    {
        abort_unless($liste === 'musicien' || isset(self::LISTES[$liste]), 404);
        $this->onglet = $liste; // la liste modifiée reste affichée
        $this->ouvrir($liste, $id);
        if ($liste === 'musicien') {
            $t = TarifMusiciens::findOrFail($id);
            [$this->nombre, $this->prix] = [(string) $t->nombre, (string) (float) $t->prix];

            return;
        }
        $x = CatalogueService::modele($liste)::findOrFail($id);
        $this->nom = $x->nom;
        $this->telephone = (string) $x->telephone;
        $this->typeArtiste = $liste === 'artiste' ? (string) $x->type : '';
        $this->prix = (string) (float) $x->prix;
        $this->couleur = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $x->couleur) ? $x->couleur : self::LISTES[$liste]['couleur'];
    }

    private function ouvrir(string $liste, ?int $id): void
    {
        $this->fermer();
        $this->liste = $liste;
        $this->elementId = $id;
    }

    public function fermer(): void
    {
        $this->reset('liste', 'elementId', 'nom', 'telephone', 'typeArtiste', 'prix', 'couleur', 'nombre', 'photo', 'cadre', 'enleverPhoto');
        $this->resetValidation();
    }

    public function enregistrer(CatalogueService $catalogues): void
    {
        $this->authorize('artiste');
        abort_unless($this->liste !== null, 404);

        try {
            if ($this->liste === 'musicien') {
                $d = $this->validate([
                    'nombre' => ['required', 'integer', 'min:1', 'max:50'],
                    'prix' => ['required', 'numeric', 'min:0', 'max:9999999'],
                ], [], ['nombre' => 'nombre de musiciens']);
                $catalogues->enregistrerTarif($this->elementId, (int) $d['nombre'], (float) $d['prix']);
                $message = $this->elementId ? 'Tarif modifié.' : "Tarif {$d['nombre']} musiciens ajouté.";
            } else {
                $d = $this->validate([
                    'nom' => ['required', 'string', 'max:255'],
                    'telephone' => ['nullable', 'string', 'max:20'],
                    'prix' => ['required', 'numeric', 'min:0', 'max:9999999'],
                    'couleur' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
                    'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:15360'],
                    'cadre' => ['nullable', 'regex:/^[0-9.]+,[0-9.]+,[0-9.]+$/'],
                    'typeArtiste' => ['nullable', Rule::in(array_keys(Artiste::TYPES))],
                ], ['photo.max' => 'Photo trop lourde (15 Mo maximum).'], ['telephone' => 'numéro WhatsApp', 'typeArtiste' => 'type d’artiste']);
                $type = $d['typeArtiste'] ?? '';
                unset($d['typeArtiste']);
                if ($this->liste === 'artiste') {
                    $d['type'] = $type;
                }
                [$x, $renommes] = $catalogues->enregistrer($this->liste, $this->elementId, $d, $this->photo ?: null, $this->cadre ?: null, $this->enleverPhoto);
                $message = "« {$x->nom} » ".($this->elementId ? 'modifié' : 'ajouté').'.'
                    .($renommes ? " Nom mis à jour dans $renommes réservation".($renommes > 1 ? 's' : '').'.' : '');
            }
        } catch (RegleMetier $e) {
            $this->addError($e->champ ?? ($this->liste === 'musicien' ? 'nombre' : 'nom'), $e->getMessage());

            return;
        }

        $this->fermer();
        unset($this->elements, $this->tarifs, $this->totaux);
        session()->flash('succes', $message);
    }

    public function supprimer(string $liste, int $id, CatalogueService $catalogues): void
    {
        $this->authorize('artiste');
        if ($liste === 'musicien') {
            TarifMusiciens::whereKey($id)->delete();
            session()->flash('succes', 'Tarif supprimé.');
        } else {
            abort_unless(isset(self::LISTES[$liste]), 404);
            $catalogues->supprimer($liste, $id);
            session()->flash('succes', 'Supprimé. Les réservations existantes gardent le nom.');
        }
        $this->fermer();
        unset($this->elements, $this->tarifs, $this->totaux);
    }

    public function recadrer(string $liste, int $id, string $cadre, CatalogueService $catalogues): void
    {
        $this->authorize('artiste');
        abort_unless(isset(self::LISTES[$liste]), 404);
        try {
            $x = $catalogues->recadrer($liste, $id, $cadre);
            session()->flash('succes', "Photo de « {$x->nom} » recadrée.");
        } catch (RegleMetier $e) {
            session()->flash('erreur', $e->getMessage());
        }
        unset($this->elements);
    }

    public static function whatsapp(?string $tel): ?string
    {
        return Telephone::whatsappAncien($tel);
    }

    private static function sansAccent(string $t): string
    {
        return mb_strtolower(Str::ascii($t));
    }

    public function render()
    {
        return view('livewire.tarifs.catalogues');
    }
}
