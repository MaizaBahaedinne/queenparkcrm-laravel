<?php

namespace App\Livewire\Serveur;

use App\Models\Serveur;
use App\Models\Utilisateur;
use App\Services\EspaceServeur\EspaceServeurService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * « Mon équipe en chiffres » : page du chef d'équipe des serveurs (espace serveur), mois par mois.
 * Soirées et invités du mois, soirées sans équipe, et soirées faites par chaque membre. Aucun montant.
 */
#[Layout('layouts.serveur')]
class Equipe extends Component
{
    /** Mois affiché, AAAA-MM */
    #[Url]
    public string $mois = '';

    public function mount(): void
    {
        $fiche = $this->fiche;
        abort_unless($fiche?->estChef() && ! $fiche->estPersonnelMensuel(), 403);
        if (! $this->moisValide()) {
            $this->mois = today()->format('Y-m');
        }
    }

    private function moi(): Utilisateur
    {
        return Auth::user();
    }

    #[Computed]
    public function fiche(): ?Serveur
    {
        // super admin : l'aperçu choisi dans « Changer d'interface »
        return app(EspaceServeurService::class)->fiche($this->moi());
    }

    private function moisValide(): ?Carbon
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $this->mois, $m) || (int) $m[2] < 1 || (int) $m[2] > 12 || (int) $m[1] < 2000 || (int) $m[1] > 2100) {
            return null;
        }

        return Carbon::create((int) $m[1], (int) $m[2], 1)->startOfDay();
    }

    public function decaler(int $n): void
    {
        $this->mois = ($this->moisValide() ?? today()->startOfMonth())->addMonthsNoOverflow($n > 0 ? 1 : -1)->format('Y-m');
    }

    public function render(EspaceServeurService $espace)
    {
        $mois = $this->moisValide() ?? today()->startOfMonth();

        return view('livewire.serveur.equipe', [
            'moisChoisi' => $mois,
            'courant' => $mois->isSameMonth(today()),
            'stats' => $espace->statistiquesEquipe($mois),
        ])->title('Mon équipe en chiffres');
    }
}
