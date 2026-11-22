<?php

namespace App\Exceptions;

use RuntimeException;

class RegraDeNegocioException extends RuntimeException
{
    public function __construct(string $mensagem, public readonly string $codigo)
    {
        parent::__construct($mensagem);
    }
}
