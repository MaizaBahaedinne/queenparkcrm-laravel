<?php

namespace App\Livewire\Salles;

use App\Http\Middleware\DemoEspaceClient;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Salles\RemiseContrat as Remise;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Écran tourné vers le client pendant la remise du contrat (deuxième écran) : il affiche le point choisi
 * par l'employé (vidéo quand elle existe, sinon une diapositive), et le QR code pour la connexion.
 * Ouvert par l'employé connecté ; il suit la checklist en interrogeant le serveur toutes les 2 s.
 */
#[Layout('layouts.ecran')]
class EcranClient extends Component
{
    #[Locked]
    public int $contratId;

    public function mount(Reservation $reservation): void
    {
        abort_unless($reservation->type_service === 'salle' && ! $reservation->estPreContrat(), 404);
        /** @var Utilisateur $u */
        $u = Auth::user();
        abort_unless($u->peutVoirUne(['salle', 'revenu']), 403);
        $this->contratId = $reservation->id;
    }

    public function render(Remise $remise)
    {
        $r = Reservation::with('salle')->findOrFail($this->contratId);
        $cle = $remise->affiche($r);
        $points = $remise->points($r)->values();
        $point = $cle ? $points->firstWhere('cle', $cle) : null;
        $comptes = $point && ($point['qr'] || $point['demo']) ? $remise->comptes($r) : collect();
        // démo de l'espace client dans le téléphone : les pages du cadre s'affichent comme pour le client (lecture seule)
        if ($point && $point['demo'] && $comptes->isNotEmpty()) {
            DemoEspaceClient::ouvrir(Auth::user(), $comptes->first()['compte'], $r->id);
        } elseif ($point && $point['demo']) {
            $point['demo'] = [];
        }

        return view('livewire.salles.ecran-client', [
            'c' => $r,
            'point' => $point,
            'comptes' => $comptes,
            'connecte' => $point && $point['qr'] ? $remise->compteConnecte($r) : null,
            'titreSection' => $point ? Remise::SECTIONS[$point['section']][0] : null,
            'numero' => $point ? $points->search(fn ($p) => $p['cle'] === $cle) + 1 : 0,
            'total' => $points->count(),
        ])->title('Bienvenue · Queen Park');
    }
}
