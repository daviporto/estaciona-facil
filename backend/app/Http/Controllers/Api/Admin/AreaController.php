<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Controllers\Controller;
use App\Models\AreaEstacionamento;
use App\Services\OcupacaoSimuladaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AreaController extends Controller
{
    public function __construct(private readonly OcupacaoSimuladaService $ocupacao) {}

    public function index()
    {
        return response()->json(
            AreaEstacionamento::query()->orderBy('nome')->get()->map(
                fn (AreaEstacionamento $area) => $this->comOcupacao($area),
            ),
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->regras());
        $data['ativo'] ??= true;

        $area = new AreaEstacionamento($data);
        $this->validarRegrasDeArea($area);
        $area->save();

        return response()->json($area, 201);
    }

    public function update(Request $request, AreaEstacionamento $area)
    {
        $data = $request->validate($this->regras($area->id, parcial: true));

        $area->fill($data);
        $this->validarRegrasDeArea($area);
        $area->save();

        return response()->json($area->refresh());
    }

    public function destroy(AreaEstacionamento $area)
    {
        if ($area->sessoes()->exists()) {
            throw new RegraDeNegocioException(
                'Esta área possui sessões de estacionamento e não pode ser excluída. Desative-a.',
                'AREA_COM_SESSOES',
            );
        }

        $area->delete();

        return response()->json(['message' => 'Área removida.']);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function regras(?int $ignorarId = null, bool $parcial = false): array
    {
        $regras = [
            'codigo' => ['required', 'string', 'max:30', Rule::unique('areas_estacionamento', 'codigo')->ignore($ignorarId)],
            'nome' => ['required', 'string', 'max:120'],
            'bairro' => ['required', 'string', 'max:80'],
            'logradouro' => ['required', 'string', 'max:160'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'vagas_totais' => ['required', 'integer', 'between:1,1000'],
            'minutos_por_periodo' => ['required', 'integer', 'between:30,120'],
            'duracao_maxima_minutos' => ['required', 'integer', 'between:60,720'],
            'preco_periodo_centavos' => ['required', 'integer', 'between:100,100000'],
            'abre_as' => ['required', 'date_format:H:i'],
            'fecha_as' => ['required', 'date_format:H:i'],
            'ativo' => ['sometimes', 'boolean'],
        ];

        if (! $parcial) {
            return $regras;
        }

        return array_map(
            fn (array $regra) => array_merge(['sometimes'], $regra),
            $regras,
        );
    }

    private function validarRegrasDeArea(AreaEstacionamento $area): void
    {
        if ($area->abre_as >= $area->fecha_as) {
            throw ValidationException::withMessages([
                'fecha_as' => ['O horário de fechamento deve ser posterior ao de abertura.'],
            ]);
        }

        if ($area->minutos_por_periodo <= 0
            || $area->duracao_maxima_minutos < $area->minutos_por_periodo
            || $area->duracao_maxima_minutos % $area->minutos_por_periodo !== 0) {
            throw ValidationException::withMessages([
                'duracao_maxima_minutos' => [
                    'A duração máxima deve ser maior ou igual e múltipla do período.',
                ],
            ]);
        }
    }

    private function comOcupacao(AreaEstacionamento $area): AreaEstacionamento
    {
        foreach ($this->ocupacao->paraArea($area) as $chave => $valor) {
            $area->setAttribute($chave, $valor);
        }

        return $area;
    }
}
