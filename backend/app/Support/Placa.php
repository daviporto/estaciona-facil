<?php

namespace App\Support;

final class Placa
{
    public static function normalizar(string $placa): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($placa)) ?? '';
    }

    public static function valida(string $placa): bool
    {
        $placa = self::normalizar($placa);

        return preg_match('/^[A-Z]{3}[0-9]{4}$/', $placa) === 1
            || preg_match('/^[A-Z]{3}[0-9][A-Z][0-9]{2}$/', $placa) === 1;
    }
}
