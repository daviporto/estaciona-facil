<?php

namespace App\Services\Rotativo;

use App\Contracts\RotativoBhApi;
use App\Services\Rotativo\DTO\AtivacaoRotativo;
use App\Services\Rotativo\DTO\TicketRotativo;
use Illuminate\Support\Str;

class MockRotativoBhApi implements RotativoBhApi
{
    public function ativar(AtivacaoRotativo $ativacao): TicketRotativo
    {
        $this->falharSe(config('rotativo.mock.falhar_ativacao'));

        return new TicketRotativo(
            referencia: 'MOCK-'.$ativacao->codigoArea.'-'.Str::ulid(),
            status: 'ativo',
        );
    }

    public function renovar(string $referencia, int $minutos): TicketRotativo
    {
        $this->falharSe(config('rotativo.mock.falhar_renovacao'));

        return new TicketRotativo(referencia: $referencia, status: 'ativo');
    }

    public function encerrar(string $referencia): void
    {
        $this->falharSe(config('rotativo.mock.falhar_encerramento'));
    }

    private function falharSe(bool $falhar): void
    {
        if ($falhar) {
            throw new RotativoIndisponivelException;
        }
    }
}
