<?php

namespace App\Services\Rotativo\DTO;

final readonly class AtivacaoRotativo
{
    public function __construct(
        public string $placa,
        public string $codigoArea,
        public int $minutos,
    ) {}
}
