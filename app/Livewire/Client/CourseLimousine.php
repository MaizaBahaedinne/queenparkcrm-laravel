<?php

namespace App\Livewire\Client;

use App\Models\EspaceClient;
use App\Models\Reservation;
use App\Services\Limousine\Course;
use App\Support\TrajetLimousine;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * 🚘 Sur l'accueil de l'espace client, le jour de la fête : dès que le chauffeur démarre la course, le couple voit
 * sa limousine avancer sur la carte, le prochain arrêt avec l'heure d'arrivée estimée, et les points déjà faits.
 * Avant le départ, rien ne s'affiche (la page vérifie toutes les 15 secondes).
 */
class CourseLimousine extends Component
{
    #[Locked]
    public int $limoId;

    public function mount(int $limoId): void
    {
        $this->limoId = $limoId;
        abort_unless($this->limo() !== null, 404);
    }

    /** La limousine, seulement si elle appartient à un contrat de ce numéro (ou y est liée) et n'est pas annulée. */
    protected function limo(): ?Reservation
    {
        /** @var EspaceClient|null $compte */
        $compte = Auth::guard('client')->user();
        if (! $compte) {
            return null;
        }
        $ids = $compte->contrats()->flatMap(fn (Reservation $c) => [$c->id, ...$c->services->pluck('id')]);
        if (! $ids->contains($this->limoId)) {
            return null;
        }

        return Reservation::query()->deType('limousine')->actives()->with('contratSalle.salle')->find($this->limoId);
    }

    #[Renderless]
    public function etat(Course $course): array
    {
        $r = $this->limo();

        return $r ? $course->vueEspaceClient($r) : ['statut' => 'bientot'];
    }

    public function render(Course $course)
    {
        $r = $this->limo() ?? abort(404);

        return view('livewire.client.course-limousine', ['initial' => $course->vueEspaceClient($r), 'voiture' => TrajetLimousine::depuis($r)->voiture]);
    }
}
