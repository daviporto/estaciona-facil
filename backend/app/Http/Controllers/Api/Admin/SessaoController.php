<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SessaoEstacionamento;
use Illuminate\Http\Request;

class SessaoController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:ativa,expirada,encerrada'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'area_id' => ['nullable', 'integer', 'exists:areas_estacionamento,id'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
        ]);

        $porPagina = min(200, max(1, (int) $request->query('per_page', 50)));

        $sessoes = SessaoEstacionamento::query()
            ->with(['user:id,name,email', 'area:id,codigo,nome'])
            ->when($data['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($data['user_id'] ?? null, fn ($query, int $userId) => $query->where('user_id', $userId))
            ->when($data['area_id'] ?? null, fn ($query, int $areaId) => $query->where('area_id', $areaId))
            ->when($data['de'] ?? null, fn ($query, string $de) => $query->whereDate('iniciada_em', '>=', $de))
            ->when($data['ate'] ?? null, fn ($query, string $ate) => $query->whereDate('iniciada_em', '<=', $ate))
            ->latest()
            ->paginate($porPagina);

        return response()->json($sessoes);
    }
}
