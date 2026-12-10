<?php

namespace App\Livewire\Vitrine;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Anti-abus des demandes du site (devis, page d'une salle ou d'un artiste, simulateur) : champ piège invisible
 * (les robots le remplissent) et 5 demandes par heure et par adresse IP, toutes demandes confondues.
 */
trait ProtegeLesDemandes
{
    /** Champ piège : invisible pour les personnes, rempli par les robots */
    public string $site_web = '';

    /** Règles communes des coordonnées. */
    protected function reglesCoordonnees(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            'telephone' => ['required', 'string', 'max:40', 'regex:/^\+?[\d\s.\-]{8,}$/'],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    protected function messagesCoordonnees(): array
    {
        return ['nom.*' => __('vitrine.erreurs.nom'), 'telephone.*' => __('vitrine.erreurs.telephone'), 'email.*' => __('vitrine.erreurs.email')];
    }

    /**
     * true : la demande peut être enregistrée. false : robot (on fait comme si, sans rien enregistrer)
     * ou trop de demandes (message sous le téléphone).
     */
    protected function demandeAutorisee(): bool
    {
        if ($this->site_web !== '') {
            return false;
        }
        $cle = 'vitrine-devis:'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, (int) config('queenpark.vitrine.demandes_par_heure'))) {
            $this->addError('telephone', __('vitrine.devis.trop'));

            return false;
        }
        RateLimiter::hit($cle, 3600);

        return true;
    }
}
