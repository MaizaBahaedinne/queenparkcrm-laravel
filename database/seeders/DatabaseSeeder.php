<?php

namespace Database\Seeders;

use App\Models\Artiste;
use App\Models\Chanteur;
use App\Models\CompteClient;
use App\Models\PackPhoto;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Salle;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Données de démonstration pour une base vide (jamais à lancer sur la vraie base).
 *   php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Utilisateur::factory()->superAdmin()->create([
            'nom' => 'Administrateur', 'email' => 'admin@queenpark.test', 'mot_de_passe' => Hash::make('admin1234'),
        ]);
        Utilisateur::factory()->avecPermissions(['dashboard', 'salle', 'pre_reservation'])->create([
            'nom' => 'Accueil', 'email' => 'accueil@queenpark.test', 'mot_de_passe' => Hash::make('accueil1234'),
        ]);
        Utilisateur::factory()->avecPermissions('troupe')->create([
            'nom' => 'Troupe Lahmedi', 'email' => 'troupe@queenpark.test', 'mot_de_passe' => Hash::make('troupe1234'),
        ]);

        $salles = collect(['Ellila Ersi', 'Farhet el Amor', 'Soltana'])->map(fn ($nom) => Salle::create(['nom' => $nom]));

        foreach (range(1, 14) as $i) {
            $r = Reservation::factory()
                ->le(now()->addDays($i * 3)->toDateString())
                ->create(['service_id' => $salles->random()->id]);
            if ((float) $r->avance > 0) {
                Paiement::create(['id_reservation' => $r->id, 'type_service' => 'Salle', 'montant' => $r->avance, 'recu_par' => 'Accueil', 'date_paiement' => now()->subDays(rand(0, 20))]);
            }
        }

        Reservation::factory()->count(3)->preContrat()->create(['service_id' => $salles->first()->id]);

        $contrat = Reservation::factory()->le(now()->addDays(20)->toDateString())->create([
            'service_id' => $salles->first()->id, 'noms_maries' => 'Sarra & Youssef',
        ]);
        Reservation::factory()->service('limousine', $contrat)->le($contrat->date_reservation->toDateString())->create(['heure_debut' => '17:00:00', 'heure_fin' => '19:00:00', 'prix_total' => 600, 'avance' => 0, 'reste' => 600]);
        // Tarifs & artistes (troupe, prestations, photographe)
        foreach ([['Zahra Lahmedi', 300, '#ec4899'], ['Adel Ben Ali', 400, '#db2777'], ['Sonia Mbarek', 500, '#be185d']] as $i => [$nom, $prix, $couleur]) {
            Chanteur::create(['nom_chanteur' => $nom, 'prix' => $prix, 'couleur' => $couleur, 'ordre' => $i]);
        }
        foreach ([['Hamza DJ', 800, '#f59e0b'], ['Nour Chaabi', 1500, '#ea580c']] as $i => [$nom, $prix, $couleur]) {
            Artiste::create(['nom_artiste' => $nom, 'prix' => $prix, 'couleur' => $couleur, 'ordre' => $i]);
        }
        foreach ([['Pack Silver', 900, '#94a3b8'], ['Pack Gold', 1500, '#ca8a04']] as $i => [$nom, $prix, $couleur]) {
            PackPhoto::create(['nom_pack' => $nom, 'prix' => $prix, 'couleur' => $couleur, 'ordre' => $i]);
        }
        Reservation::factory()->service('troupe', $contrat)->le($contrat->date_reservation->toDateString())->create([
            'heure_debut' => '21:00:00', 'heure_fin' => '01:00:00', 'prix_total' => 2800, 'avance' => 500, 'reste' => 2300,
            'options_choisies' => json_encode(['nom_troupe' => 'Troupe Lahmedi', 'lieu_evenement' => '', 'musiciens' => '8', 'chanteurs' => ['Zahra Lahmedi']], JSON_UNESCAPED_UNICODE),
        ]);
        CompteClient::factory()->create(['id_reservation' => $contrat->id, 'identifiant' => 'sarra.youssef', 'mot_de_passe' => Hash::make('client1234')]);
    }
}
