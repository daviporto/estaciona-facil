<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CarteiraService;
use Illuminate\Http\Request;

class CarteiraController extends Controller
{
    public function __construct(private readonly CarteiraService $carteira) {}

    public function show(Request $request)
    {
        $carteira = $this->carteira->paraUsuario($request->user());

        return response()->json([
            'saldo_centavos' => $carteira->saldo_centavos,
            'transacoes' => $carteira->transacoes()->latest()->limit(10)->get(),
        ]);
    }

    public function recarregar(Request $request)
    {
        $data = $request->validate([
            'valor_centavos' => ['required', 'integer', 'between:1000,100000'],
            'metodo' => ['required', 'string', 'in:pix,cartao'],
            'chave_idempotencia' => ['nullable', 'string', 'max:100'],
        ]);

        $resultado = $this->carteira->creditar(
            $request->user(),
            $data['valor_centavos'],
            $data['metodo'],
            $data['chave_idempotencia'] ?? null,
        );

        return response()->json([
            'carteira' => $resultado['carteira'],
            'transacao' => $resultado['transacao'],
            'reutilizada' => $resultado['reutilizada'],
        ], $resultado['reutilizada'] ? 200 : 201);
    }

    public function transacoes(Request $request)
    {
        $porPagina = min(100, max(1, (int) $request->query('per_page', 20)));

        return response()->json($this->carteira->transacoes($request->user(), $porPagina));
    }
}
