<?php

namespace App\Livewire\Salles\Concerns;

use App\Exceptions\RegleMetier;
use App\Models\Utilisateur;
use App\Services\Clients\RechercheCin;
use App\Support\Telephone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Champs communs d'un contrat de salle (événement, client, prix) : nouveau contrat et validation d'une pré-réservation.
 * Les vues correspondantes sont dans livewire/salles/partials/.
 */
trait ChampsContratSalle
{
    // Événement
    public string $type_evenement = '';

    public ?int $nombre_invites = null;

    public string $noms_maries = '';

    /** @var list<string> */
    public array $options = [];

    public string $source_client = '';

    // Client
    public string $cin = '';

    public string $date_delivrance = '';

    public string $nom_client = '';

    public string $prenom_client = '';

    public string $adresse = '';

    public string $wilaya = '';

    /** @var array<int, array{numero: string, nom: string}> */
    public array $telephones = [1 => ['numero' => '', 'nom' => ''], 2 => ['numero' => '', 'nom' => ''], 3 => ['numero' => '', 'nom' => '']];

    public string $whatsapp_pays = 'TN';

    public string $whatsapp_numero = '';

    public string $email = '';

    // Prix
    public string $prix_total = '';

    public string $avance = '0';

    public ?string $messageCin = null;

    abstract public function estPreContrat(): bool;

    /** CIN tapée : si le client est déjà connu, ses informations sont remplies (recherche limitée, QA R05). */
    public function updatedCin(): void
    {
        $this->messageCin = null;
        $this->resetErrorBag('cin');
        if ($this->estPreContrat() || trim($this->cin) === '') {
            return;
        }

        try {
            $client = app(RechercheCin::class)->chercher($this->utilisateur(), $this->cin, request()->ip());
        } catch (RegleMetier $e) {
            $this->addError('cin', $e->getMessage());

            return;
        }
        if (! $client) {
            return;
        }

        foreach (['date_delivrance', 'nom_client', 'prenom_client', 'adresse', 'wilaya'] as $champ) {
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

    /**
     * Règles des champs communs. Un pré-contrat ne demande que le nom, un téléphone et le prix.
     *
     * @return array<string, mixed>
     */
    protected function reglesContrat(): array
    {
        $max = (int) config('queenpark.salles.invites_max');
        $regles = [
            'date_reservation' => ['required', 'date_format:Y-m-d'],
            'heure_debut' => ['required', 'date_format:H:i'],
            'heure_fin' => ['required', 'date_format:H:i'],
            'type_evenement' => ['required', Rule::in(config('queenpark.types_evenement'))],
            'nombre_invites' => ['required', 'integer', 'min:1', "max:{$max}"],
            'noms_maries' => ['required', 'string', 'max:150'],
            'options' => ['array'],
            'options.*' => [Rule::in(config('queenpark.options_salle'))],
            'nom_client' => ['required', 'string', 'max:100'],
            'telephones.1.numero' => ['required', function ($attr, $valeur, $echec) {
                if (! Telephone::estTunisienValide($valeur)) {
                    $echec('Numéro tunisien : 8 chiffres (ex. 22 123 456), avec ou sans +216.');
                }
            }],
            'telephones.1.nom' => ['required', 'string', 'max:40'],
            'telephones.2.numero' => ['nullable', 'string', 'max:20'],
            'telephones.2.nom' => ['nullable', 'string', 'max:40'],
            'whatsapp_pays' => ['required', Rule::in(array_column(config('pays'), 0))],
            'email' => ['nullable', 'email', 'max:150'],
            'prix_total' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];

        if ($this->estPreContrat()) {
            return $regles;
        }

        return $regles + [
            'source_client' => ['nullable', Rule::in(config('queenpark.sources_client'))],
            'cin' => ['required', 'regex:/^[A-Za-z0-9]{4,20}$/'],
            'date_delivrance' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'prenom_client' => ['required', 'string', 'max:100'],
            'adresse' => ['required', 'string', 'max:500'],
            'wilaya' => ['required', Rule::in(config('queenpark.wilayas'))],
            'telephones.3.numero' => ['nullable', 'string', 'max:20'],
            'telephones.3.nom' => ['nullable', 'string', 'max:40'],
            'avance' => ['required', 'numeric', 'min:0', 'lte:prix_total'],
        ];
    }

    /** @return array<string, string> */
    protected function nomsChamps(): array
    {
        return [
            'type_evenement' => "type d'événement", 'nombre_invites' => "nombre d'invités", 'noms_maries' => 'noms des mariés',
            'nom_client' => 'nom', 'prenom_client' => 'prénom', 'cin' => 'CIN', 'date_delivrance' => 'date de délivrance',
            'telephones.1.numero' => 'téléphone 1', 'telephones.1.nom' => 'à qui (téléphone 1)', 'prix_total' => 'prix total',
            'avance' => 'avance', 'date_limite' => 'date limite', 'wilaya' => 'wilaya', 'adresse' => 'adresse',
            'service_id' => 'salle', 'email' => 'e-mail', 'date_reservation' => 'date', 'heure_debut' => 'heure de début', 'heure_fin' => 'heure de fin',
        ];
    }

    /**
     * Ajoute aux données validées les téléphones « numéro (À qui) » et le numéro WhatsApp.
     * Renvoie null (avec l'erreur affichée) si le numéro WhatsApp n'est pas valable.
     *
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>|null
     */
    protected function completerDonnees(array $donnees): ?array
    {
        try {
            $donnees['whatsapp'] = Telephone::whatsapp($this->whatsapp_numero, $this->whatsapp_pays);
        } catch (InvalidArgumentException $e) {
            $this->addError('whatsapp_numero', $e->getMessage());

            return null;
        }

        return $donnees + [
            'telephone' => Telephone::avecNom($this->telephones[1]['numero'], $this->telephones[1]['nom']),
            'telephone2' => Telephone::avecNom($this->telephones[2]['numero'], $this->telephones[2]['nom']),
            'telephone3' => Telephone::avecNom($this->telephones[3]['numero'], $this->telephones[3]['nom']),
        ];
    }

    protected function utilisateur(): Utilisateur
    {
        return Auth::user();
    }
}
