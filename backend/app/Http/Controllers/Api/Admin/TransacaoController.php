<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\TransacaoCarteira;
use Illuminate\Http\Request;

class TransacaoController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'tipo' => ['nullable', 'string', 'in:recarga,debito'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
        ]);

        $porPagina = min(200, max(1, (int) $request->query('per_page', 50)));

        $transacoes = TransacaoCarteira::query()
            ->with(['carteira.user:id,name,email'])
            ->when($data['tipo'] ?? null, fn ($query, string $tipo) => $query->where('tipo', $tipo))
            ->when($data['user_id'] ?? null, function ($query, int $userId) {
                $query->whereHas('carteira', fn ($query) => $query->where('user_id', $userId));
            })
            ->when($data['de'] ?? null, fn ($query, string $de) => $query->whereDate('created_at', '>=', $de))
            ->when($data['ate'] ?? null, fn ($query, string $ate) => $query->whereDate('created_at', '<=', $ate))
            ->latest()
            ->paginate($porPagina);

        return response()->json($transacoes);
    }
}
