<?php

namespace App\Livewire\Concerns;

use App\Models\Reservation;
use App\Services\ServicesLies\ClientService;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Fenêtre « Modifier le client » d'un service réservé pour un client externe.
 * Le composant fournit serviceCourant() et peutModifier(), et met $edition à 'client'.
 * Vue : livewire/partials/modal-client-service.
 */
trait EditionClientService
{
    /** @var array<string, string> */
    public array $client = [];

    /** @var array<int, array{numero: string, nom: string}> */
    public array $telephones = [];

    public string $whatsapp_pays = 'TN';

    public string $whatsapp_numero = '';

    abstract protected function serviceCourant(): Reservation;

    abstract public function peutModifier(): bool;

    public function modifierClient(): void
    {
        $s = $this->serviceCourant();
        abort_unless($this->peutModifier() && ! $s->id_contrat_salle, 403);
        $this->client = [
            'noms_maries' => (string) $s->noms_maries, 'nom_client' => (string) $s->nom_client, 'prenom_client' => (string) $s->prenom_client,
            'cin' => (string) $s->cin, 'date_delivrance' => (string) $s->date_delivrance?->toDateString(), 'adresse' => (string) $s->adresse,
        ];
        foreach ([1 => 'telephone', 2 => 'telephone2', 3 => 'telephone3'] as $i => $champ) {
            [$numero, $nom] = Telephone::decouper($s->{$champ});
            $this->telephones[$i] = ['numero' => $numero, 'nom' => $nom];
        }
        [$this->whatsapp_pays, $this->whatsapp_numero] = Telephone::decouperWhatsapp($s->whatsapp);
        $this->resetErrorBag();
        $this->edition = 'client';
    }

    public function enregistrerClient(ClientService $service): void
    {
        $s = $this->serviceCourant();
        abort_unless($this->peutModifier() && ! $s->id_contrat_salle, 403);
        $d = $this->validate([
            'client.noms_maries' => ['required', 'string', 'max:150'],
            'client.nom_client' => ['required', 'string', 'max:100'],
            'client.prenom_client' => ['required', 'string', 'max:100'],
            'client.cin' => ['nullable', 'regex:/^[A-Za-z0-9]{4,20}$/'],
            'client.date_delivrance' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'client.adresse' => ['nullable', 'string', 'max:500'],
            'telephones.1.numero' => ['required', 'string', 'max:20'],
            'telephones.*.numero' => ['nullable', 'string', 'max:20'],
            'telephones.*.nom' => ['nullable', 'string', 'max:40'],
            'whatsapp_pays' => ['required', Rule::in(array_column(config('pays'), 0))],
        ], [], ['client.noms_maries' => 'noms des mariés', 'client.nom_client' => 'nom', 'client.prenom_client' => 'prénom', 'client.cin' => 'CIN', 'telephones.1.numero' => 'téléphone 1']);

        try {
            $whatsapp = Telephone::whatsapp($this->whatsapp_numero, $this->whatsapp_pays);
        } catch (InvalidArgumentException $e) {
            $this->addError('whatsapp_numero', $e->getMessage());

            return;
        }

        $service->modifier($s, $d['client'] + [
            'telephone' => Telephone::avecNom($this->telephones[1]['numero'], $this->telephones[1]['nom'] ?? ''),
            'telephone2' => Telephone::avecNom($this->telephones[2]['numero'] ?? '', $this->telephones[2]['nom'] ?? ''),
            'telephone3' => Telephone::avecNom($this->telephones[3]['numero'] ?? '', $this->telephones[3]['nom'] ?? ''),
            'whatsapp' => $whatsapp,
        ], Auth::user());

        $this->edition = null;
        $this->apresModification();
        session()->flash('succes', 'Coordonnées du client enregistrées.');
    }

    /** Vide les données calculées après une modification. */
    abstract protected function apresModification(): void;
}
