<?php

namespace Tests\Unit;

use App\Services\Rotativo\DTO\AtivacaoRotativo;
use App\Services\Rotativo\MockRotativoBhApi;
use App\Services\Rotativo\RotativoIndisponivelException;
use Tests\TestCase;

class MockRotativoBhApiTest extends TestCase
{
    public function test_ativa_e_gera_referencia_do_mock(): void
    {
        $ticket = (new MockRotativoBhApi)->ativar(new AtivacaoRotativo('ABC1D23', 'BH-SAV-001', 60));

        $this->assertStringStartsWith('MOCK-BH-SAV-001-', $ticket->referencia);
        $this->assertSame('ativo', $ticket->status);
    }

    public function test_renova_mantendo_a_referencia(): void
    {
        $ticket = (new MockRotativoBhApi)->renovar('MOCK-REF-1', 60);

        $this->assertSame('MOCK-REF-1', $ticket->referencia);
    }

    public function test_encerra_sem_erro(): void
    {
        (new MockRotativoBhApi)->encerrar('MOCK-REF-1');

        $this->addToAssertionCount(1);
    }

    public function test_respeita_as_flags_de_falha(): void
    {
        config(['rotativo.mock.falhar_ativacao' => true]);
        $this->assertFalha(fn () => (new MockRotativoBhApi)->ativar(
            new AtivacaoRotativo('ABC1D23', 'BH-SAV-001', 60),
        ));

        config(['rotativo.mock.falhar_renovacao' => true]);
        $this->assertFalha(fn () => (new MockRotativoBhApi)->renovar('MOCK-REF-1', 60));

        config(['rotativo.mock.falhar_encerramento' => true]);
        $this->assertFalha(fn () => (new MockRotativoBhApi)->encerrar('MOCK-REF-1'));
    }

    private function assertFalha(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Esperava RotativoIndisponivelException.');
        } catch (RotativoIndisponivelException) {
            $this->addToAssertionCount(1);
        }
    }
}
