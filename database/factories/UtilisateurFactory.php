<?php

namespace Database\Factories;

use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<Utilisateur> */
class UtilisateurFactory extends Factory
{
    protected $model = Utilisateur::class;

    protected static ?string $motDePasse = null;

    public function definition(): array
    {
        return [
            'nom' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'mot_de_passe' => static::$motDePasse ??= Hash::make('secret-123'),
            'role' => 'admin',
            'autorisations' => 'dashboard,salle',
            'permissions' => null,
            'webauthn_id' => null,
            'remember_token' => null,
            'photo' => null,
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(['role' => 'super_admin', 'autorisations' => null]);
    }

    /** @param list<string>|string $permissions */
    public function avecPermissions(array|string $permissions): static
    {
        return $this->state(['autorisations' => implode(',', (array) $permissions)]);
    }

    public function serveur(): static
    {
        return $this->state(['role' => 'serveur', 'autorisations' => null]);
    }
}
