<?php

namespace App\Http\Controllers\ServicesLies;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Services\ServicesLies\ServiceLieService;
use App\Services\WhatsApp\AccesEspaceClient;
use App\Support\DetailsService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Documents d'une troupe / d'un artiste / d'un photographe (anciens voir_*.php) :
 * contrat de prestation (articles 1 à 4, adaptés au service) et reçu de paiement (historique cumulé), pour les trois.
 */
class ImpressionController extends Controller
{
    public function contrat(Request $request, Reservation $reservation)
    {
        return view('services-lies.document', $this->donnees($request, $reservation) + ['document' => 'contrat']);
    }

    public function recu(Request $request, Reservation $reservation)
    {
        $d = $this->donnees($request, $reservation);
        $s = $d['s'];

        // L'avance jamais enregistrée dans `paiements` (anciens contrats) vient en premier.
        $paiements = $s->paiements()->orderBy('date_paiement')->orderBy('id')->get();
        $lignes = collect();
        $nonTracee = round((float) $s->avance - (float) $paiements->sum('montant'), 3);
        if ($nonTracee > 0) {
            $lignes->push(['date' => $s->date_creation ?? $s->date_reservation, 'par' => $s->ajoute_par ?: 'Création', 'montant' => $nonTracee]);
        }
        foreach ($paiements as $p) {
            $lignes->push(['date' => $p->date_paiement, 'par' => $p->recu_par ?: '—', 'montant' => (float) $p->montant]);
        }
        $cumul = 0;
        $lignes = $lignes->map(function ($ligne) use (&$cumul, $s) {
            $cumul = round($cumul + $ligne['montant'], 3);

            return $ligne + ['cumul' => $cumul, 'reste' => max(0, round((float) $s->prix_total - $cumul, 3))];
        });

        return view('services-lies.document', $d + ['document' => 'recu', 'lignes' => $lignes]);
    }

    /** @return array<string, mixed> */
    private function donnees(Request $request, Reservation $reservation): array
    {
        abort_unless(in_array($reservation->type_service, ServiceLieService::TYPES, true), 404);
        // Espace client : le contrôleur du client a déjà vérifié que ce contrat est le sien.
        if (! $request->attributes->get('espace_client')) {
            $u = $request->user();
            abort_unless(! $u->estPartenaire() && $u->peutVoirUne([$reservation->type_service, 'salle', 'annulation', 'revenu']), 403);
        }

        $s = $reservation->load('contratSalle.salle');
        $parent = $s->contratSalle;
        $client = collect(['nom_client', 'prenom_client', 'cin', 'date_delivrance', 'adresse', 'telephone', 'noms_maries'])
            ->mapWithKeys(fn ($k) => [$k => $s->{$k} ?: $parent?->{$k}]);
        $encaisse = max((float) $s->avance, (float) $s->paiements()->sum('montant'));

        return [
            's' => $s,
            'details' => DetailsService::depuis($s),
            'conf' => config("queenpark.services_lies.{$s->type_service}"),
            'client' => $client,
            'nomClient' => trim($client['nom_client'].' '.$client['prenom_client']),
            'typeEvenement' => $parent?->typeEvenement() ?: 'Mariage',
            'encaisse' => $encaisse,
            'reste' => max(0, round((float) $s->prix_total - $encaisse, 3)),
            'societe' => config('queenpark.societe'),
            'acces' => $this->acces($s),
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
