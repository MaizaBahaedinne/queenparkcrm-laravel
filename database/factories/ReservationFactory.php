<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Salle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        $prix = fake()->numberBetween(30, 120) * 100;
        $avance = fake()->numberBetween(0, $prix / 100) * 100;

        return [
            'type_service' => 'salle',
            'service_id' => Salle::factory(),
            'date_reservation' => fake()->dateTimeBetween('+1 week', '+6 months')->format('Y-m-d'),
            'heure_debut' => '19:00:00',
            'heure_fin' => '23:30:00',
            'cin' => (string) fake()->numerify('########'),
            'nom_client' => fake()->lastName(),
            'prenom_client' => fake()->firstName(),
            'telephone' => fake()->numerify('2#######'),
            'type_evenement' => 'Mariage',
            'noms_maries' => fake()->firstName().' & '.fake()->firstName(),
            'nombre_invites' => fake()->numberBetween(80, 500),
            'prix_total' => $prix,
            'avance' => $avance,
            'reste' => $prix - $avance,
            'type_contrat' => 'contrat',
            'statut' => 'valide',
        ];
    }

    public function preContrat(?string $dateLimite = null): static
    {
        return $this->state(['type_contrat' => 'pre_contrat', 'date_limite' => $dateLimite ?? now()->addDays(3)->toDateString()]);
    }

    public function annulee(): static
    {
        return $this->state(['statut' => 'annule']);
    }

    public function le(string $date): static
    {
        return $this->state(['date_reservation' => $date]);
    }

    public function service(string $type, ?Reservation $contratSalle = null): static
    {
        return $this->state([
            'type_service' => $type,
            'service_id' => null,
            'id_contrat_salle' => $contratSalle?->id,
        ]);
    }
}
