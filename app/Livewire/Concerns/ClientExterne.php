<?php

namespace App\Livewire\Concerns;

use App\Exceptions\RegleMetier;
use App\Services\Clients\RechercheCin;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Client d'un service réservé sans contrat de salle (limousine, troupe, artiste, photographe).
 * Vue : livewire/partials/client-externe.
 */
trait ClientExterne
{
    public string $noms_maries = '';

    public string $cin = '';

    public string $date_delivrance = '';

    public string $nom_client = '';

    public string $prenom_client = '';

    public string $adresse = '';

    /** @var array<int, array{numero: string, nom: string}> */
    public array $telephones = [1 => ['numero' => '', 'nom' => ''], 2 => ['numero' => '', 'nom' => ''], 3 => ['numero' => '', 'nom' => '']];

    public string $whatsapp_pays = 'TN';

    public string $whatsapp_numero = '';

    public ?string $messageCin = null;

    /** CIN tapée : si le client est déjà connu, ses informations sont remplies. */
    public function updatedCin(): void
    {
        $this->messageCin = null;
        $this->resetErrorBag('cin');
        if (trim($this->cin) === '') {
            return;
        }
        try {
            $client = app(RechercheCin::class)->chercher(Auth::user(), $this->cin, request()->ip());
        } catch (RegleMetier $e) {
            $this->addError('cin', $e->getMessage());

            return;
        }
        if (! $client) {
            return;
        }
        foreach (['date_delivrance', 'nom_client', 'prenom_client', 'adresse'] as $champ) {
            if (filled($client[$champ] ?? null)) {
                $this->{$champ} = (string) $client[$champ];
            }
        }
        foreach ([1 => 'telephone', 2 => 'telephone2', 3 => 'telephone3'] as $i => $champ) {
            if (filled($client[$champ] ?? null)) {
                [$numero, $nom] = Telephone::decouper($client[$champ]);
                $this->telephones[$i] = ['numero' => $numero, 'nom' => $nom];
            }
        }
        $this->messageCin = 'Client déjà connu : ses informations ont été remplies.';
    }

    /** @return array<string, mixed> */
    protected function reglesClientExterne(): array
    {
        return [
            'noms_maries' => ['required', 'string', 'max:150'],
            'cin' => ['nullable', 'regex:/^[A-Za-z0-9]{4,20}$/'],
            'date_delivrance' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nom_client' => ['required', 'string', 'max:100'],
            'prenom_client' => ['required', 'string', 'max:100'],
            'adresse' => ['nullable', 'string', 'max:500'],
            'telephones.1.numero' => ['required', function ($attr, $valeur, $echec) {
                if (! Telephone::estTunisienValide($valeur)) {
                    $echec('Numéro tunisien : 8 chiffres (ex. 22 123 456), avec ou sans +216.');
                }
            }],
            'telephones.*.numero' => ['nullable', 'string', 'max:20'],
            'telephones.*.nom' => ['nullable', 'string', 'max:40'],
            'whatsapp_pays' => ['required', Rule::in(array_column(config('pays'), 0))],
        ];
    }

    /** @return array<string, string> */
    protected function nomsChampsClient(): array
    {
        return [
            'noms_maries' => 'noms des mariés', 'nom_client' => 'nom', 'prenom_client' => 'prénom', 'cin' => 'CIN',
            'date_delivrance' => 'date de délivrance', 'telephones.1.numero' => 'téléphone 1',
        ];
    }

    /**
     * Champs du client prêts à enregistrer, ou null (erreur affichée) si le WhatsApp n'est pas valable.
     *
     * @return array<string, mixed>|null
     */
    protected function donneesClientExterne(): ?array
    {
        try {
            $whatsapp = Telephone::whatsapp($this->whatsapp_numero, $this->whatsapp_pays);
        } catch (InvalidArgumentException $e) {
            $this->addError('whatsapp_numero', $e->getMessage());

            return null;
        }

        return [
            'noms_maries' => $this->noms_maries, 'cin' => strtoupper(trim($this->cin)), 'date_delivrance' => $this->date_delivrance,
            'nom_client' => $this->nom_client, 'prenom_client' => $this->prenom_client, 'adresse' => $this->adresse,
            'telephone' => Telephone::avecNom($this->telephones[1]['numero'], $this->telephones[1]['nom']),
            'telephone2' => Telephone::avecNom($this->telephones[2]['numero'], $this->telephones[2]['nom']),
            'telephone3' => Telephone::avecNom($this->telephones[3]['numero'], $this->telephones[3]['nom']),
            'whatsapp' => $whatsapp,
        ];
    }
}
