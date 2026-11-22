<?php

namespace Tests\Feature;

use App\Models\AreaEstacionamento;
use App\Models\SessaoEstacionamento;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SessaoTest extends TestCase
{
    public function test_inicia_sessao_debitando_a_carteira_e_criando_evento(): void
    {
        [$user, $veiculo, $area] = $this->cenario();

        $response = $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
            'minutos' => 60,
        ])->assertCreated();

        $response->assertJsonPath('status', 'ativa')
            ->assertJsonPath('renovacao_automatica', true)
            ->assertJsonPath('area.id', $area->id)
            ->assertJsonPath('valor_total_centavos', 500);

        $this->assertStringStartsWith('MOCK-'.$area->codigo, $response->json('referencia_externa'));
        $this->assertSame(4500, $user->carteira->refresh()->saldo_centavos);
        $this->assertDatabaseHas('transacoes_carteira', [
            'carteira_id' => $user->carteira->id,
            'tipo' => 'debito',
            'valor_centavos' => -500,
        ]);
        $this->assertDatabaseHas('eventos_sessao', [
            'sessao_id' => $response->json('id'),
            'tipo' => 'ativacao',
        ]);
    }

    public function test_permite_desativar_a_renovacao_automatica_no_inicio(): void
    {
        [$user, $veiculo, $area] = $this->cenario();

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
            'renovacao_automatica' => false,
        ])->assertCreated()->assertJsonPath('renovacao_automatica', false);
    }

    public function test_rejeita_segunda_sessao_ativa_para_o_mesmo_veiculo(): void
    {
        [$user, $veiculo, $area] = $this->cenario();

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertCreated();

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'SESSAO_ATIVA_EXISTENTE');

        $this->assertDatabaseCount('sessoes_estacionamento', 1);
    }

    public function test_rejeita_sessao_sem_saldo_e_nao_cria_nada(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100);

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'SALDO_INSUFICIENTE');

        $this->assertDatabaseCount('sessoes_estacionamento', 0);
        $this->assertSame(100, $user->carteira->refresh()->saldo_centavos);
        $this->assertDatabaseCount('transacoes_carteira', 0);
    }

    public function test_rejeita_veiculo_de_outro_usuario(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $outro = $this->criarUsuario();
        $veiculoAlheio = $this->criarVeiculo($outro, ['placa' => 'XYZ9Z99']);

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculoAlheio->id,
            'area_id' => $area->id,
        ])->assertNotFound();
    }

    public function test_rejeita_veiculo_inativo(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $veiculo->update(['ativo' => false]);

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'VEICULO_INATIVO');
    }

    public function test_rejeita_area_inativa(): void
    {
        [$user, $veiculo, $area] = $this->cenario(5000, ['ativo' => false]);

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'AREA_INATIVA');
    }

    public function test_rejeita_inicio_fora_do_horario(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $this->congelar('2026-11-23 07:30:00');

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'FORA_DO_HORARIO');
    }

    public function test_rejeita_inicio_que_ultrapassa_o_fechamento(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $this->congelar('2026-11-23 17:30:00');

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'FORA_DO_HORARIO');
    }

    public function test_rejeita_minutos_invalidos(): void
    {
        [$user, $veiculo, $area] = $this->cenario();

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
            'minutos' => 30,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'MINUTOS_INVALIDOS');

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
            'minutos' => 180,
        ])->assertUnprocessable()->assertJsonPath('codigo', 'LIMITE_PERMANENCIA');
    }

    public function test_falha_do_rotativo_nao_move_dinheiro(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        config(['rotativo.mock.falhar_ativacao' => true]);

        $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertStatus(502)->assertJsonPath('codigo', 'ROTATIVO_INDISPONIVEL');

        $this->assertDatabaseCount('sessoes_estacionamento', 0);
        $this->assertSame(5000, $user->carteira->refresh()->saldo_centavos);
    }

    public function test_consulta_sessao_atual_listagem_e_detalhe(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);

        $this->getJson('/api/sessoes/atual')
            ->assertOk()
            ->assertJsonPath('sessao.id', $sessao->id);

        $this->getJson('/api/sessoes?status=ativa')
            ->assertOk()
            ->assertJsonPath('data.0.id', $sessao->id);

        $this->getJson("/api/sessoes/{$sessao->id}")
            ->assertOk()
            ->assertJsonPath('id', $sessao->id)
            ->assertJsonCount(1, 'eventos');
    }

    public function test_nao_acessa_sessao_de_outro_usuario(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);

        $intruso = $this->criarUsuario();
        $this->autenticar($intruso);

        $this->getJson("/api/sessoes/{$sessao->id}")->assertNotFound();
        $this->postJson("/api/sessoes/{$sessao->id}/renovar")->assertNotFound();
        $this->postJson("/api/sessoes/{$sessao->id}/encerrar")->assertNotFound();
    }

    public function test_renova_manualmente_um_periodo(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);

        $this->congelar('2026-11-23 09:10:00');

        $response = $this->postJson("/api/sessoes/{$sessao->id}/renovar")->assertOk();

        $this->assertSame('11:00', $this->horaLocal($response->json('expira_em')));
        $this->assertSame(1, $response->json('renovacoes'));
        $this->assertSame(1000, $response->json('valor_total_centavos'));
        $this->assertSame(4000, $user->carteira->refresh()->saldo_centavos);
    }

    public function test_renovacao_manual_respeita_o_limite_de_permanencia(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);

        $this->congelar('2026-11-23 09:10:00');
        $this->postJson("/api/sessoes/{$sessao->id}/renovar")->assertOk();

        $this->congelar('2026-11-23 09:20:00');
        $this->postJson("/api/sessoes/{$sessao->id}/renovar")
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'LIMITE_PERMANENCIA');
    }

    public function test_nao_renova_sessao_expirada(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);

        $this->congelar('2026-11-23 10:01:00');

        $this->postJson("/api/sessoes/{$sessao->id}/renovar")
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'SESSAO_NAO_ATIVA');
    }

    public function test_altera_renovacao_automatica_e_encerra(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);

        $this->patchJson("/api/sessoes/{$sessao->id}", ['renovacao_automatica' => false])
            ->assertOk()
            ->assertJsonPath('renovacao_automatica', false);

        $this->patchJson("/api/sessoes/{$sessao->id}", ['renovacao_automatica' => true])
            ->assertOk()
            ->assertJsonPath('renovacao_automatica', true);

        $this->postJson("/api/sessoes/{$sessao->id}/encerrar")
            ->assertOk()
            ->assertJsonPath('status', 'encerrada')
            ->assertJsonPath('renovacao_automatica', false);

        $this->assertSame(4500, $user->carteira->refresh()->saldo_centavos);
        $this->assertDatabaseHas('eventos_sessao', [
            'sessao_id' => $sessao->id,
            'tipo' => 'encerramento',
        ]);
    }

    public function test_encerramento_com_falha_externa_mantem_sessao_ativa_sem_renovacao_automatica(): void
    {
        [$user, $veiculo, $area] = $this->cenario();
        $sessao = $this->iniciar($veiculo, $area);
        config(['rotativo.mock.falhar_encerramento' => true]);

        $this->postJson("/api/sessoes/{$sessao->id}/encerrar")
            ->assertStatus(502)
            ->assertJsonPath('codigo', 'ROTATIVO_INDISPONIVEL');

        $sessao->refresh();
        $this->assertSame('ativa', $sessao->status->value);
        $this->assertFalse($sessao->renovacao_automatica);

        config(['rotativo.mock.falhar_encerramento' => false]);

        $this->postJson("/api/sessoes/{$sessao->id}/encerrar")
            ->assertOk()
            ->assertJsonPath('status', 'encerrada');
    }

    public function test_inicia_com_o_periodo_maximo(): void
    {
        [$user, $veiculo, $area] = $this->cenario();

        $response = $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
            'minutos' => 120,
        ])->assertCreated();

        $this->assertSame('11:00', $this->horaLocal($response->json('expira_em')));
        $this->assertSame(1000, $response->json('valor_total_centavos'));
    }

    /**
     * @return array{0: User, 1: Veiculo, 2: AreaEstacionamento}
     */
    private function cenario(int $saldo = 5000, array $atributosArea = []): array
    {
        $this->congelar();
        $user = $this->criarUsuario([], $saldo);
        $veiculo = $this->criarVeiculo($user);
        $area = $this->criarArea($atributosArea);
        $this->autenticar($user);

        return [$user, $veiculo, $area];
    }

    private function iniciar(Veiculo $veiculo, AreaEstacionamento $area): SessaoEstacionamento
    {
        $id = $this->postJson('/api/sessoes', [
            'veiculo_id' => $veiculo->id,
            'area_id' => $area->id,
        ])->assertCreated()->json('id');

        return SessaoEstacionamento::findOrFail($id);
    }

    private function horaLocal(string $iso): string
    {
        return Carbon::parse($iso)->setTimezone(config('app.timezone'))->format('H:i');
    }
}
