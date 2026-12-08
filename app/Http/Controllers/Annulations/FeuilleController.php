<?php

namespace App\Http\Controllers\Annulations;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\Annulations\AnnulationService;
use Illuminate\Http\Request;

/**
 * Feuille d'annulation à imprimer et à faire signer au client (ancien attestation_annulation.php).
 * ?imprimer=1 lance l'impression à l'ouverture (juste après une annulation).
 */
class FeuilleController extends Controller
{
    public function __invoke(Request $request, Reservation $reservation, AnnulationService $annulations)
    {
        $c = $reservation->load('salle');
        $estSalle = $c->type_service === 'salle';
        $parent = ! $estSalle && $c->id_contrat_salle ? Reservation::with('salle')->find($c->id_contrat_salle) : null;

        // Service annulé avec sa salle : la feuille de la salle liste tout.
        if ($parent?->estAnnulee()) {
            return redirect()->route('annulations.feuille', [$parent, 'imprimer' => $request->boolean('imprimer') ?: null]);
        }
        abort_unless($c->estAnnulee(), 404, "Ce contrat n'est pas annulé.");

        // Service lié à une salle : les infos du client sont sur la salle.
        $client = collect(['nom_client', 'prenom_client', 'cin', 'telephone', 'adresse', 'wilaya', 'noms_maries'])
            ->mapWithKeys(fn ($k) => [$k => $c->{$k} ?: $parent?->{$k}]);

        $lignes = collect();
        if ($estSalle) {
            $lignes->push(['libelle' => $c->libelleService(), 'prix' => (float) $c->prix_total, 'verse' => (float) $c->avance]);
            foreach ($annulations->servicesAnnulesAvec($c) as $s) {
                $lignes->push(['libelle' => $s->libelleService(), 'prix' => (float) $s->prix_total, 'verse' => (float) $s->avance]);
            }
        } else {
            $lignes->push(['libelle' => $c->libelleService(), 'prix' => (float) $c->prix_total, 'verse' => (float) $c->avance]);
        }

        $dateAnnulation = $annulations->dateAnnulation($c) ?? now();
        $details = $estSalle ? [] : (json_decode((string) $c->options_choisies, true) ?: []);

        return view('annulations.feuille', [
            'c' => $c,
            'estSalle' => $estSalle,
            'parent' => $parent,
            'client' => $client,
            'nomClient' => trim($client['nom_client'].' '.$client['prenom_client']),
            'lignes' => $lignes,
            'totalPrix' => $lignes->sum('prix'),
            'totalVerse' => round($lignes->sum('verse'), 3),
            'gardes' => $estSalle ? $annulations->servicesGardes($c) : collect(),
            'dateAnnulation' => $dateAnnulation,
            'reference' => 'ANN-'.$dateAnnulation->format('Y').'-'.sprintf('%04d', $c->numero ?? $c->id),
            'typeEvenement' => ($estSalle ? $c->typeEvenement() : $parent?->typeEvenement()) ?: 'Événement',
            'lieu' => $details['lieu_evenement'] ?? $details['arrivee'] ?? $parent?->salle?->nom,
            'retour' => match (true) {
                $estSalle => route('contrats.fiche', $c),
                $c->type_service === 'limousine' => route('limousine.fiche', $c),
                default => route('services.fiche', $c),
            },
            'imprimer' => $request->boolean('imprimer'),
            'societe' => config('queenpark.societe'),
        ]);
    }
}
