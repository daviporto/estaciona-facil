<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AreaEstacionamento;
use App\Services\OcupacaoSimuladaService;
use App\Support\Geo;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function __construct(private readonly OcupacaoSimuladaService $ocupacao) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'raio_metros' => ['nullable', 'integer', 'between:100,10000'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $areas = AreaEstacionamento::query()
            ->where('ativo', true)
            ->when($data['search'] ?? null, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nome', 'like', "%{$search}%")
                        ->orWhere('bairro', 'like', "%{$search}%")
                        ->orWhere('logradouro', 'like', "%{$search}%");
                });
            })
            ->orderBy('nome')
            ->get();

        $areas = $areas->map(function (AreaEstacionamento $area) {
            return $this->comOcupacao($area);
        });

        if (isset($data['lat'], $data['lng'])) {
            $raio = (int) ($data['raio_metros'] ?? 3000);

            $areas = $areas
                ->map(function (AreaEstacionamento $area) use ($data) {
                    $area->setAttribute('distancia_metros', (int) round(Geo::distanciaMetros(
                        (float) $data['lat'],
                        (float) $data['lng'],
                        $area->latitude,
                        $area->longitude,
                    )));

                    return $area;
                })
                ->filter(fn (AreaEstacionamento $area) => $area->distancia_metros <= $raio)
                ->sortBy('distancia_metros')
                ->values();
        }

        return response()->json($areas->values());
    }

    public function show(AreaEstacionamento $area)
    {
        abort_unless($area->ativo, 404);

        return response()->json($this->comOcupacao($area));
    }

    private function comOcupacao(AreaEstacionamento $area): AreaEstacionamento
    {
        foreach ($this->ocupacao->paraArea($area) as $chave => $valor) {
            $area->setAttribute($chave, $valor);
        }

        return $area;
    }
}
