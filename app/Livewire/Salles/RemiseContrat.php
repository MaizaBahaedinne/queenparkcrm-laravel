<?php

namespace App\Livewire\Salles;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Salles\RemiseContrat as Remise;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Remise du contrat de salle au client, après l'impression : l'employé coche les points expliqués
 * (contrat, connexion à l'espace client, services de l'espace, services réservés) et choisit
 * ce qu'affiche l'écran tourné vers le client (route contrats.ecran, sur un deuxième écran).
 */
class RemiseContrat extends Component
{
    #[Locked]
    public int $contratId;

    public function mount(Reservation $reservation): void
    {
        abort_unless($reservation->type_service === 'salle' && ! $reservation->estPreContrat(), 404);
        abort_unless($this->utilisateur()->peutVoirUne(['salle', 'revenu']), 403);
        $this->contratId = $reservation->id;
    }

    #[Computed]
    public function contrat(): Reservation
    {
        return Reservation::with('salle')->findOrFail($this->contratId);
    }

    /** Coche / décoche un point et l'affiche sur l'écran client. */
    public function basculer(string $cle, Remise $remise): void
    {
        $r = $this->contrat;
        $etait = $remise->remise($r)->estCoche($cle);
        $remise->basculer($r, $cle, $this->utilisateur());
        if (! $etait) {
            $this->montrerSuivant($cle, $remise);
        }
    }

    public function montrer(?string $cle, Remise $remise): void
    {
        $r = $this->contrat;
        abort_unless($cle === null || $remise->points($r)->contains('cle', $cle), 404);
        $remise->afficher($r, $cle);
    }

    public function terminer(Remise $remise): void
    {
        $remise->terminer($this->contrat, $this->utilisateur());
        session()->flash('succes', 'Remise du contrat enregistrée dans l\'historique.');
        $this->redirectRoute('contrats.fiche', $this->contratId, navigate: true);
    }

    /** Après avoir coché un point, l'écran client passe au point suivant non coché. */
    private function montrerSuivant(string $cle, Remise $remise): void
    {
        $r = $this->contrat;
        $points = $remise->points($r)->pluck('cle')->values();
        $coches = $remise->coches($r, $remise->remise($r));
        $suivant = $points->slice($points->search($cle) + 1)->first(fn ($c) => ! in_array($c, $coches, true));
        if ($suivant && $remise->affiche($r) === $cle) {
            $remise->afficher($r, $suivant);
        }
    }

    private function utilisateur(): Utilisateur
    {
        return Auth::user();
    }

    public function render(Remise $remise)
    {
        $r = $this->contrat;
        $etat = $remise->remise($r);
        $points = $remise->points($r);

        return view('livewire.salles.remise-contrat', [
            'c' => $r,
            'remise' => $etat,
            'points' => $points,
            'coches' => $remise->coches($r, $etat),
            'affiche' => $remise->affiche($r),
            'connecte' => $remise->compteConnecte($r),
            'comptes' => $remise->comptes($r),
        ])->title('Remise du contrat n° '.($r->numero ?? $r->id));
    }
}
