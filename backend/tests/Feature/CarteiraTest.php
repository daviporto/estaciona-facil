<?php

namespace Tests\Feature;

use Tests\TestCase;

class CarteiraTest extends TestCase
{
    public function test_mostra_saldo_e_ultimas_transacoes(): void
    {
        $user = $this->criarUsuario([], 5000);
        $this->autenticar($user);

        $this->getJson('/api/carteira')
            ->assertOk()
            ->assertJsonPath('saldo_centavos', 5000)
            ->assertJsonCount(0, 'transacoes');
    }

    public function test_recarga_simulada_credita_e_e_idempotente(): void
    {
        $user = $this->criarUsuario([], 0);
        $this->autenticar($user);

        $this->postJson('/api/carteira/recargas', [
            'valor_centavos' => 2500,
            'metodo' => 'pix',
            'chave_idempotencia' => 'recarga-1',
        ])->assertCreated()
            ->assertJsonPath('carteira.saldo_centavos', 2500)
            ->assertJsonPath('reutilizada', false)
            ->assertJsonPath('transacao.valor_centavos', 2500);

        $this->postJson('/api/carteira/recargas', [
            'valor_centavos' => 2500,
            'metodo' => 'pix',
            'chave_idempotencia' => 'recarga-1',
        ])->assertOk()
            ->assertJsonPath('carteira.saldo_centavos', 2500)
            ->assertJsonPath('reutilizada', true);

        $this->assertDatabaseHas('carteiras', [
            'user_id' => $user->id,
            'saldo_centavos' => 2500,
        ]);
    }

    public function test_valida_limites_da_recarga(): void
    {
        $user = $this->criarUsuario([], 0);
        $this->autenticar($user);

        $this->postJson('/api/carteira/recargas', [
            'valor_centavos' => 100,
            'metodo' => 'pix',
        ])->assertUnprocessable()->assertJsonValidationErrors('valor_centavos');

        $this->postJson('/api/carteira/recargas', [
            'valor_centavos' => 2000,
            'metodo' => 'dinheiro',
        ])->assertUnprocessable()->assertJsonValidationErrors('metodo');
    }

    public function test_lista_transacoes_paginadas(): void
    {
        $user = $this->criarUsuario([], 5000);
        $this->autenticar($user);

        $this->getJson('/api/carteira/transacoes?per_page=10')
            ->assertOk()
            ->assertJsonStructure(['data', 'current_page', 'per_page', 'total']);
    }
}
