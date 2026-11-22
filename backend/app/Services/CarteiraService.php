<?php

namespace App\Services;

use App\Enums\TipoTransacao;
use App\Exceptions\RegraDeNegocioException;
use App\Models\Carteira;
use App\Models\TransacaoCarteira;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CarteiraService
{
    public function paraUsuario(User $user): Carteira
    {
        return Carteira::firstOrCreate(
            ['user_id' => $user->id],
            ['saldo_centavos' => 0],
        );
    }

    /**
     * @return array{carteira: Carteira, transacao: TransacaoCarteira, reutilizada: bool}
     */
    public function creditar(User $user, int $valorCentavos, string $metodo, ?string $chaveIdempotencia = null): array
    {
        return DB::transaction(function () use ($user, $valorCentavos, $metodo, $chaveIdempotencia) {
            $carteira = $this->travarCarteira($user);

            if ($chaveIdempotencia !== null) {
                $existente = TransacaoCarteira::query()
                    ->where('carteira_id', $carteira->id)
                    ->where('chave_idempotencia', $chaveIdempotencia)
                    ->first();

                if ($existente !== null) {
                    return [
                        'carteira' => $carteira,
                        'transacao' => $existente,
                        'reutilizada' => true,
                    ];
                }
            }

            $novoSaldo = $carteira->saldo_centavos + $valorCentavos;
            $carteira->update(['saldo_centavos' => $novoSaldo]);

            $transacao = $carteira->transacoes()->create([
                'tipo' => TipoTransacao::Recarga,
                'valor_centavos' => $valorCentavos,
                'saldo_apos_centavos' => $novoSaldo,
                'descricao' => "Recarga via {$metodo}",
                'chave_idempotencia' => $chaveIdempotencia,
            ]);

            return [
                'carteira' => $carteira->refresh(),
                'transacao' => $transacao,
                'reutilizada' => false,
            ];
        });
    }

    public function debitar(
        User $user,
        int $valorCentavos,
        string $descricao,
        ?string $referenciaTipo = null,
        ?int $referenciaId = null,
    ): TransacaoCarteira {
        return DB::transaction(function () use ($user, $valorCentavos, $descricao, $referenciaTipo, $referenciaId) {
            $carteira = $this->travarCarteira($user);

            if ($carteira->saldo_centavos < $valorCentavos) {
                throw new RegraDeNegocioException(
                    'Saldo insuficiente na carteira para esta operação.',
                    'SALDO_INSUFICIENTE',
                );
            }

            $novoSaldo = $carteira->saldo_centavos - $valorCentavos;
            $carteira->update(['saldo_centavos' => $novoSaldo]);

            return $carteira->transacoes()->create([
                'tipo' => TipoTransacao::Debito,
                'valor_centavos' => -$valorCentavos,
                'saldo_apos_centavos' => $novoSaldo,
                'descricao' => $descricao,
                'referencia_tipo' => $referenciaTipo,
                'referencia_id' => $referenciaId,
            ]);
        });
    }

    public function transacoes(User $user, int $porPagina = 20)
    {
        return $this->paraUsuario($user)->transacoes()->latest()->paginate($porPagina);
    }

    private function travarCarteira(User $user): Carteira
    {
        $this->paraUsuario($user);

        return Carteira::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
