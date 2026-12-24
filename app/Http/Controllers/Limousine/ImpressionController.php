<?php

namespace App\Http\Controllers\Limousine;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Support\TrajetLimousine;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Documents imprimables d'une limousine (ancien voir_limousine.php) :
 * le contrat de location (articles 1 à 5) et le reçu de paiement (historique cumulé).
 */
class ImpressionController extends Controller
{
    public function contrat(Request $request, Reservation $reservation)
    {
        // réservation express (dernière minute) : pas de contrat tant qu'elle n'est pas complétée
        abort_if($reservation->estExpress(), 403, 'Réservation express : complétez-la pour avoir le contrat.');

        return view('limousine.document', $this->donnees($request, $reservation) + ['document' => 'contrat']);
    }

    public function recu(Request $request, Reservation $reservation)
    {
        $d = $this->donnees($request, $reservation);
        $l = $d['l'];

        // Lignes du reçu : l'avance jamais enregistrée dans `paiements` (anciens contrats) vient en premier.
        $paiements = $l->paiements()->orderBy('date_paiement')->orderBy('id')->get();
        $lignes = collect();
        $nonTracee = round((float) $l->avance - (float) $paiements->sum('montant'), 3);
        if ($nonTracee > 0) {
            $lignes->push(['date' => $l->date_creation ?? $l->date_reservation, 'par' => $l->ajoute_par ?: 'Création', 'montant' => $nonTracee]);
        }
        foreach ($paiements as $p) {
            $lignes->push(['date' => $p->date_paiement, 'par' => $p->recu_par ?: '—', 'montant' => (float) $p->montant]);
        }
        $cumul = 0;
        $lignes = $lignes->map(function ($ligne) use (&$cumul, $l) {
            $cumul = round($cumul + $ligne['montant'], 3);

            return $ligne + ['cumul' => $cumul, 'reste' => max(0, round((float) $l->prix_total - $cumul, 3))];
        });

        return view('limousine.document', $d + ['document' => 'recu', 'lignes' => $lignes]);
    }

    /** @return array<string, mixed> */
    private function donnees(Request $request, Reservation $reservation): array
    {
        abort_unless($reservation->type_service === 'limousine', 404);
        // Espace client : le contrôleur du client a déjà vérifié que ce contrat est le sien.
        if (! $request->attributes->get('espace_client')) {
            $u = $request->user();
            abort_unless(! $u->estPartenaire() && $u->peutVoirUne(['limousine', 'salle', 'annulation', 'revenu']), 403);
        }

        $l = $reservation->load('contratSalle');
        $parent = $l->contratSalle;
        $client = collect(['nom_client', 'prenom_client', 'cin', 'date_delivrance', 'adresse', 'telephone', 'noms_maries'])
            ->mapWithKeys(fn ($k) => [$k => $l->{$k} ?: $parent?->{$k}]);
        $encaisse = max((float) $l->avance, (float) $l->paiements()->sum('montant'));

        return [
            'l' => $l,
            'trajet' => TrajetLimousine::depuis($l),
            'client' => $client,
            'nomClient' => trim($client['nom_client'].' '.$client['prenom_client']),
            'encaisse' => $encaisse,
            'reste' => max(0, round((float) $l->prix_total - $encaisse, 3)),
            'societe' => config('queenpark.societe'),
            'acces' => $this->acces($l),
            'urlEspace' => AccesEspaceClient::url(),
            'imprimer' => $request->boolean('imprimer'),
        ];
    }

    /**
     * Codes de l'espace client à imprimer sur le contrat (QR d'accès direct) : ceux du contrat de salle
     * lié quand il existe, sinon ceux du service lui-même. Rien si l'espace client est fermé.
     */
    private function acces(Reservation $r): Collection
    {
        $source = $r->contratSalle ?? $r;
        if ($source->espace_client_ferme || $r->espace_client_ferme) {
            return collect();
        }

        return app(AccesEspaceClient::class)->comptes($source);
    }
}
