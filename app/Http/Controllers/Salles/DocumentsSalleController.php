<?php

namespace App\Http\Controllers\Salles;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Utilisateur;
use App\Services\Factures\FactureService;
use App\Support\Tva;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Documents imprimables d'un contrat de salle (carte « Documents » de la fiche) :
 * reçu de paiement de la salle (ancienne fenêtre « Reçu » de voir_contrat.php), devis et facture
 * (salle + services associés non annulés ; la facture, établie sur demande, garde les lignes de son émission).
 * Le contrat de location a son propre contrôleur.
 */
class DocumentsSalleController extends Controller
{
    public const DOCUMENTS = ['recu', 'devis', 'facture'];

    public function __invoke(Request $request, Reservation $reservation, string $document)
    {
        // Espace client : le contrôleur du client a déjà vérifié que ce contrat est le sien.
        if (! $request->attributes->get('espace_client')) {
            /** @var Utilisateur $u */
            $u = $request->user();
            abort_unless(! $u->estServeur() && ! $u->estPartenaire() && $u->peutVoirUne(['salle', 'pre_reservation', 'revenu']), 403);
        }
        abort_unless($reservation->type_service === 'salle' && in_array($document, self::DOCUMENTS, true), 404);
        // Une facture n'a de sens que pour un contrat confirmé, et elle est établie sur demande (fiche du contrat).
        $facture = $document === 'facture' ? FactureService::de($reservation) : null;
        abort_if($document === 'facture' && ($reservation->estPreContrat() || ! $facture), 404, "La facture de ce contrat n'a pas encore été établie.");

        $r = $reservation->load(['salle', 'services' => fn ($q) => $q->orderBy('date_reservation')->orderBy('heure_debut')]);
        $annee = $r->date_reservation->format('Y');
        $numero = sprintf('%04d', $r->numero ?: $r->id);

        return view('salles.document', [
            'r' => $r,
            'document' => $document,
            'societe' => config('queenpark.societe'),
            'references' => [
                'recu' => 'RCP-'.sprintf('%05d', $r->numero ?: $r->id).'-'.now()->format('Ymd'),
                'devis' => "DEV-{$annee}-{$numero}",
                'facture' => $facture?->reference(),
                'contrat' => "CTR-{$annee}-{$numero}",
            ],
            'paiements' => $document === 'recu' ? $this->paiementsSalle($r) : collect(),
            'lignes' => match ($document) {
                'recu' => collect(),
                'facture' => FactureService::lignesFacture($facture),
                default => FactureService::lignes($r),
            },
            'facture' => $facture,
            'tauxTva' => $facture ? (float) $facture->taux_tva : Tva::taux(),
            'imprimer' => $request->boolean('imprimer'),
        ]);
    }

    /** Encaissements de la salle avec cumul et reste dû ; l'avance donnée à la création vient en premier. */
    private function paiementsSalle(Reservation $r): Collection
    {
        $paiements = $r->paiements()->orderBy('date_paiement')->orderBy('id')->get();
        $lignes = collect();
        $avanceCreation = round((float) $r->avance - (float) $paiements->sum('montant'), 3);
        if ($avanceCreation > 0) {
            $lignes->push(['date' => $r->date_creation ?? $r->date_reservation, 'par' => $r->ajoute_par ?: 'Création', 'nature' => 'Avance', 'montant' => $avanceCreation]);
        }
        foreach ($paiements as $p) {
            $lignes->push(['date' => $p->date_paiement, 'par' => $p->recu_par ?: '—', 'nature' => 'Paiement', 'montant' => (float) $p->montant]);
        }
        $cumul = 0;

        return $lignes->map(function ($l) use (&$cumul, $r) {
            $cumul = round($cumul + $l['montant'], 3);

            return $l + ['par_nom' => ucfirst(explode('@', (string) $l['par'])[0]), 'cumul' => $cumul, 'reste' => max(0, round((float) $r->prix_total - $cumul, 3))];
        });
    }
}
