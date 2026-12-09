<?php

namespace App\Livewire\Vitrine;

use App\Services\Vitrine\SiteVitrine;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Locked;

/**
 * Pages Livewire du site vitrine : la langue de l'adresse (/fr, /ar, /en) est gardée pour les échanges
 * suivants avec le serveur (qui n'ont plus le /fr dans l'adresse).
 */
trait AvecLangue
{
    #[Locked]
    public string $langue = 'fr';

    /** Échanges suivants (clic, envoi) : la langue gardée dans le composant. Au 1er affichage, le middleware l'a déjà mise. */
    public function hydrateAvecLangue(): void
    {
        app()->setLocale($this->langue);
        URL::defaults(['langue' => $this->langue]);
    }

    public function mountAvecLangue(): void
    {
        $this->langue = in_array(app()->getLocale(), SiteVitrine::LANGUES, true) ? app()->getLocale() : 'fr';
        $this->hydrateAvecLangue();
    }
}
