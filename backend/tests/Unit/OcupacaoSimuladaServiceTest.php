<?php

namespace Tests\Unit;

use App\Models\AreaEstacionamento;
use App\Services\OcupacaoSimuladaService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OcupacaoSimuladaServiceTest extends TestCase
{
    public function test_gera_ocupacao_deterministica_dentro_da_faixa(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 9, 0, 0, config('app.timezone')));

        $area = AreaEstacionamento::factory()->make(['codigo' => 'BH-TST-0001', 'vagas_totais' => 40]);
        $service = new OcupacaoSimuladaService;

        $primeira = $service->paraArea($area);
        $segunda = $service->paraArea($area);

        $this->assertSame($primeira['ocupacao_percentual'], $segunda['ocupacao_percentual']);
        $this->assertSame($primeira['vagas_livres'], $segunda['vagas_livres']);
        $this->assertGreaterThanOrEqual(45, $primeira['ocupacao_percentual']);
        $this->assertLessThanOrEqual(95, $primeira['ocupacao_percentual']);
        $this->assertGreaterThanOrEqual(0, $primeira['vagas_livres']);
        $this->assertLessThanOrEqual(40, $primeira['vagas_livres']);
        $this->assertSame('mock', $primeira['fonte']);
    }

    public function test_pode_zerar_vagas_em_area_pequena_e_muito_ocupada(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 9, 0, 0, config('app.timezone')));

        $area = AreaEstacionamento::factory()->make(['vagas_totais' => 1]);
        $resultado = (new OcupacaoSimuladaService)->paraArea($area);

        $this->assertGreaterThanOrEqual(0, $resultado['vagas_livres']);
        $this->assertLessThanOrEqual(1, $resultado['vagas_livres']);
    }
}
