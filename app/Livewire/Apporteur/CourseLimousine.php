<?php

namespace App\Livewire\Apporteur;

use App\Livewire\Client\CourseLimousine as CourseClient;
use App\Models\PartenaireApporteur;
use App\Models\Reservation;
use App\Services\Limousine\Course;
use App\Support\TrajetLimousine;
use Illuminate\Support\Facades\Auth;

/**
 * 🚘 Dans l'espace du partenaire : dès que le chauffeur démarre la course de son client, il voit la limousine
 * avancer sur la carte, le prochain arrêt et l'heure d'arrivée estimée (même affichage que l'espace client).
 */
class CourseLimousine extends CourseClient
{
    /** La limousine, seulement si ce partenaire l'a commandée et qu'elle n'est pas annulée. */
    protected function limo(): ?Reservation
    {
        /** @var PartenaireApporteur|null $p */
        $p = Auth::guard('apporteur')->user();
        if (! $p) {
            return null;
        }

        return Reservation::query()->deType('limousine')->actives()->where('id_apporteur', $p->id)->find($this->limoId);
    }

    public function render(Course $course)
    {
        $r = $this->limo() ?? abort(404);

        return view('livewire.client.course-limousine', [
            'initial' => $course->vueEspaceClient($r),
            'voiture' => TrajetLimousine::depuis($r)->voiture,
            'titre' => 'Limousine de '.(trim($r->nom_complet) ?: 'votre client').' · en direct',
        ]);
    }
}
