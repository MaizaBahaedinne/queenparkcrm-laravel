<?php

namespace App\Livewire\Concerns;

use App\Services\Clients\ScanCin;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * 📱 Formulaire de contrat : QR code pour scanner la pièce d'identité du client avec un téléphone.
 * Le PC interroge la session toutes les 2 secondes ; le résultat remplit les champs du client.
 * Vue : livewire/salles/partials/scan-cin.
 */
trait ScanCinParTelephone
{
    #[Locked]
    public ?string $jetonScan = null;

    public string $etatScan = '';

    public ?string $messageScan = null;

    public function ouvrirScanCin(): void
    {
        $this->authorize('gerer');
        $this->jetonScan && app(ScanCin::class)->fermer($this->jetonScan);
        $this->jetonScan = app(ScanCin::class)->ouvrir((int) Auth::id());
        $this->etatScan = 'attente';
        $this->messageScan = null;
    }

    public function fermerScanCin(): void
    {
        $this->jetonScan && app(ScanCin::class)->fermer($this->jetonScan);
        $this->jetonScan = null;
        $this->etatScan = '';
    }

    public function verifierScanCin(): void
    {
        if (! $this->jetonScan) {
            return;
        }
        $scan = app(ScanCin::class);
        $etat = $scan->etat($this->jetonScan, (int) Auth::id());
        if ($etat === null) {
            $this->jetonScan = null;
            $this->etatScan = 'expire';

            return;
        }
        $this->etatScan = $etat;
        if ($etat !== 'recu' || ($d = $scan->recuperer($this->jetonScan, (int) Auth::id())) === null) {
            return;
        }
        $this->jetonScan = null;
        $this->etatScan = '';
        $remplis = [];
        foreach (['nom_client' => 'nom', 'prenom_client' => 'prénom', 'adresse' => 'adresse', 'wilaya' => 'wilaya', 'date_delivrance' => 'date de délivrance'] as $champ => $libelle) {
            if (filled($d[$champ] ?? null) && property_exists($this, $champ)) {
                $this->{$champ} = $d[$champ];
                $this->resetErrorBag($champ);
                $remplis[] = $libelle;
            }
        }
        if (filled($d['cin'] ?? null)) {
            $this->cin = $d['cin'];
            $remplis[] = 'CIN';
            $this->updatedCin(); // client déjà connu ? même fenêtre que si la CIN est tapée
        }
        $this->messageScan = $remplis ? 'Pièce scannée : '.implode(', ', array_reverse($remplis)).' remplis. Vérifiez-les.' : 'Rien n\'a pu être lu sur la pièce : remplissez à la main.';
    }
}
