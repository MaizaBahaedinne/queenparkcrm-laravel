<?php

namespace Database\Factories;

use App\Models\CompteClient;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<CompteClient> */
class CompteClientFactory extends Factory
{
    protected $model = CompteClient::class;

    public function definition(): array
    {
        return [
            'id_reservation' => Reservation::factory(),
            'identifiant' => 'qp'.fake()->unique()->numerify('#####'),
            'mot_de_passe' => Hash::make('provisoire-1'),
            'doit_changer' => false,
            'actif' => true,
            'tentatives' => 0,
            'bloque_jusqu' => null,
            'derniere_connexion' => null,
        ];
    }

    public function provisoire(): static
    {
        return $this->state(['doit_changer' => true]);
    }
}
