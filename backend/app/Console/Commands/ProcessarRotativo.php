<?php

namespace App\Console\Commands;

use App\Services\SessaoEstacionamentoService;
use Illuminate\Console\Command;

class ProcessarRotativo extends Command
{
    protected $signature = 'rotativo:processar';

    protected $description = 'Renova automaticamente os rotativos por período e expira sessões vencidas';

    public function handle(SessaoEstacionamentoService $service): int
    {
        $resultado = $service->processarVencimentos();

        $this->info(sprintf(
            'Renovadas: %d | Falhas: %d | Avisos: %d | Expiradas: %d',
            $resultado['renovadas'],
            $resultado['falhas'],
            $resultado['avisos'],
            $resultado['expiradas'],
        ));

        return self::SUCCESS;
    }
}
