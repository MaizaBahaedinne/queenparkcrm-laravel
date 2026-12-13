<?php

namespace App\Livewire\Impression;

use App\Models\Impression;
use App\Models\ImpressionPoste;
use App\Models\Utilisateur;
use App\Services\Impression\ImpressionService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * 🖨️ Impression automatique (administrateurs) : les PC d'impression (clé, en ligne ou non),
 * la file des fiches de pré-réservation (en attente, en erreur) et les dernières impressions.
 */
#[Title('Impression automatique')]
class Page extends Component
{
    public string $nom = '';

    /** Clé en clair d'un poste, montrée une seule fois après création ou renouvellement. */
    public ?string $cleAffichee = null;

    public ?string $clePoste = null;

    public function mount(): void
    {
        $this->authorize('connexions');
    }

    #[Computed]
    public function postes()
    {
        return ImpressionPoste::withCount(['impressions as imprimees_count' => fn ($q) => $q->where('etat', 'imprimee')])->orderBy('nom')->get();
    }

    #[Computed]
    public function file()
    {
        return Impression::with('reservation.salle', 'poste')->whereIn('etat', ['en_attente', 'en_cours', 'erreur'])->orderBy('id')->get();
    }

    #[Computed]
    public function historique()
    {
        return Impression::with('reservation.salle', 'poste')->whereIn('etat', ['imprimee', 'ignoree'])->latest('updated_at')->latest('id')->limit(30)->get();
    }

    public function creerPoste(ImpressionService $impressions): void
    {
        $this->authorize('connexions');
        $this->nom = trim($this->nom);
        $this->validate(['nom' => ['required', 'string', 'max:60', 'unique:impression_postes,nom']],
            ['nom.required' => 'Donnez un nom au PC (ex. Accueil).', 'nom.unique' => 'Un PC porte déjà ce nom.']);
        [$poste, $cle] = $impressions->creerPoste($this->nom, $this->utilisateur());
        $this->montrerCle($poste, $cle);
        $this->nom = '';
    }

    public function nouvelleCle(int $id, ImpressionService $impressions): void
    {
        $this->authorize('connexions');
        $poste = ImpressionPoste::findOrFail($id);
        $this->montrerCle($poste, $impressions->nouvelleCle($poste));
    }

    public function imprimerTest(int $id, ImpressionService $impressions): void
    {
        $this->authorize('connexions');
        $poste = ImpressionPoste::where('actif', true)->findOrFail($id);
        $impressions->test($poste, $this->utilisateur());
        unset($this->file);
        session()->now('succes', "Fiche de test envoyée au PC « {$poste->nom} » : elle sort dans la minute s'il est allumé.");
    }

    public function changerPapier(int $id, string $papier): void
    {
        $this->authorize('connexions');
        abort_unless(array_key_exists($papier, ImpressionPoste::PAPIERS), 422);
        ImpressionPoste::whereKey($id)->update(['papier' => $papier]);
        unset($this->postes);
    }

    public function basculer(int $id): void
    {
        $this->authorize('connexions');
        $poste = ImpressionPoste::findOrFail($id);
        $poste->update(['actif' => ! $poste->actif]);
        unset($this->postes);
    }

    public function supprimer(int $id): void
    {
        $this->authorize('connexions');
        ImpressionPoste::whereKey($id)->delete();
        $this->masquerCle();
        unset($this->postes);
    }

    public function relancer(int $id): void
    {
        $this->authorize('connexions');
        Impression::whereKey($id)->whereIn('etat', ['erreur', 'en_cours'])->update(['etat' => 'en_attente', 'essais' => 0, 'prise_le' => null]);
        unset($this->file);
    }

    public function retirer(int $id): void
    {
        $this->authorize('connexions');
        Impression::whereKey($id)->whereIn('etat', ['en_attente', 'en_cours', 'erreur'])
            ->update(['etat' => 'ignoree', 'erreur' => 'Retirée de la file par '.$this->utilisateur()->nom.'.']);
        unset($this->file, $this->historique);
    }

    public function masquerCle(): void
    {
        $this->cleAffichee = null;
        $this->clePoste = null;
    }

    private function montrerCle(ImpressionPoste $poste, string $cle): void
    {
        $this->cleAffichee = $cle;
        $this->clePoste = $poste->nom;
        unset($this->postes);
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render()
    {
        return view('livewire.impression.page');
    }
}
