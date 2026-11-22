<?php

namespace Tests\Feature;

use App\Models\SessaoEstacionamento;
use Tests\TestCase;

class VeiculoTest extends TestCase
{
    public function test_lista_apenas_os_veiculos_do_usuario(): void
    {
        $user = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($user);
        $outro = $this->criarUsuario();
        $this->criarVeiculo($outro, ['placa' => 'XYZ9Z99']);

        $this->autenticar($user);

        $this->getJson('/api/veiculos')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $veiculo->id);
    }

    public function test_cria_veiculo_normalizando_a_placa(): void
    {
        $user = $this->criarUsuario();
        $this->autenticar($user);

        $this->postJson('/api/veiculos', [
            'placa' => 'abc-1d23',
            'marca' => 'Fiat',
            'modelo' => 'Argo',
            'cor' => 'Branco',
        ])->assertCreated()->assertJsonPath('placa', 'ABC1D23');

        $this->assertDatabaseHas('veiculos', [
            'user_id' => $user->id,
            'placa' => 'ABC1D23',
        ]);
    }

    public function test_rejeita_placa_invalida_e_duplicada(): void
    {
        $user = $this->criarUsuario();
        $this->criarVeiculo($user, ['placa' => 'ABC1D23']);
        $this->autenticar($user);

        $this->postJson('/api/veiculos', [
            'placa' => 'AB1234',
            'marca' => 'Fiat',
            'modelo' => 'Argo',
        ])->assertUnprocessable()->assertJsonValidationErrors('placa');

        $this->postJson('/api/veiculos', [
            'placa' => 'ABC-1D23',
            'marca' => 'Fiat',
            'modelo' => 'Argo',
        ])->assertUnprocessable()->assertJsonValidationErrors('placa');
    }

    public function test_nao_acessa_veiculo_de_outro_usuario(): void
    {
        $dono = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($dono);

        $intruso = $this->criarUsuario();
        $this->autenticar($intruso);

        $this->getJson("/api/veiculos/{$veiculo->id}")->assertNotFound();
        $this->patchJson("/api/veiculos/{$veiculo->id}", ['cor' => 'Preto'])->assertNotFound();
        $this->deleteJson("/api/veiculos/{$veiculo->id}")->assertNotFound();
    }

    public function test_atualiza_o_proprio_veiculo(): void
    {
        $user = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($user);
        $this->autenticar($user);

        $this->patchJson("/api/veiculos/{$veiculo->id}", [
            'placa' => 'DEF5G67',
            'cor' => 'Preto',
            'ativo' => false,
        ])->assertOk()
            ->assertJsonPath('placa', 'DEF5G67')
            ->assertJsonPath('cor', 'Preto')
            ->assertJsonPath('ativo', false);
    }

    public function test_nao_exclui_veiculo_com_sessoes(): void
    {
        $user = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($user);
        $area = $this->criarArea();

        SessaoEstacionamento::factory()->create([
            'user_id' => $user->id,
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
            'placa_snapshot' => $veiculo->placa,
        ]);

        $this->autenticar($user);

        $this->deleteJson("/api/veiculos/{$veiculo->id}")
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VEICULO_COM_SESSOES');
    }

    public function test_exclui_veiculo_sem_sessoes(): void
    {
        $user = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($user);
        $this->autenticar($user);

        $this->deleteJson("/api/veiculos/{$veiculo->id}")->assertOk();

        $this->assertDatabaseMissing('veiculos', ['id' => $veiculo->id]);
    }
}
