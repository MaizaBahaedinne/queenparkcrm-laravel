<?php

namespace App\Livewire\Apporteur;

use App\Livewire\Limousine\Concerns\ChampsTrajet;
use App\Models\DemandeLimousine;
use App\Models\PartenaireApporteur;
use App\Services\Activite\Activite;
use App\Services\EspaceClient\ContratsClient;
use App\Support\Format;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Demande de limousine envoyée par un partenaire pour son client : passager, date, heure de prise en charge et trajet.
 * L'équipe est prévenue ; elle accepte (réservation express au prix normal) ou refuse avec un motif.
 * Tant qu'elle n'est pas acceptée, la demande ne bloque pas la voiture.
 */
#[Layout('layouts::apporteur')]
#[Title('Nouvelle demande')]
class NouvelleDemande extends Component
{
    use ChampsTrajet {
        placerSurCarte as private placerSurCarteTrajet;
    }

    public string $date_course = '';

    public string $passager_nom = '';

    public string $passager_telephone = '';

    public string $remarque = '';

    public function mount(): void
    {
        $this->date_course = today()->toDateString();
    }

    private function partenaire(): PartenaireApporteur
    {
        /** @var PartenaireApporteur $p */
        $p = Auth::guard('apporteur')->user();

        return $p;
    }

    /** Point choisi sur la carte : jamais gardé dans la base des lieux de Queen Park. */
    public function placerSurCarte(string $cible, string $nom, string $coords, bool $enregistrer = false): void
    {
        $this->placerSurCarteTrajet($cible, $nom, $coords, false);
    }

    protected function arriveeALaSalle(): bool
    {
        return false;
    }

    public function envoyer(Activite $activite)
    {
        $p = $this->partenaire();
        abort_unless($p->actif, 403);
        $regles = $this->reglesTrajet(false);
        unset($regles['prix_total']);
        $this->validate($regles + [
            'date_course' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'passager_nom' => ['required', 'string', 'max:150'],
            'passager_telephone' => ['required', function ($attr, $valeur, $echec) {
                if (! Telephone::estTunisienValide($valeur)) {
                    $echec('Numéro tunisien : 8 chiffres (ex. 22 123 456).');
                }
            }],
            'remarque' => ['nullable', 'string', 'max:500'],
        ], [], $this->nomsChampsTrajet() + [
            'date_course' => 'date', 'passager_nom' => 'nom du passager', 'passager_telephone' => 'téléphone du passager',
            'heure_debut' => 'heure de prise en charge',
        ]);

        $d = DemandeLimousine::create([
            'id_apporteur' => $p->id,
            'passager_nom' => trim($this->passager_nom),
            'passager_telephone' => ContratsClient::normaliser($this->passager_telephone) ?? trim($this->passager_telephone),
            'date_course' => $this->date_course,
            'heure' => $this->heure_debut.':00',
            'trajet' => $this->trajet()->json(),
            'remarque' => trim($this->remarque) ?: null,
        ]);

        $activite->client('demande_limousine', 'Demande de limousine · '.$p->nom,
            $d->passager_nom.' · '.$d->date_course->format('d/m/Y').' à '.Format::heure($d->heure).' · '.$d->trajetLimousine()->resume(),
            route('limousine', [], false));

        session()->flash('succes', 'Demande envoyée : Queen Park vous répond ici dès que possible.');

        return $this->redirectRoute('apporteur.accueil', navigate: true);
    }

    public function render()
    {
        return view('livewire.apporteur.nouvelle-demande');
    }
}
