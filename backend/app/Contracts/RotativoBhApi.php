<?php

namespace App\Contracts;

use App\Services\Rotativo\DTO\AtivacaoRotativo;
use App\Services\Rotativo\DTO\TicketRotativo;

interface RotativoBhApi
{
    public function ativar(AtivacaoRotativo $ativacao): TicketRotativo;

    public function renovar(string $referencia, int $minutos): TicketRotativo;

    public function encerrar(string $referencia): void;
}
