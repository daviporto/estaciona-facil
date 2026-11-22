<?php

namespace Tests\Unit;

use App\Exceptions\RegraDeNegocioException;
use App\Models\AreaEstacionamento;
use App\Models\SessaoEstacionamento;
use App\Services\TarifaService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TarifaServiceTest extends TestCase
{
    private TarifaService $tarifa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tarifa = new TarifaService;
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 9, 0, 0, config('app.timezone')));
    }

    public function test_calcula_o_valor_por_periodo(): void
    {
        $area = $this->area();

        $this->assertSame(500, $this->tarifa->valorPeriodo($area, 60));
        $this->assertSame(1000, $this->tarifa->valorPeriodo($area, 120));
    }

    public function test_rejeita_minutos_que_nao_sao_multiplos_do_periodo(): void
    {
        $this->assertCodigo('MINUTOS_INVALIDOS', fn () => $this->tarifa->valorPeriodo($this->area(), 30));
    }

    public function test_rejeita_duracao_acima_do_limite_da_area(): void
    {
        $this->assertCodigo('LIMITE_PERMANENCIA', fn () => $this->tarifa->validarInicio(
            $this->area(),
            now(),
            180,
        ));
    }

    public function test_rejeita_inicio_antes_da_abertura(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 7, 30, 0, config('app.timezone')));

        $this->assertCodigo('FORA_DO_HORARIO', fn () => $this->tarifa->validarInicio(
            $this->area(),
            now(),
            60,
        ));
    }

    public function test_rejeita_inicio_que_ultrapassa_o_fechamento(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 23, 17, 30, 0, config('app.timezone')));

        $this->assertCodigo('FORA_DO_HORARIO', fn () => $this->tarifa->validarInicio(
            $this->area(),
            now(),
            60,
        ));
    }

    public function test_rejeita_area_inativa(): void
    {
        $this->assertCodigo('AREA_INATIVA', fn () => $this->tarifa->validarInicio(
            $this->area(['ativo' => false]),
            now(),
            60,
        ));
    }

    public function test_calcula_a_proxima_expiracao_sem_perder_tempo(): void
    {
        $sessao = $this->sessao(iniciadaEm: '09:00', expiraEm: '10:00');

        $nova = $this->tarifa->proximaExpiracao($sessao, $this->area(['duracao_maxima_minutos' => 300]), now());

        $this->assertSame('11:00', $nova->format('H:i'));
    }

    public function test_rejeita_renovacao_que_ultrapassa_o_limite_de_permanencia(): void
    {
        $sessao = $this->sessao(iniciadaEm: '09:00', expiraEm: '11:00');

        $this->assertCodigo('LIMITE_PERMANENCIA', fn () => $this->tarifa->proximaExpiracao(
            $sessao,
            $this->area(['duracao_maxima_minutos' => 120]),
            now(),
        ));
    }

    public function test_rejeita_renovacao_que_ultrapassa_o_fechamento(): void
    {
        $sessao = $this->sessao(iniciadaEm: '16:00', expiraEm: '17:30');

        $this->assertCodigo('FORA_DO_HORARIO', fn () => $this->tarifa->proximaExpiracao(
            $sessao,
            $this->area(['duracao_maxima_minutos' => 300]),
            now(),
        ));
    }

    private function area(array $atributos = []): AreaEstacionamento
    {
        return AreaEstacionamento::factory()->make(array_merge([
            'minutos_por_periodo' => 60,
            'duracao_maxima_minutos' => 120,
            'preco_periodo_centavos' => 500,
            'abre_as' => '08:00',
            'fecha_as' => '18:00',
            'ativo' => true,
        ], $atributos));
    }

    private function sessao(string $iniciadaEm, string $expiraEm): SessaoEstacionamento
    {
        return SessaoEstacionamento::factory()->make([
            'iniciada_em' => Carbon::createFromFormat('Y-m-d H:i', '2026-11-23 '.$iniciadaEm, config('app.timezone')),
            'expira_em' => Carbon::createFromFormat('Y-m-d H:i', '2026-11-23 '.$expiraEm, config('app.timezone')),
        ]);
    }

    private function assertCodigo(string $codigo, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Esperava a exceção com código {$codigo}.");
        } catch (RegraDeNegocioException $e) {
            $this->assertSame($codigo, $e->codigo);
        }
    }
}
