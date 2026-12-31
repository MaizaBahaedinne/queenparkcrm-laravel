<?php

namespace App\Livewire\Client;

use App\Exceptions\RegleMetier;
use App\Http\Middleware\DemoEspaceClient;
use App\Livewire\Client\Concerns\ContratOuvert;
use App\Models\Reservation;
use App\Models\SavDemande;
use App\Services\Sav\SavService;
use App\Support\Format;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Service après-vente : le client ouvre une demande (réclamation, objet oublié, caution, photos & vidéos, facture…)
 * sur un de ses contrats ou services, échange avec l'équipe et suit le statut.
 */
#[Layout('layouts::client')]
#[Title('Service après-vente')]
class Sav extends Component
{
    use ContratOuvert;

    #[Url(as: 'demande', except: null)]
    #[Locked]
    public ?int $ouverte = null;

    public bool $nouvelle = false;

    public ?int $idContrat = null;

    public string $categorie = '';

    public string $sujet = '';

    public string $message = '';

    public string $reponse = '';

    public function mount(): void
    {
        if ($this->ouverte && ! $this->demandes->contains('id', $this->ouverte)) {
            $this->ouverte = null;
        }
        $this->marquerLue();
    }

    /** Contrats et services du numéro sur lesquels on peut ouvrir une demande : id => libellé. */
    #[Computed]
    public function choix(): Collection
    {
        // Union (+) et non flatMap : les clés sont les id des contrats et ne doivent pas être renumérotées
        return $this->mesContrats()->reduce(function (Collection $choix, Reservation $r) {
            $nom = $r->noms_maries ?: trim($r->prenom_client.' '.$r->nom_client);
            $lignes = [$r->id => Format::service($r->type_service).($r->salle ? ' '.$r->salle->nom : '').' · '.$r->date_reservation->format('d/m/Y').($nom ? ' · '.$nom : '')];
            foreach ($r->services as $s) {
                $lignes[$s->id] = '↳ '.Format::service($s->type_service).' · '.$s->date_reservation->format('d/m/Y');
            }

            return $choix->union($lignes);
        }, collect());
    }

    /** @return Collection<int, SavDemande> */
    #[Computed]
    public function demandes(): Collection
    {
        return SavDemande::whereIn('id_reservation', $this->choix->keys())->with('messages')->latest('id')->get();
    }

    #[Computed]
    public function demande(): ?SavDemande
    {
        return $this->ouverte ? $this->demandes->firstWhere('id', $this->ouverte) : null;
    }

    public function ouvrir(int $id): void
    {
        abort_unless($this->demandes->contains('id', $id), 404);
        $this->ouverte = $id;
        $this->nouvelle = false;
        $this->reponse = '';
        $this->resetErrorBag();
        unset($this->demande);
        $this->marquerLue();
    }

    public function fermer(): void
    {
        $this->ouverte = null;
        $this->nouvelle = false;
    }

    public function commencer(): void
    {
        $this->nouvelle = true;
        $this->ouverte = null;
        $this->idContrat ??= (int) ($this->compte()->id_reservation ?: $this->choix->keys()->first());
        $this->resetErrorBag();
    }

    public function envoyer(SavService $sav): void
    {
        $this->validate(['idContrat' => ['required', 'integer']], ['idContrat.required' => 'Choisissez le contrat concerné.']);
        abort_unless($this->choix->has($this->idContrat), 404);
        try {
            $d = $sav->ouvrir(Reservation::findOrFail($this->idContrat), $this->compte()->telephone, $this->categorie, $this->sujet, $this->message);
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        \App\Services\EspaceClient\Journal::action('sav', $this->categorie ?: null, (int) $this->idContrat);
        $this->resetErrorBag();
        $this->reset('categorie', 'sujet', 'message', 'nouvelle');
        unset($this->demandes);
        $this->ouvrir($d->id);
        session()->now('succes', 'Votre demande est envoyée. L\'équipe Queen Park vous répond ici.');
    }

    public function repondre(SavService $sav): void
    {
        $d = $this->demande ?? abort(404);
        try {
            $sav->repondreClient($d, $this->reponse);
        } catch (RegleMetier $e) {
            $this->addError($e->champ, $e->getMessage());

            return;
        }
        $this->resetErrorBag();
        $this->reponse = '';
        unset($this->demandes, $this->demande);
    }

    private function marquerLue(): void
    {
        if ($this->demande && ! $this->demande->lu_client && ! DemoEspaceClient::actif()) {
            $this->demande->update(['lu_client' => true]);
        }
    }

    public function render()
    {
        return view('livewire.client.sav');
    }
}
