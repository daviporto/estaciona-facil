<?php

namespace App\Services;

use App\Contracts\RotativoBhApi;
use App\Enums\StatusSessao;
use App\Enums\TipoEvento;
use App\Exceptions\RegraDeNegocioException;
use App\Models\AreaEstacionamento;
use App\Models\SessaoEstacionamento;
use App\Models\User;
use App\Models\Veiculo;
use App\Services\Rotativo\DTO\AtivacaoRotativo;
use App\Services\Rotativo\RotativoIndisponivelException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SessaoEstacionamentoService
{
    public function __construct(
        private readonly RotativoBhApi $rotativo,
        private readonly TarifaService $tarifa,
        private readonly CarteiraService $carteira,
        private readonly NotificacaoService $notificacoes,
    ) {}

    public function iniciar(
        User $user,
        Veiculo $veiculo,
        AreaEstacionamento $area,
        int $minutos,
        bool $renovacaoAutomatica,
    ): SessaoEstacionamento {
        return DB::transaction(function () use ($user, $veiculo, $area, $minutos, $renovacaoAutomatica) {
            $veiculo = Veiculo::query()->whereKey($veiculo->id)->lockForUpdate()->firstOrFail();

            if ((int) $veiculo->user_id !== (int) $user->id) {
                throw (new ModelNotFoundException)->setModel(Veiculo::class, [$veiculo->id]);
            }

            if (! $veiculo->ativo) {
                throw new RegraDeNegocioException('Este veículo está inativo.', 'VEICULO_INATIVO');
            }

            $area = AreaEstacionamento::query()->whereKey($area->id)->lockForUpdate()->firstOrFail();

            $sessaoAtiva = SessaoEstacionamento::query()
                ->where('veiculo_id', $veiculo->id)
                ->where('status', StatusSessao::Ativa->value)
                ->lockForUpdate()
                ->first();

            if ($sessaoAtiva !== null) {
                throw new RegraDeNegocioException(
                    'Este veículo já possui uma sessão de estacionamento ativa.',
                    'SESSAO_ATIVA_EXISTENTE',
                );
            }

            $agora = now();
            $this->tarifa->validarInicio($area, $agora, $minutos);
            $valor = $this->tarifa->valorPeriodo($area, $minutos);

            $sessao = SessaoEstacionamento::create([
                'user_id' => $user->id,
                'veiculo_id' => $veiculo->id,
                'area_id' => $area->id,
                'status' => StatusSessao::Ativa,
                'placa_snapshot' => $veiculo->placa,
                'referencia_externa' => null,
                'iniciada_em' => $agora,
                'expira_em' => $agora->copy()->addMinutes($minutos),
                'renovacao_automatica' => $renovacaoAutomatica,
                'renovacoes' => 0,
                'valor_total_centavos' => $valor,
            ]);

            $this->carteira->debitar(
                $user,
                $valor,
                "Ativação do rotativo {$area->codigo}",
                'sessao',
                $sessao->id,
            );

            $ticket = $this->rotativo->ativar(new AtivacaoRotativo(
                placa: $veiculo->placa,
                codigoArea: $area->codigo,
                minutos: $minutos,
            ));

            $sessao->update(['referencia_externa' => $ticket->referencia]);

            $sessao->eventos()->create([
                'tipo' => TipoEvento::Ativacao,
                'minutos' => $minutos,
                'valor_centavos' => $valor,
                'referencia_externa' => $ticket->referencia,
                'mensagem' => 'Rotativo ativado.',
                'dados' => ['automatica' => $renovacaoAutomatica],
            ]);

            return $sessao->fresh(['area', 'veiculo']);
        });
    }

    public function renovar(SessaoEstacionamento $sessao, bool $automatica = false): ?SessaoEstacionamento
    {
        return DB::transaction(function () use ($sessao, $automatica) {
            $sessao = SessaoEstacionamento::query()
                ->with(['area', 'user'])
                ->whereKey($sessao->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sessao->status !== StatusSessao::Ativa) {
                throw new RegraDeNegocioException(
                    'Esta sessão não está ativa.',
                    'SESSAO_NAO_ATIVA',
                );
            }

            $agora = now();

            if ($sessao->expira_em->lte($agora)) {
                throw new RegraDeNegocioException(
                    'Esta sessão já expirou e não pode ser renovada.',
                    'SESSAO_NAO_ATIVA',
                );
            }

            if ($automatica) {
                $janela = (int) config('rotativo.janela_renovacao_minutos', 10);

                if ($sessao->expira_em->gt($agora->copy()->addMinutes($janela))) {
                    return null;
                }
            }

            $area = $sessao->area;
            $novaExpiracao = $this->tarifa->proximaExpiracao($sessao, $area, $agora);
            $valor = $area->preco_periodo_centavos;

            $this->carteira->debitar(
                $sessao->user,
                $valor,
                "Renovação do rotativo {$area->codigo}",
                'sessao',
                $sessao->id,
            );

            if ($sessao->referencia_externa === null) {
                throw new RegraDeNegocioException(
                    'A sessão não possui referência externa para renovação.',
                    'SESSAO_INVALIDA',
                );
            }

            $ticket = $this->rotativo->renovar(
                $sessao->referencia_externa,
                $area->minutos_por_periodo,
            );

            $sessao->update([
                'referencia_externa' => $ticket->referencia,
                'expira_em' => $novaExpiracao,
                'renovacoes' => $sessao->renovacoes + 1,
                'valor_total_centavos' => $sessao->valor_total_centavos + $valor,
                'ultima_renovacao_em' => $agora,
                'aviso_expiracao_enviado_em' => null,
            ]);

            $sessao->eventos()->create([
                'tipo' => TipoEvento::Renovacao,
                'minutos' => $area->minutos_por_periodo,
                'valor_centavos' => $valor,
                'referencia_externa' => $ticket->referencia,
                'mensagem' => 'Rotativo renovado por mais um período.',
                'dados' => [
                    'automatica' => $automatica,
                    'nova_expiracao' => $novaExpiracao->toIso8601String(),
                ],
            ]);

            if ($automatica) {
                $this->notificacoes->criar(
                    $sessao->user,
                    'renovacao_sucesso',
                    'Rotativo renovado',
                    "Seu rotativo foi renovado automaticamente até {$novaExpiracao->format('H:i')}.",
                    $sessao,
                    ['expira_em' => $novaExpiracao->toIso8601String()],
                );
            }

            return $sessao->fresh(['area', 'veiculo']);
        });
    }

    public function renovarAutomaticamente(SessaoEstacionamento $sessao): bool
    {
        try {
            return $this->renovar($sessao, true) !== null;
        } catch (RotativoIndisponivelException $e) {
            $this->registrarFalhaRenovacao($sessao, 'externo', $e->getMessage(), false);

            return false;
        } catch (RegraDeNegocioException $e) {
            $this->registrarFalhaRenovacao($sessao, $e->codigo, $e->getMessage(), true);

            return false;
        }
    }

    public function encerrar(SessaoEstacionamento $sessao): SessaoEstacionamento
    {
        $sessao = DB::transaction(function () use ($sessao) {
            $sessao = SessaoEstacionamento::query()
                ->whereKey($sessao->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sessao->status !== StatusSessao::Ativa) {
                throw new RegraDeNegocioException('Esta sessão não está ativa.', 'SESSAO_NAO_ATIVA');
            }

            if ($sessao->referencia_externa === null) {
                throw new RegraDeNegocioException(
                    'A sessão não possui referência externa para encerramento.',
                    'SESSAO_INVALIDA',
                );
            }

            // Desliga a renovação antes da chamada externa: se ela falhar,
            // o veículo não é renovado novamente enquanto o usuário tenta encerrar.
            $sessao->update(['renovacao_automatica' => false]);

            return $sessao;
        });

        try {
            $this->rotativo->encerrar($sessao->referencia_externa);
        } catch (RotativoIndisponivelException $e) {
            $sessao->eventos()->create([
                'tipo' => TipoEvento::FalhaEncerramento,
                'mensagem' => Str::limit($e->getMessage(), 250),
            ]);

            throw $e;
        }

        return DB::transaction(function () use ($sessao) {
            $sessao = SessaoEstacionamento::query()
                ->whereKey($sessao->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sessao->status !== StatusSessao::Ativa) {
                return $sessao->fresh(['area', 'veiculo']);
            }

            $sessao->update([
                'status' => StatusSessao::Encerrada,
                'encerrada_em' => now(),
            ]);

            $sessao->eventos()->create([
                'tipo' => TipoEvento::Encerramento,
                'mensagem' => 'Sessão encerrada pelo motorista.',
            ]);

            return $sessao->fresh(['area', 'veiculo']);
        });
    }

    public function alternarRenovacaoAutomatica(SessaoEstacionamento $sessao, bool $ativo): SessaoEstacionamento
    {
        return DB::transaction(function () use ($sessao, $ativo) {
            $sessao = SessaoEstacionamento::query()
                ->whereKey($sessao->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($sessao->status !== StatusSessao::Ativa) {
                throw new RegraDeNegocioException('Esta sessão não está ativa.', 'SESSAO_NAO_ATIVA');
            }

            $sessao->update(['renovacao_automatica' => $ativo]);

            return $sessao->fresh(['area', 'veiculo']);
        });
    }

    /**
     * @return array{renovadas: int, falhas: int, avisos: int, expiradas: int}
     */
    public function processarVencimentos(): array
    {
        $agora = now();
        $janelaRenovacao = (int) config('rotativo.janela_renovacao_minutos', 10);
        $janelaAviso = (int) config('rotativo.janela_aviso_minutos', 15);
        $renovadas = 0;
        $falhas = 0;
        $avisos = 0;
        $expiradas = 0;

        $paraRenovar = SessaoEstacionamento::query()
            ->with('area')
            ->where('status', StatusSessao::Ativa->value)
            ->where('renovacao_automatica', true)
            ->where('expira_em', '>', $agora)
            ->where('expira_em', '<=', $agora->copy()->addMinutes($janelaRenovacao))
            ->orderBy('expira_em')
            ->get()
            ->filter(fn (SessaoEstacionamento $sessao) => $sessao->expira_em->lt(
                $sessao->iniciada_em->copy()->addMinutes($sessao->area->duracao_maxima_minutos),
            ));

        foreach ($paraRenovar as $sessao) {
            try {
                if ($this->renovarAutomaticamente($sessao)) {
                    $renovadas++;
                } else {
                    $falhas++;
                }
            } catch (Throwable $e) {
                $falhas++;
                Log::error('Falha inesperada ao renovar sessão.', [
                    'sessao_id' => $sessao->id,
                    'erro' => $e->getMessage(),
                ]);
            }
        }

        $paraAvisar = SessaoEstacionamento::query()
            ->where('status', StatusSessao::Ativa->value)
            ->where('renovacao_automatica', false)
            ->whereNull('aviso_expiracao_enviado_em')
            ->where('expira_em', '>', $agora)
            ->where('expira_em', '<=', $agora->copy()->addMinutes($janelaAviso))
            ->get();

        foreach ($paraAvisar as $sessao) {
            $avisou = DB::transaction(function () use ($sessao, $agora) {
                $atual = SessaoEstacionamento::query()
                    ->with('user')
                    ->whereKey($sessao->id)
                    ->lockForUpdate()
                    ->first();

                if ($atual === null
                    || $atual->status !== StatusSessao::Ativa
                    || $atual->renovacao_automatica
                    || $atual->aviso_expiracao_enviado_em !== null
                    || $atual->expira_em->lte($agora)) {
                    return false;
                }

                $atual->update(['aviso_expiracao_enviado_em' => $agora]);

                $atual->eventos()->create([
                    'tipo' => TipoEvento::AvisoExpiracao,
                    'mensagem' => 'Aviso de expiração enviado.',
                ]);

                $this->notificacoes->criar(
                    $atual->user,
                    'sessao_a_expirar',
                    'Seu rotativo vai expirar',
                    "A sessão expira às {$atual->expira_em->format('H:i')}. Renove para evitar multas.",
                    $atual,
                    ['expira_em' => $atual->expira_em->toIso8601String()],
                );

                return true;
            });

            if ($avisou) {
                $avisos++;
            }
        }

        $paraExpirar = SessaoEstacionamento::query()
            ->where('status', StatusSessao::Ativa->value)
            ->where('expira_em', '<=', $agora)
            ->get();

        foreach ($paraExpirar as $sessao) {
            $expirou = DB::transaction(function () use ($sessao, $agora) {
                $atual = SessaoEstacionamento::query()
                    ->with('user')
                    ->whereKey($sessao->id)
                    ->lockForUpdate()
                    ->first();

                if ($atual === null
                    || $atual->status !== StatusSessao::Ativa
                    || $atual->expira_em->gt($agora)) {
                    return false;
                }

                $atual->update([
                    'status' => StatusSessao::Expirada,
                    'encerrada_em' => $agora,
                ]);

                $atual->eventos()->create([
                    'tipo' => TipoEvento::Expiracao,
                    'mensagem' => 'Sessão expirada sem renovação.',
                ]);

                $this->notificacoes->criar(
                    $atual->user,
                    'sessao_expirada',
                    'Sessão expirada',
                    'Sua sessão de estacionamento expirou. Verifique se há uma multa ou mova o veículo.',
                    $atual,
                );

                return true;
            });

            if ($expirou) {
                $expiradas++;
            }
        }

        return compact('renovadas', 'falhas', 'avisos', 'expiradas');
    }

    private function registrarFalhaRenovacao(
        SessaoEstacionamento $sessao,
        string $motivo,
        string $mensagem,
        bool $pausarRenovacaoAutomatica,
    ): void {
        DB::transaction(function () use ($sessao, $motivo, $mensagem, $pausarRenovacaoAutomatica) {
            $atual = SessaoEstacionamento::query()
                ->with('user')
                ->whereKey($sessao->id)
                ->lockForUpdate()
                ->first();

            if ($atual === null) {
                return;
            }

            $atual->eventos()->create([
                'tipo' => TipoEvento::RenovacaoFalha,
                'mensagem' => Str::limit($mensagem, 250),
                'dados' => ['motivo' => $motivo],
            ]);

            if ($pausarRenovacaoAutomatica) {
                $atual->update(['renovacao_automatica' => false]);
            }

            if ($motivo === 'externo') {
                if (! $this->notificacoes->jaNotificada($atual, 'renovacao_falha_externa')) {
                    $this->notificacoes->criar(
                        $atual->user,
                        'renovacao_falha_externa',
                        'Falha temporária na renovação',
                        'Não foi possível renovar agora. Vamos tentar novamente no próximo minuto.',
                        $atual,
                        ['motivo' => $motivo],
                    );
                }

                return;
            }

            $tipo = $motivo === 'SALDO_INSUFICIENTE'
                ? 'renovacao_falha_saldo'
                : 'renovacao_falha_limite';

            $this->notificacoes->criar(
                $atual->user,
                $tipo,
                'Renovação automática pausada',
                "{$mensagem} A renovação automática foi pausada; renove manualmente ou reative após resolver o problema.",
                $atual,
                ['motivo' => $motivo],
            );
        });
    }
}
