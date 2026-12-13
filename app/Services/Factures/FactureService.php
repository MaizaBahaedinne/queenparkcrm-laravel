<?php

namespace App\Services\Factures;

use App\Exceptions\RegleMetier;
use App\Models\Facture;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Support\DetailsService;
use App\Support\Format;
use App\Support\TrajetLimousine;
use App\Support\Tva;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 🧾 Factures des contrats de salle, établies sur demande du client.
 * Le numéro se suit dans l'année d'émission ; les lignes (salle + services associés actifs) et le taux de TVA
 * sont figés : la facture ne bouge plus si le contrat change ensuite.
 */
class FactureService
{
    /** @throws RegleMetier */
    public function etablir(Reservation $c, Utilisateur $par): Facture
    {
        if ($c->type_service !== 'salle' || $c->estPreContrat()) {
            throw new RegleMetier('Une facture s\'établit pour un contrat de salle confirmé.');
        }
        if ($c->estAnnulee()) {
            throw new RegleMetier('Ce contrat est annulé : pas de facture.');
        }

        return DB::transaction(function () use ($c, $par) {
            if ($existante = Facture::where('id_reservation', $c->id)->lockForUpdate()->first()) {
                return $existante;
            }
            $annee = (int) now()->format('Y');
            $numero = (int) Facture::where('annee', $annee)->lockForUpdate()->max('numero') + 1;
            $lignes = self::lignes($c->loadMissing(['salle', 'services']))
                ->map(fn ($l) => array_intersect_key($l, array_flip(['id', 'libelle', 'detail', 'montant'])))->values()->all();

            return Facture::create([
                'id_reservation' => $c->id,
                'annee' => $annee,
                'numero' => $numero,
                'lignes' => $lignes,
                'total_ttc' => round(array_sum(array_column($lignes, 'montant')), 3),
                'taux_tva' => Tva::taux(),
                'emise_le' => now(),
                'emise_par' => $par->nom,
            ]);
        });
    }

    public static function de(Reservation $c): ?Facture
    {
        return Facture::where('id_reservation', $c->id)->first();
    }

    /**
     * Lignes du devis / de la facture : la salle puis chaque service associé encore actif (prix TTC).
     *
     * @return Collection<int, array{id: int, libelle: string, detail: string, montant: float, reste: float}>
     */
    public static function lignes(Reservation $r): Collection
    {
        $detailSalle = collect([
            $r->typeEvenement(),
            $r->date_reservation->format('d/m/Y'),
            Format::heure($r->heure_debut).' – '.Format::heure($r->heure_fin),
            $r->nombre_invites ? $r->nombre_invites.' invités' : null,
        ])->filter()->join(' · ');
        $options = $r->optionsSalle();

        $lignes = collect([[
            'id' => $r->id,
            'libelle' => 'Location de la salle '.($r->salle?->nom ?? ''),
            'detail' => $detailSalle.($options ? "\nOptions incluses : ".implode(', ', $options) : ''),
            'montant' => (float) $r->prix_total,
            'reste' => (float) $r->reste,
        ]]);

        foreach ($r->services->reject(fn (Reservation $s) => $s->estAnnulee()) as $s) {
            if ($s->type_service === 'limousine') {
                $libelle = 'Limousine';
                $detail = TrajetLimousine::depuis($s)->voiture;
            } else {
                $libelle = config("queenpark.services_lies.{$s->type_service}.titre", ucfirst($s->type_service));
                $detail = DetailsService::depuis($s)->resume();
            }
            $lignes->push([
                'id' => $s->id,
                'libelle' => $libelle,
                'detail' => collect([$detail, $s->date_reservation->format('d/m/Y')])->filter()->join(' · '),
                'montant' => (float) $s->prix_total,
                'reste' => (float) $s->reste,
            ]);
        }

        return $lignes;
    }

    /**
     * Lignes d'une facture émise, avec ce qui reste à payer aujourd'hui sur chaque réservation facturée.
     *
     * @return Collection<int, array{id: int, libelle: string, detail: string, montant: float, reste: float}>
     */
    public static function lignesFacture(Facture $f): Collection
    {
        $restes = Reservation::whereIn('id', array_column($f->lignes, 'id'))->pluck('reste', 'id');

        return collect($f->lignes)->map(fn ($l) => $l + ['reste' => min((float) $l['montant'], max(0, (float) ($restes[$l['id']] ?? 0)))]);
    }
}
