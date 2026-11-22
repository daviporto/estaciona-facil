<?php

namespace App\Services;

use App\Exceptions\RegraDeNegocioException;
use App\Models\AreaEstacionamento;
use App\Models\SessaoEstacionamento;
use Carbon\CarbonInterface;

class TarifaService
{
    public function valorPeriodo(AreaEstacionamento $area, int $minutos): int
    {
        $this->garantirMultiploDoPeriodo($area, $minutos);

        return intdiv($minutos, $area->minutos_por_periodo) * $area->preco_periodo_centavos;
    }

    public function validarInicio(AreaEstacionamento $area, CarbonInterface $agora, int $minutos): void
    {
        if (! $area->ativo) {
            throw new RegraDeNegocioException('Esta área de estacionamento está desativada.', 'AREA_INATIVA');
        }

        $this->garantirMultiploDoPeriodo($area, $minutos);

        if ($minutos < $area->minutos_por_periodo) {
            throw new RegraDeNegocioException(
                "A duração mínima é de {$area->minutos_por_periodo} minutos.",
                'MINUTOS_INVALIDOS',
            );
        }

        if ($minutos > $area->duracao_maxima_minutos) {
            throw new RegraDeNegocioException(
                "Esta área permite no máximo {$area->duracao_maxima_minutos} minutos.",
                'LIMITE_PERMANENCIA',
            );
        }

        $abre = $agora->copy()->setTimeFromTimeString($area->abre_as);
        $fecha = $agora->copy()->setTimeFromTimeString($area->fecha_as);

        if ($agora->lt($abre) || $agora->gte($fecha)) {
            throw new RegraDeNegocioException(
                "O rotativo desta área funciona das {$area->abre_as} às {$area->fecha_as}.",
                'FORA_DO_HORARIO',
            );
        }

        if ($agora->copy()->addMinutes($minutos)->gt($fecha)) {
            throw new RegraDeNegocioException(
                'Não há tempo suficiente antes do fim do funcionamento desta área.',
                'FORA_DO_HORARIO',
            );
        }
    }

    public function proximaExpiracao(
        SessaoEstacionamento $sessao,
        AreaEstacionamento $area,
        CarbonInterface $agora,
    ): CarbonInterface {
        if (! $area->ativo) {
            throw new RegraDeNegocioException('Esta área de estacionamento está desativada.', 'AREA_INATIVA');
        }

        $novaExpiracao = $sessao->expira_em->copy()->addMinutes($area->minutos_por_periodo);
        $limitePermanencia = $sessao->iniciada_em->copy()->addMinutes($area->duracao_maxima_minutos);

        if ($novaExpiracao->gt($limitePermanencia)) {
            throw new RegraDeNegocioException(
                "O limite de permanência desta área é de {$area->duracao_maxima_minutos} minutos.",
                'LIMITE_PERMANENCIA',
            );
        }

        $fecha = $agora->copy()->setTimeFromTimeString($area->fecha_as);

        if ($novaExpiracao->gt($fecha)) {
            throw new RegraDeNegocioException(
                "A renovação ultrapassaria o horário de funcionamento ({$area->fecha_as}).",
                'FORA_DO_HORARIO',
            );
        }

        return $novaExpiracao;
    }

    private function garantirMultiploDoPeriodo(AreaEstacionamento $area, int $minutos): void
    {
        if ($area->minutos_por_periodo <= 0 || $minutos <= 0 || $minutos % $area->minutos_por_periodo !== 0) {
            throw new RegraDeNegocioException(
                "A duração deve ser múltipla de {$area->minutos_por_periodo} minutos.",
                'MINUTOS_INVALIDOS',
            );
        }
    }
}
