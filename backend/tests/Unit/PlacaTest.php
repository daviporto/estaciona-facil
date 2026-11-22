<?php

namespace Tests\Unit;

use App\Support\Placa;
use PHPUnit\Framework\TestCase;

class PlacaTest extends TestCase
{
    public function test_normaliza_para_maiusculas_sem_separadores(): void
    {
        $this->assertSame('ABC1D23', Placa::normalizar('abc-1d23'));
        $this->assertSame('ABC1234', Placa::normalizar(' ABC 1234 '));
    }

    public function test_aceita_formatos_antigo_e_mercosul(): void
    {
        $this->assertTrue(Placa::valida('ABC1234'));
        $this->assertTrue(Placa::valida('abc1d23'));
    }

    public function test_rejeita_placas_invalidas(): void
    {
        $this->assertFalse(Placa::valida('AB1234'));
        $this->assertFalse(Placa::valida('ABCD123'));
        $this->assertFalse(Placa::valida('1234ABC'));
    }
}
