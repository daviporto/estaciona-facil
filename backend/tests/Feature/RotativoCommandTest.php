<?php

namespace Tests\Feature;

use App\Models\AreaEstacionamento;
use App\Models\Notificacao;
use App\Models\SessaoEstacionamento;
use App\Models\User;
use App\Models\Veiculo;
use App\Services\SessaoEstacionamentoService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RotativoCommandTest extends TestCase
{
    public function test_renova_um_periodo_dez_minutos_antes_do_vencimento(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000);
        $sessao = $this->iniciar($user, $veiculo, $area);

        $this->congelar('2026-11-23 09:49:00');
        $this->artisan('rotativo:processar')->assertSuccessful();
        $this->assertSame(0, $sessao->refresh()->renovacoes);

        $this->congelar('2026-11-23 09:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(1, $sessao->renovacoes);
        $this->assertSame('11:00', $this->horaLocal($sessao->expira_em));
        $this->assertSame(99000, $user->carteira->refresh()->saldo_centavos);
        $this->assertDatabaseHas('notificacoes', [
            'user_id' => $user->id,
            'sessao_id' => $sessao->id,
            'tipo' => 'renovacao_sucesso',
        ]);
    }

    public function test_nao_renova_duas_vezes_na_mesma_janela(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000);
        $sessao = $this->iniciar($user, $veiculo, $area);

        $this->congelar('2026-11-23 09:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(1, $sessao->renovacoes);
        $this->assertSame(99000, $user->carteira->refresh()->saldo_centavos);
    }

    public function test_area_de_duas_horas_renova_uma_vez_e_para_no_limite(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000, ['duracao_maxima_minutos' => 120]);
        $sessao = $this->iniciar($user, $veiculo, $area);

        $this->congelar('2026-11-23 09:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(1, $sessao->renovacoes);
        $this->assertSame('11:00', $this->horaLocal($sessao->expira_em));

        $this->congelar('2026-11-23 10:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(1, $sessao->renovacoes);
        $this->assertTrue($sessao->renovacao_automatica);
        $this->assertSame('11:00', $this->horaLocal($sessao->expira_em));

        $this->congelar('2026-11-23 11:01:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $this->assertSame('expirada', $sessao->refresh()->status->value);
    }

    public function test_area_de_cinco_horas_renova_quatro_periodos_e_para_no_limite(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000, ['duracao_maxima_minutos' => 300]);
        $sessao = $this->iniciar($user, $veiculo, $area);

        foreach (['09:50', '10:50', '11:50', '12:50'] as $hora) {
            $this->congelar("2026-11-23 {$hora}:00");
            $this->artisan('rotativo:processar')->assertSuccessful();
        }

        $sessao->refresh();
        $this->assertSame(4, $sessao->renovacoes);
        $this->assertSame('14:00', $this->horaLocal($sessao->expira_em));
        $this->assertSame(97500, $user->carteira->refresh()->saldo_centavos);

        $this->congelar('2026-11-23 13:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(4, $sessao->renovacoes);
        $this->assertTrue($sessao->renovacao_automatica);
        $this->assertSame('14:00', $this->horaLocal($sessao->expira_em));

        $this->congelar('2026-11-23 14:01:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $this->assertSame('expirada', $sessao->refresh()->status->value);
        $this->assertDatabaseHas('notificacoes', [
            'sessao_id' => $sessao->id,
            'tipo' => 'sessao_expirada',
        ]);
    }

    public function test_sem_saldo_pausa_a_renovacao_e_notifica(): void
    {
        [$user, $veiculo, $area] = $this->cenario(500);
        $sessao = $this->iniciar($user, $veiculo, $area);

        $this->congelar('2026-11-23 09:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(0, $sessao->renovacoes);
        $this->assertFalse($sessao->renovacao_automatica);
        $this->assertSame('10:00', $this->horaLocal($sessao->expira_em));
        $this->assertSame(0, $user->carteira->refresh()->saldo_centavos);
        $this->assertDatabaseHas('notificacoes', [
            'sessao_id' => $sessao->id,
            'tipo' => 'renovacao_falha_saldo',
        ]);
    }

    public function test_falha_externa_mantem_renovacao_ativa_e_notifica_uma_vez(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000);
        $sessao = $this->iniciar($user, $veiculo, $area);
        config(['rotativo.mock.falhar_renovacao' => true]);

        $this->congelar('2026-11-23 09:50:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertTrue($sessao->renovacao_automatica);
        $this->assertSame(0, $sessao->renovacoes);
        $this->assertSame(1, Notificacao::where('sessao_id', $sessao->id)
            ->where('tipo', 'renovacao_falha_externa')
            ->count());

        $this->congelar('2026-11-23 09:51:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $this->assertSame(1, Notificacao::where('sessao_id', $sessao->id)
            ->where('tipo', 'renovacao_falha_externa')
            ->count());

        config(['rotativo.mock.falhar_renovacao' => false]);
        $this->congelar('2026-11-23 09:52:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $sessao->refresh();
        $this->assertSame(1, $sessao->renovacoes);
        $this->assertSame('11:00', $this->horaLocal($sessao->expira_em));
    }

    public function test_avisa_uma_vez_sessao_sem_renovacao_automatica(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000);
        $sessao = $this->iniciar($user, $veiculo, $area, automatica: false);

        $this->congelar('2026-11-23 09:46:00');
        $this->artisan('rotativo:processar')->assertSuccessful();
        $this->artisan('rotativo:processar')->assertSuccessful();

        $this->assertSame(1, Notificacao::where('sessao_id', $sessao->id)
            ->where('tipo', 'sessao_a_expirar')
            ->count());
        $this->assertNotNull($sessao->refresh()->aviso_expiracao_enviado_em);
    }

    public function test_marca_como_expirada_sessao_vencida(): void
    {
        [$user, $veiculo, $area] = $this->cenario(100000);
        $sessao = $this->iniciar($user, $veiculo, $area, automatica: false);

        $this->congelar('2026-11-23 10:01:00');
        $this->artisan('rotativo:processar')->assertSuccessful();

        $this->assertSame('expirada', $sessao->refresh()->status->value);
        $this->assertDatabaseHas('eventos_sessao', [
            'sessao_id' => $sessao->id,
            'tipo' => 'expiracao',
        ]);
    }

    /**
     * @return array{0: User, 1: Veiculo, 2: AreaEstacionamento}
     */
    private function cenario(int $saldo, array $atributosArea = []): array
    {
        $this->congelar();
        $user = $this->criarUsuario([], $saldo);
        $veiculo = $this->criarVeiculo($user);
        $area = $this->criarArea($atributosArea);

        return [$user, $veiculo, $area];
    }

    private function iniciar(
        User $user,
        Veiculo $veiculo,
        AreaEstacionamento $area,
        bool $automatica = true,
    ): SessaoEstacionamento {
        return app(SessaoEstacionamentoService::class)->iniciar(
            $user,
            $veiculo,
            $area,
            60,
            $automatica,
        );
    }

    private function horaLocal(Carbon $data): string
    {
        return $data->copy()->setTimezone(config('app.timezone'))->format('H:i');
    }
}
