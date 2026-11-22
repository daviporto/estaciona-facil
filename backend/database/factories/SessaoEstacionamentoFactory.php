<?php

namespace Database\Factories;

use App\Enums\StatusSessao;
use App\Models\AreaEstacionamento;
use App\Models\SessaoEstacionamento;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SessaoEstacionamento>
 */
class SessaoEstacionamentoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'veiculo_id' => Veiculo::factory(),
            'area_id' => AreaEstacionamento::factory(),
            'status' => StatusSessao::Ativa,
            'placa_snapshot' => strtoupper(fake()->bothify('???####')),
            'referencia_externa' => 'MOCK-TST-'.fake()->unique()->numerify('######'),
            'iniciada_em' => now(),
            'expira_em' => now()->addHour(),
            'encerrada_em' => null,
            'renovacao_automatica' => true,
            'renovacoes' => 0,
            'valor_total_centavos' => 500,
            'aviso_expiracao_enviado_em' => null,
            'ultima_renovacao_em' => null,
        ];
    }

    public function expirada(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusSessao::Expirada,
            'iniciada_em' => now()->subHours(2),
            'expira_em' => now()->subHour(),
            'encerrada_em' => now()->subHour(),
        ]);
    }

    public function encerrada(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusSessao::Encerrada,
            'iniciada_em' => now()->subHours(2),
            'expira_em' => now()->subHour(),
            'encerrada_em' => now()->subMinutes(30),
        ]);
    }
}
