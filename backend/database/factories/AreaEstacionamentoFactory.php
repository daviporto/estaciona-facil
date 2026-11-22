<?php

namespace Database\Factories;

use App\Models\AreaEstacionamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AreaEstacionamento>
 */
class AreaEstacionamentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => 'BH-TST-'.fake()->unique()->numerify('####'),
            'nome' => 'Rua '.fake()->streetName(),
            'bairro' => fake()->randomElement(['Savassi', 'Funcionários', 'Lourdes', 'Centro']),
            'logradouro' => 'Rua '.fake()->streetName(),
            'latitude' => fake()->latitude(-19.98, -19.88),
            'longitude' => fake()->longitude(-43.98, -43.88),
            'vagas_totais' => 40,
            'minutos_por_periodo' => 60,
            'duracao_maxima_minutos' => 120,
            'preco_periodo_centavos' => 500,
            'abre_as' => '08:00',
            'fecha_as' => '18:00',
            'ativo' => true,
        ];
    }

    public function cincoHoras(): static
    {
        return $this->state(fn (array $attributes) => [
            'duracao_maxima_minutos' => 300,
        ]);
    }

    public function inativa(): static
    {
        return $this->state(fn (array $attributes) => [
            'ativo' => false,
        ]);
    }
}
