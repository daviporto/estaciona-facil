<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Veiculo>
 */
class VeiculoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'placa' => strtoupper(fake()->unique()->bothify('???####')),
            'marca' => fake()->randomElement(['Fiat', 'Volkswagen', 'Chevrolet', 'Toyota', 'Honda']),
            'modelo' => fake()->randomElement(['Argo', 'Gol', 'Onix', 'Corolla', 'Civic']),
            'cor' => fake()->randomElement(['Branco', 'Preto', 'Prata', 'Vermelho', 'Azul']),
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => [
            'ativo' => false,
        ]);
    }
}
