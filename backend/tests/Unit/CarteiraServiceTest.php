<?php

namespace Tests\Unit;

use App\Enums\TipoTransacao;
use App\Exceptions\RegraDeNegocioException;
use App\Models\User;
use App\Services\CarteiraService;
use Tests\TestCase;

class CarteiraServiceTest extends TestCase
{
    public function test_credita_e_registra_a_transacao(): void
    {
        $user = User::factory()->create();
        $service = new CarteiraService;

        $resultado = $service->creditar($user, 5000, 'pix');

        $this->assertFalse($resultado['reutilizada']);
        $this->assertSame(5000, $resultado['carteira']->saldo_centavos);
        $this->assertSame(5000, $resultado['transacao']->valor_centavos);
        $this->assertSame(5000, $resultado['transacao']->saldo_apos_centavos);
        $this->assertSame(TipoTransacao::Recarga, $resultado['transacao']->tipo);
    }

    public function test_recarga_idempotente_nao_credita_duas_vezes(): void
    {
        $user = User::factory()->create();
        $service = new CarteiraService;

        $primeira = $service->creditar($user, 5000, 'pix', 'chave-1');
        $segunda = $service->creditar($user, 5000, 'pix', 'chave-1');

        $this->assertFalse($primeira['reutilizada']);
        $this->assertTrue($segunda['reutilizada']);
        $this->assertSame(5000, $segunda['carteira']->saldo_centavos);
        $this->assertSame($primeira['transacao']->id, $segunda['transacao']->id);
    }

    public function test_debita_e_mantem_o_saldo(): void
    {
        $user = User::factory()->create();
        $service = new CarteiraService;
        $service->creditar($user, 5000, 'pix');

        $transacao = $service->debitar($user, 2000, 'Rotativo');

        $this->assertSame(-2000, $transacao->valor_centavos);
        $this->assertSame(3000, $transacao->saldo_apos_centavos);
        $this->assertSame(3000, $service->paraUsuario($user)->saldo_centavos);
    }

    public function test_rejeita_debito_sem_saldo(): void
    {
        $user = User::factory()->create();
        $service = new CarteiraService;
        $service->creditar($user, 1000, 'pix');

        try {
            $service->debitar($user, 2000, 'Rotativo');
            $this->fail('Esperava saldo insuficiente.');
        } catch (RegraDeNegocioException $e) {
            $this->assertSame('SALDO_INSUFICIENTE', $e->codigo);
        }

        $this->assertSame(1000, $service->paraUsuario($user)->saldo_centavos);
    }

    public function test_o_ledger_fecha_com_o_saldo(): void
    {
        $user = User::factory()->create();
        $service = new CarteiraService;
        $service->creditar($user, 5000, 'pix');
        $service->debitar($user, 500, 'Rotativo');
        $service->debitar($user, 500, 'Rotativo');

        $carteira = $service->paraUsuario($user);
        $soma = $carteira->transacoes()->sum('valor_centavos');

        $this->assertSame($carteira->saldo_centavos, $soma);
    }
}
