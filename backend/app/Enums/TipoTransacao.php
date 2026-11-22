<?php

namespace App\Enums;

enum TipoTransacao: string
{
    case Recarga = 'recarga';
    case Debito = 'debito';
}
