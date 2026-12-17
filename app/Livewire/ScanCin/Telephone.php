<?php

namespace App\Livewire\ScanCin;

use App\Services\Clients\ScanCin;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * 📱 Page ouverte sur le téléphone par le QR code du formulaire de contrat (lien secret, sans connexion).
 * La caméra lit le recto puis le verso de la pièce sur le téléphone même (resources/js/scan-cin.js) ;
 * seuls les champs lus et vérifiés sont envoyés, vers le formulaire ouvert sur le PC.
 */
#[Layout('layouts.scan')]
#[Title("Scan de la pièce d'identité")]
class Telephone extends Component
{
    #[Locked]
    public string $jeton = '';

    public bool $valide = false;

    public bool $envoye = false;

    public function mount(string $jeton): void
    {
        $this->jeton = $jeton;
        $this->valide = app(ScanCin::class)->marquerOuvert($jeton);
    }

    /**
     * Le téléphone affiche lui-même « Envoyé au PC » (pas de nouveau rendu : la caméra et la lecture sont dans la page).
     *
     * @param  array<string, mixed>  $donnees
     */
    #[Renderless]
    public function envoyer(array $donnees): bool
    {
        $ok = app(ScanCin::class)->deposer($this->jeton, $donnees);
        $ok ? $this->envoye = true : $this->valide = false;

        return $ok;
    }

    public function render()
    {
        return view('livewire.scan-cin.telephone', [
            'wilayas' => config('queenpark.wilayas'),
            'ocr' => ['worker' => asset('vendor/ocr/worker.min.js'), 'core' => asset('vendor/ocr'), 'langues' => asset('vendor/ocr/langues')],
        ]);
    }
}
