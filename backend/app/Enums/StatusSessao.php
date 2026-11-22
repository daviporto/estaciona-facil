<?php

namespace App\Enums;

enum StatusSessao: string
{
    case Ativa = 'ativa';
    case Expirada = 'expirada';
    case Encerrada = 'encerrada';
}
