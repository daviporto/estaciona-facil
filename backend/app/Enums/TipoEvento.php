<?php

namespace App\Enums;

enum TipoEvento: string
{
    case Ativacao = 'ativacao';
    case Renovacao = 'renovacao';
    case RenovacaoFalha = 'renovacao_falha';
    case Encerramento = 'encerramento';
    case FalhaEncerramento = 'falha_encerramento';
    case Expiracao = 'expiracao';
    case AvisoExpiracao = 'aviso_expiracao';
}
