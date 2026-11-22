<?php

namespace App\Services\Rotativo\DTO;

final readonly class TicketRotativo
{
    public function __construct(
        public string $referencia,
        public string $status = 'ativo',
    ) {}
}
