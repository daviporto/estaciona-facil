<?php

namespace App\Services;

use App\Models\AreaEstacionamento;

class OcupacaoSimuladaService
{
    public function paraArea(AreaEstacionamento $area): array
    {
        $semente = (int) sprintf('%u', crc32($area->codigo.'|'.now()->format('YmdH')));
        $ocupacao = 45 + ($semente % 51);
        $vagasLivres = (int) floor($area->vagas_totais * (100 - $ocupacao) / 100);

        return [
            'vagas_livres' => max(0, $vagasLivres),
            'ocupacao_percentual' => $ocupacao,
            'atualizado_em' => now(),
            'fonte' => 'mock',
        ];
    }
}
