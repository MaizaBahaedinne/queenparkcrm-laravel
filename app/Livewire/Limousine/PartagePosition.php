<?php

namespace App\Livewire\Limousine;

use App\Models\Reservation;
use App\Services\Limousine\Course;
use App\Support\TrajetLimousine;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * 📍 Page du client (lien secret envoyé par le chauffeur, sans connexion) : il partage sa position en direct
 * pendant la course, et voit où en est sa limousine (arrivée estimée). Le partage s'arrête quand il ferme la page,
 * quand il appuie sur « Arrêter », ou à la fin de la course.
 */
#[Layout('layouts.course')]
#[Title('Votre limousine')]
class PartagePosition extends Component
{
    #[Locked]
    public string $jeton = '';

    public function mount(string $jeton): void
    {
        $this->jeton = $jeton;
    }

    private function limo(): ?Reservation
    {
        return app(Course::class)->reservationDuJeton($this->jeton);
    }

    #[Renderless]
    public function etat(Course $course): array
    {
        $r = $this->limo();

        return $r ? $course->vueClient($r) : ['statut' => 'expire'];
    }

    #[Renderless]
    public function envoyer(Course $course, mixed $lat, mixed $lng, mixed $precision = null): array
    {
        $r = $this->limo();
        if (! $r) {
            return ['statut' => 'expire'];
        }
        if ($course->etat($r)['etape'] !== 'termine' && is_numeric($lat) && is_numeric($lng)) {
            $course->positionClient($r, (float) $lat, (float) $lng, is_numeric($precision) ? (float) $precision : null);
        }

        return $course->vueClient($r);
    }

    #[Renderless]
    public function arreter(Course $course): array
    {
        $r = $this->limo();
        if (! $r) {
            return ['statut' => 'expire'];
        }
        $course->arreterPartage($r);

        return $course->vueClient($r);
    }

    public function render(Course $course)
    {
        $r = $this->limo();

        return view('livewire.limousine.partage-position', [
            'valide' => $r !== null,
            'voiture' => $r ? TrajetLimousine::depuis($r)->voiture : null,
            'initial' => $r ? $course->vueClient($r) : ['statut' => 'expire'],
        ]);
    }
}
