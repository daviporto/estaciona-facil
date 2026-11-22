<?php

namespace App\Services\Rotativo;

use RuntimeException;

class RotativoIndisponivelException extends RuntimeException
{
    public function __construct(string $mensagem = 'A API do Rotativo de BH está indisponível no momento.')
    {
        parent::__construct($mensagem);
    }
}
