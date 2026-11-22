<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Controllers\Controller;
use App\Models\AreaEstacionamento;
use App\Models\SessaoEstacionamento;
use App\Services\SessaoEstacionamentoService;
use Illuminate\Http\Request;

class SessaoController extends Controller
{
    public function __construct(private readonly SessaoEstacionamentoService $sessoes) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:ativa,expirada,encerrada'],
        ]);

        $porPagina = min(100, max(1, (int) $request->query('per_page', 20)));

        $sessoes = $request->user()
            ->sessoes()
            ->with('area')
            ->when($data['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate($porPagina);

        return response()->json($sessoes);
    }

    public function atual(Request $request)
    {
        $sessao = $request->user()
            ->sessoes()
            ->with(['area', 'veiculo'])
            ->where('status', 'ativa')
            ->latest()
            ->first();

        return response()->json(['sessao' => $sessao]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'veiculo_id' => ['required', 'integer'],
            'area_id' => ['required', 'integer'],
            'minutos' => ['nullable', 'integer', 'min:1'],
            'renovacao_automatica' => ['sometimes', 'boolean'],
        ]);

        $veiculo = $request->user()->veiculos()->findOrFail($data['veiculo_id']);
        $area = AreaEstacionamento::query()->findOrFail($data['area_id']);

        $sessao = $this->sessoes->iniciar(
            $request->user(),
            $veiculo,
            $area,
            (int) ($data['minutos'] ?? $area->minutos_por_periodo),
            (bool) ($data['renovacao_automatica'] ?? true),
        );

        return response()->json($sessao, 201);
    }

    public function show(Request $request, SessaoEstacionamento $sessao)
    {
        $this->garantirDono($request, $sessao);

        return response()->json($sessao->load([
            'area',
            'veiculo',
            'eventos' => fn ($query) => $query->latest('id'),
        ]));
    }

    public function update(Request $request, SessaoEstacionamento $sessao)
    {
        $this->garantirDono($request, $sessao);

        $data = $request->validate([
            'renovacao_automatica' => ['required', 'boolean'],
        ]);

        $sessao = $this->sessoes->alternarRenovacaoAutomatica($sessao, $data['renovacao_automatica']);

        return response()->json($sessao);
    }

    public function renovar(Request $request, SessaoEstacionamento $sessao)
    {
        $this->garantirDono($request, $sessao);

        $sessao = $this->sessoes->renovar($sessao);

        if ($sessao === null) {
            throw new RegraDeNegocioException('Não foi possível renovar esta sessão.', 'SESSAO_NAO_ATIVA');
        }

        return response()->json($sessao);
    }

    public function encerrar(Request $request, SessaoEstacionamento $sessao)
    {
        $this->garantirDono($request, $sessao);

        return response()->json($this->sessoes->encerrar($sessao));
    }

    private function garantirDono(Request $request, SessaoEstacionamento $sessao): void
    {
        abort_unless((int) $sessao->user_id === (int) $request->user()->id, 404);
    }
}
