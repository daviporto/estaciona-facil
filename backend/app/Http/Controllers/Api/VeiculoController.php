<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RegraDeNegocioException;
use App\Http\Controllers\Controller;
use App\Models\Veiculo;
use App\Support\Placa;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VeiculoController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(
            $request->user()->veiculos()->orderBy('placa')->get(),
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'placa' => ['required', 'string', 'max:10'],
            'marca' => ['required', 'string', 'max:60'],
            'modelo' => ['required', 'string', 'max:60'],
            'cor' => ['nullable', 'string', 'max:40'],
        ]);

        $data['placa'] = $this->placaValida($data['placa']);
        $this->garantirPlacaUnica($data['placa']);

        $veiculo = $request->user()->veiculos()->create([
            ...$data,
            'ativo' => true,
        ]);

        return response()->json($veiculo, 201);
    }

    public function show(Request $request, Veiculo $veiculo)
    {
        $this->garantirDono($request, $veiculo);

        return response()->json($veiculo);
    }

    public function update(Request $request, Veiculo $veiculo)
    {
        $this->garantirDono($request, $veiculo);

        $data = $request->validate([
            'placa' => ['sometimes', 'string', 'max:10'],
            'marca' => ['sometimes', 'string', 'max:60'],
            'modelo' => ['sometimes', 'string', 'max:60'],
            'cor' => ['sometimes', 'nullable', 'string', 'max:40'],
            'ativo' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('placa', $data)) {
            $data['placa'] = $this->placaValida($data['placa']);
            $this->garantirPlacaUnica($data['placa'], $veiculo->id);
        }

        $veiculo->update($data);

        return response()->json($veiculo->refresh());
    }

    public function destroy(Request $request, Veiculo $veiculo)
    {
        $this->garantirDono($request, $veiculo);

        if ($veiculo->sessoes()->exists()) {
            throw new RegraDeNegocioException(
                'Este veículo possui sessões de estacionamento e não pode ser excluído.',
                'VEICULO_COM_SESSOES',
            );
        }

        $veiculo->delete();

        return response()->json(['message' => 'Veículo removido.']);
    }

    private function garantirDono(Request $request, Veiculo $veiculo): void
    {
        abort_unless((int) $veiculo->user_id === (int) $request->user()->id, 404);
    }

    private function placaValida(string $placa): string
    {
        $normalizada = Placa::normalizar($placa);

        if (! Placa::valida($normalizada)) {
            throw ValidationException::withMessages([
                'placa' => ['Informe uma placa válida no formato ABC1234 ou ABC1D23.'],
            ]);
        }

        return $normalizada;
    }

    private function garantirPlacaUnica(string $placa, ?int $ignorarId = null): void
    {
        $existe = Veiculo::query()
            ->where('placa', $placa)
            ->when($ignorarId !== null, fn ($query) => $query->whereKeyNot($ignorarId))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'placa' => ['Esta placa já está cadastrada.'],
            ]);
        }
    }
}
