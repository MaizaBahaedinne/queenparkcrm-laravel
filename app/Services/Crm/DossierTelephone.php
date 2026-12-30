<?php

namespace App\Services\Crm;

use App\Models\Prospect;
use App\Models\Reservation;
use App\Services\EspaceClient\ContratsClient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 📞 Tout ce qui porte le même numéro de téléphone : le prospect du CRM, le client (base clients), ses
 * pré-réservations et ses réservations (contrats de salle et services réservés seuls). Le numéro est comparé
 * chiffres seuls (« 22 123 456 », « +216 22123456 », « 22123456 (Le marié) » sont le même numéro).
 */
class DossierTelephone
{
    /** Colonnes de téléphone d'une réservation. */
    private const COLONNES_RESERVATION = ContratsClient::COLONNES;

    /** @return list<string> numéros tunisiens à 8 chiffres */
    public static function numeros(?string ...$saisies): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($s) => ContratsClient::normaliser($s), $saisies))));
    }

    /** Condition SQL : l'une des colonnes porte l'un des numéros. */
    private static function telephoneParmi(Builder $q, array $colonnes, array $numeros): void
    {
        $valeurs = [];
        foreach ($numeros as $n) {
            array_push($valeurs, $n, '216'.$n, '00216'.$n);
        }
        $marques = implode(', ', array_fill(0, count($valeurs), '?'));
        $q->where(function (Builder $w) use ($colonnes, $valeurs, $marques) {
            foreach ($colonnes as $col) {
                $w->orWhereRaw("REGEXP_REPLACE(REGEXP_REPLACE(COALESCE($col, ''), '[(][^)]*[)]', ''), '[^0-9]', '') IN ($marques)", $valeurs);
            }
        });
    }

    /**
     * Pré-réservations et réservations principales (contrats de salle, services réservés seuls) à ces numéros,
     * la plus récente d'abord.
     *
     * @param  list<string>  $numeros
     * @return Collection<int, Reservation>
     */
    public function reservations(array $numeros): Collection
    {
        if (! $numeros) {
            return collect();
        }

        return Reservation::query()->whereNull('id_contrat_salle')->with('salle')
            ->tap(fn (Builder $q) => self::telephoneParmi($q, self::COLONNES_RESERVATION, $numeros))
            ->orderByDesc('date_reservation')->limit(50)->get();
    }

    /**
     * Prospects du CRM à ces numéros (ou reliés à cette réservation).
     *
     * @param  list<string>  $numeros
     * @return Collection<int, Prospect>
     */
    public function prospects(array $numeros, ?int $sauf = null, ?int $idReservation = null): Collection
    {
        if (! $numeros && ! $idReservation) {
            return collect();
        }

        return Prospect::query()
            ->where(function (Builder $q) use ($numeros, $idReservation) {
                if ($numeros) {
                    $q->orWhere(fn (Builder $w) => self::telephoneParmi($w, ['telephone', 'telephone2'], $numeros));
                }
                if ($idReservation) {
                    $q->orWhere('id_reservation', $idReservation);
                }
            })
            ->when($sauf, fn ($q) => $q->whereKeyNot($sauf))
            ->orderByDesc('created_at')->limit(20)->get();
    }

    /**
     * Le client (comme la base clients : ses contrats signés, sans les pré-réservations), tiré des réservations
     * de ce numéro : nom du contrat le plus récent, nombre de contrats non annulés, total et reste (services compris).
     *
     * @param  Collection<int, Reservation>  $reservations  résultat de reservations()
     */
    public function client(Collection $reservations): ?object
    {
        $contrats = $reservations->reject(fn (Reservation $r) => $r->estPreContrat());
        if ($contrats->isEmpty()) {
            return null;
        }
        $actifs = $contrats->reject(fn (Reservation $r) => $r->estAnnulee());
        $ids = $actifs->pluck('id')->all();
        $totaux = $ids ? DB::table('reservations')->whereRaw("COALESCE(statut, '') NOT LIKE 'annul%'")
            ->where(fn ($q) => $q->whereIn('id', $ids)->orWhereIn('id_contrat_salle', $ids))
            ->selectRaw('COALESCE(SUM(prix_total), 0) AS total, COALESCE(SUM(avance), 0) AS avance')->first() : null;
        $recent = $contrats->first();

        return (object) [
            'nom' => trim($recent->prenom_client.' '.$recent->nom_client) ?: ($recent->noms_maries ?: 'Client'),
            'nb' => $actifs->count(),
            'ca' => round((float) ($totaux->total ?? 0), 3),
            'reste' => max(0, round((float) ($totaux->total ?? 0) - (float) ($totaux->avance ?? 0), 3)),
        ];
    }
}
