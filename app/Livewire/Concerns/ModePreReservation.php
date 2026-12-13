<?php

namespace App\Livewire\Concerns;

use App\Models\Reservation;
use Livewire\Attributes\Url;

/**
 * Formulaire d'un service (limousine, troupe, artiste, photographe) en mode « pré-réservation » : ?type=pre_contrat.
 * Comme l'ancien disponibilite.php : pas d'avance, une date limite de paiement, client réduit au nom et au téléphone
 * (noms des mariés et prénom facultatifs). Seulement pour un client externe (pas pour un service ajouté à un contrat de salle).
 * ?retour=dispo : après l'enregistrement, on revient à la page Disponibilité (confirmation + fiche à imprimer).
 */
trait ModePreReservation
{
    #[Url(as: 'type', except: 'contrat')]
    public string $typeContrat = 'contrat';

    #[Url(as: 'retour', except: '')]
    public string $retourVers = '';

    public string $date_limite = '';

    protected function normaliserModePre(): void
    {
        $this->typeContrat = $this->typeContrat === 'pre_contrat' && $this->contratId === null ? 'pre_contrat' : 'contrat';
        $this->retourVers = $this->retourVers === 'dispo' ? 'dispo' : '';
    }

    public function estPreReservation(): bool
    {
        return $this->typeContrat === 'pre_contrat' && $this->contratId === null;
    }

    /** Règles à ajouter (ou remplacer) en mode pré-réservation. */
    protected function reglesPre(): array
    {
        return [
            'date_limite' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:date_reservation'],
            'noms_maries' => ['nullable', 'string', 'max:150'],
            'prenom_client' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    protected function donneesPre(): array
    {
        return $this->estPreReservation() ? ['type_contrat' => 'pre_contrat', 'date_limite' => $this->date_limite] : [];
    }

    /** Page Disponibilité du service, au jour de la réservation, avec la confirmation (?ok=…). */
    protected function retourDisponibilite(Reservation $r)
    {
        return $this->redirectRoute('disponibilite', [
            'service' => $r->type_service, 'date' => $r->date_reservation->toDateString(), 'ok' => $r->id,
        ], navigate: true);
    }
}
