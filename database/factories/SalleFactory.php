<?php

namespace Database\Factories;

use App\Models\Salle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Salle> */
class SalleFactory extends Factory
{
    protected $model = Salle::class;

    public function definition(): array
    {
        return ['nom' => fake()->randomElement(['Ellila Ersi', 'Farhet el Amor', 'Soltana']), 'active' => true];
    }
}
