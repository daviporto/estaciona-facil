<?php

namespace Tests\Feature;

use App\Models\SessaoEstacionamento;
use App\Services\CarteiraService;
use Tests\TestCase;

class AdminTest extends TestCase
{
    public function test_motorista_nao_acessa_area_administrativa(): void
    {
        $user = $this->criarUsuario();
        $this->autenticar($user);

        $this->getJson('/api/admin/areas')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'NAO_AUTORIZADO');
    }

    public function test_admin_lista_cria_atualiza_e_exclui_areas(): void
    {
        $admin = $this->criarUsuario(['role' => 'admin']);
        $this->criarArea(['codigo' => 'BH-TST-0100']);
        $this->criarArea(['codigo' => 'BH-TST-0101', 'ativo' => false]);
        $this->autenticar($admin);

        $this->getJson('/api/admin/areas')
            ->assertOk()
            ->assertJsonCount(2);

        $payload = $this->payloadArea('BH-TST-0102');

        $response = $this->postJson('/api/admin/areas', $payload)->assertCreated();
        $id = $response->json('id');

        $this->patchJson("/api/admin/areas/{$id}", ['preco_periodo_centavos' => 700])
            ->assertOk()
            ->assertJsonPath('preco_periodo_centavos', 700);

        $this->deleteJson("/api/admin/areas/{$id}")->assertOk();

        $this->assertDatabaseMissing('areas_estacionamento', ['id' => $id]);
    }

    public function test_admin_rejeita_horario_invalido_e_duracao_incompativel(): void
    {
        $admin = $this->criarUsuario(['role' => 'admin']);
        $this->autenticar($admin);

        $invalido = $this->payloadArea('BH-TST-0103');
        $invalido['abre_as'] = '18:00';
        $invalido['fecha_as'] = '08:00';

        $this->postJson('/api/admin/areas', $invalido)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('fecha_as');

        $incompativel = $this->payloadArea('BH-TST-0104');
        $incompativel['minutos_por_periodo'] = 60;
        $incompativel['duracao_maxima_minutos'] = 130;

        $this->postJson('/api/admin/areas', $incompativel)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duracao_maxima_minutos');
    }

    public function test_nao_exclui_area_com_sessoes(): void
    {
        $admin = $this->criarUsuario(['role' => 'admin']);
        $area = $this->criarArea();
        $user = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($user);

        SessaoEstacionamento::factory()->create([
            'user_id' => $user->id,
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ]);

        $this->autenticar($admin);

        $this->deleteJson("/api/admin/areas/{$area->id}")
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'AREA_COM_SESSOES');
    }

    public function test_admin_lista_sessoes_e_transacoes_com_filtros(): void
    {
        $admin = $this->criarUsuario(['role' => 'admin']);
        $user = $this->criarUsuario();
        $veiculo = $this->criarVeiculo($user);
        $area = $this->criarArea();

        SessaoEstacionamento::factory()->create([
            'user_id' => $user->id,
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ]);

        app(CarteiraService::class)->creditar($user, 3000, 'pix');

        $this->autenticar($admin);

        $this->getJson("/api/admin/sessoes?status=ativa&user_id={$user->id}")
            ->assertOk()
            ->assertJsonPath('data.0.user_id', $user->id);

        $this->getJson("/api/admin/transacoes?tipo=recarga&user_id={$user->id}")
            ->assertOk()
            ->assertJsonPath('data.0.carteira.user_id', $user->id)
            ->assertJsonPath('data.0.valor_centavos', 3000);
    }

    private function payloadArea(string $codigo): array
    {
        return [
            'codigo' => $codigo,
            'nome' => 'Rua de Teste',
            'bairro' => 'Savassi',
            'logradouro' => 'Rua de Teste, 100',
            'latitude' => -19.937,
            'longitude' => -43.933,
            'vagas_totais' => 30,
            'minutos_por_periodo' => 60,
            'duracao_maxima_minutos' => 120,
            'preco_periodo_centavos' => 500,
            'abre_as' => '08:00',
            'fecha_as' => '18:00',
            'ativo' => true,
        ];
    }
}
