<?php

namespace App\Livewire\Concerns;

use App\Exceptions\RegleMetier;
use App\Models\Utilisateur;
use App\Services\Clients\RechercheCin;
use App\Support\Telephone;
use Livewire\Attributes\Locked;

/**
 * CIN tapée : si le client est déjà connu, une fenêtre montre ses informations et demande
 * si c'est bien lui. « Oui » remplit le formulaire, « Non » le laisse vide.
 * Vue de la fenêtre : livewire/partials/popup-client-cin.
 */
trait ConfirmeClientParCin
{
    public ?string $messageCin = null;

    /** @var array<string, string|int|null>|null client trouvé, en attente de confirmation */
    #[Locked]
    public ?array $clientTrouve = null;

    /** Dernière CIN cherchée : la même CIN n'est pas cherchée deux fois de suite. */
    #[Locked]
    public ?string $cinCherchee = null;

    abstract protected function chercheurCin(): ?Utilisateur;

    protected function chercherClientParCin(): void
    {
        $cin = trim($this->cin);
        if ($cin === $this->cinCherchee) {
            return;
        }
        $this->messageCin = null;
        $this->clientTrouve = null;
        $this->resetErrorBag('cin');
        if ($cin === '' || ! ($par = $this->chercheurCin())) {
            $this->cinCherchee = null;

            return;
        }

        try {
            $client = app(RechercheCin::class)->chercher($par, $cin, request()->ip());
        } catch (RegleMetier $e) {
            $this->addError('cin', $e->getMessage());

            return;
        }
        $this->cinCherchee = $cin;
        $this->clientTrouve = $client;
    }

    /** « Oui, c'est lui » : ses informations remplissent le formulaire. */
    public function confirmerClient(): void
    {
        $client = $this->clientTrouve;
        if (! $client) {
            return;
        }
        foreach (['date_delivrance', 'nom_client', 'prenom_client', 'adresse', 'wilaya'] as $champ) {
            if (property_exists($this, $champ) && filled($client[$champ] ?? null)) {
                $this->{$champ} = (string) $client[$champ];
            }
        }
        foreach ([1 => 'telephone', 2 => 'telephone2', 3 => 'telephone3'] as $i => $champ) {
            if (filled($client[$champ] ?? null)) {
                [$numero, $nom] = Telephone::decouper((string) $client[$champ]);
                $this->telephones[$i] = ['numero' => $numero, 'nom' => $nom];
            }
        }
        $this->clientTrouve = null;
        $this->messageCin = 'Client déjà connu : ses informations ont été remplies.';
    }

    /** « Non, ce n'est pas lui » : rien n'est rempli. */
    public function refuserClient(): void
    {
        $this->clientTrouve = null;
        $this->messageCin = null;
    }
}
