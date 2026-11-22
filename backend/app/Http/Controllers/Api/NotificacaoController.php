<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notificacao;
use App\Services\NotificacaoService;
use Illuminate\Http\Request;

class NotificacaoController extends Controller
{
    public function __construct(private readonly NotificacaoService $notificacoes) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'nao_lidas' => ['nullable', 'boolean'],
        ]);

        $porPagina = min(100, max(1, (int) $request->query('per_page', 20)));

        $query = $request->user()->notificacoes()->latest();

        if ($data['nao_lidas'] ?? false) {
            $query->whereNull('lida_em');
        }

        $naoLidas = $request->user()->notificacoes()->whereNull('lida_em')->count();
        $paginadas = $query->paginate($porPagina);

        return response()->json(array_merge($paginadas->toArray(), [
            'nao_lidas' => $naoLidas,
        ]));
    }

    public function marcarLida(Request $request, Notificacao $notificacao)
    {
        $notificacao = $request->user()->notificacoes()->findOrFail($notificacao->id);

        return response()->json($this->notificacoes->marcarLida($notificacao));
    }

    public function marcarTodas(Request $request)
    {
        $atualizadas = $this->notificacoes->marcarTodasLidas($request->user());

        return response()->json(['atualizadas' => $atualizadas]);
    }
}
