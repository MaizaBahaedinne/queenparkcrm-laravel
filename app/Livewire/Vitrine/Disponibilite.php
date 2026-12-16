<?php

namespace App\Livewire\Vitrine;

use App\Services\Vitrine\SiteVitrine;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** 🌐 Le visiteur choisit une date : chaque salle est « libre » ou « déjà réservée », en journée et en soirée. */
#[Layout('layouts.vitrine')]
class Disponibilite extends Component
{
    use AvecLangue;

    #[Url]
    public string $date = '';

    public function render(SiteVitrine $site)
    {
        $etat = $this->date !== '' ? (SiteVitrine::controlerDate($this->date) ?? 'passe') : null;

        return view('livewire.vitrine.disponibilite', [
            'etat' => $etat,
            'resultats' => $etat === 'ok' ? $site->disponibilites($this->date) : [],
            'creneaux' => $etat === 'ok' ? $site->creneaux() : [],
        ])->title(__('vitrine.dispo.titre'));
    }
}
