<?php

namespace App\Livewire\Limousine;

use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Limousine\SuiviGps;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * 🛰 Carte de suivi en direct sur la fiche de la limousine (permission « suivi_limousine ») :
 * position de la voiture, parcours, points atteints, prochain point avec temps restant. Relue toutes les 15 s.
 */
class Suivi extends Component
{
    #[Locked]
    public int $limoId;

    public static function visible(?Utilisateur $u, Reservation $r): bool
    {
        if ($u === null || ! $u->peutVoir('suivi_limousine') || $u->estPartenaire() || $r->estAnnulee()) {
            return false;
        }
        [$debut, $fin] = SuiviGps::fenetre($r);

        // le jour du trajet (position de la voiture dès le matin), et ensuite le parcours enregistré
        return $r->date_reservation->isSameDay(today()) || now()->gt($debut);
    }

    public function mount(int $limoId): void
    {
        $this->limoId = $limoId;
        abort_unless(self::visible(Auth::user(), $this->limo()), 403);
    }

    private function limo(): Reservation
    {
        return Reservation::query()->deType('limousine')->findOrFail($this->limoId);
    }

    /** Appelée par la carte toutes les 15 s : renvoie seulement les données, sans redessiner la section (la carte reste fixe). */
    #[Renderless]
    public function donnees(SuiviGps $gps): array
    {
        abort_unless(Auth::user()?->peutVoir('suivi_limousine'), 403);

        return $gps->suivi($this->limo());
    }

    public function render(SuiviGps $gps)
    {
        return view('livewire.limousine.suivi', ['initial' => $gps->suivi($this->limo()), 'secondes' => (int) config('queenpark.limousine.gps.secondes')]);
    }
}
