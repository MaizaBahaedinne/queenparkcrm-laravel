<?php

namespace App\Services\Clients;

use App\Exceptions\RegleMetier;
use App\Models\Client;
use App\Models\Reservation;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

/**
 * Remplissage du formulaire par le numéro d'identité (CIN).
 * 🔒 QA R05 : seulement pour les comptes qui créent des réservations, limité à 30 recherches
 * en 10 minutes par compte, et chaque recherche est notée dans `cin_recherches`.
 */
class RechercheCin
{
    /**
     * @return array<string, string|null>|null les champs du client, ou null si inconnu
     *
     * @throws RegleMetier trop de recherches
     */
    public function chercher(Utilisateur $par, string $cin, ?string $ip): ?array
    {
        $cin = trim($cin);
        if (! preg_match('/^[A-Za-z0-9]{4,20}$/', $cin)) {
            return null;
        }

        $fenetre = (int) config('queenpark.cin.fenetre_secondes');
        $deja = DB::table('cin_recherches')
            ->where('id_utilisateur', $par->id)
            ->where('date_recherche', '>', now()->subSeconds($fenetre))
            ->count();
        if ($deja >= (int) config('queenpark.cin.max_recherches')) {
            throw new RegleMetier('Trop de recherches. Réessayez dans quelques minutes.', 'cin');
        }

        $client = Client::where('cin', $cin)->orderByDesc('id')->first();
        $trouve = $client ? [
            'date_delivrance' => $client->date_delivrance?->toDateString(),
            'nom_client' => $client->nom, 'prenom_client' => $client->prenom,
            'telephone' => $client->telephone, 'telephone2' => $client->telephone2, 'telephone3' => null,
            'adresse' => $client->adresse, 'wilaya' => null,
        ] : null;

        // Le carnet n'a pas tout (wilaya, 3e téléphone) : le dernier contrat de ce client complète.
        $dernier = Reservation::where('cin', $cin)->orderByDesc('id')->first();
        if ($dernier) {
            $trouve = array_merge([
                'date_delivrance' => $dernier->date_delivrance?->toDateString(),
                'nom_client' => $dernier->nom_client, 'prenom_client' => $dernier->prenom_client,
                'telephone' => $dernier->telephone, 'telephone2' => $dernier->telephone2, 'telephone3' => $dernier->telephone3,
                'adresse' => $dernier->adresse, 'wilaya' => $dernier->wilaya,
            ], array_filter($trouve ?? [], fn ($v) => $v !== null));
            // Pour reconnaître le client dans la fenêtre de confirmation.
            $trouve['contrats'] = Reservation::where('cin', $cin)->count();
            $trouve['dernier_evenement'] = $dernier->date_reservation?->toDateString();
        }

        DB::table('cin_recherches')->insert([
            'id_utilisateur' => $par->id, 'utilisateur' => $par->nom, 'cin' => $cin,
            'trouve' => $trouve !== null, 'ip' => substr((string) $ip, 0, 45), 'date_recherche' => now(),
        ]);

        return $trouve;
    }
}
