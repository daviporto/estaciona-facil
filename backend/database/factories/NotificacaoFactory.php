<?php

namespace Database\Factories;

use App\Models\Notificacao;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notificacao>
 */
class NotificacaoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sessao_id' => null,
            'tipo' => 'sessao_expirada',
            'titulo' => 'Sessão expirada',
            'mensagem' => 'Sua sessão de estacionamento expirou.',
            'dados' => [],
            'lida_em' => null,
        ];
    }
}
