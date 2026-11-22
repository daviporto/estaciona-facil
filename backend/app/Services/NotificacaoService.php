<?php

namespace App\Services;

use App\Models\Notificacao;
use App\Models\SessaoEstacionamento;
use App\Models\User;

class NotificacaoService
{
    public function criar(
        User $user,
        string $tipo,
        string $titulo,
        string $mensagem,
        ?SessaoEstacionamento $sessao = null,
        array $dados = [],
    ): Notificacao {
        return Notificacao::create([
            'user_id' => $user->id,
            'sessao_id' => $sessao?->id,
            'tipo' => $tipo,
            'titulo' => $titulo,
            'mensagem' => $mensagem,
            'dados' => $dados,
        ]);
    }

    public function jaNotificada(SessaoEstacionamento $sessao, string $tipo): bool
    {
        return Notificacao::query()
            ->where('sessao_id', $sessao->id)
            ->where('tipo', $tipo)
            ->exists();
    }

    public function marcarLida(Notificacao $notificacao): Notificacao
    {
        if ($notificacao->lida_em === null) {
            $notificacao->update(['lida_em' => now()]);
        }

        return $notificacao->refresh();
    }

    public function marcarTodasLidas(User $user): int
    {
        return $user->notificacoes()
            ->whereNull('lida_em')
            ->update(['lida_em' => now()]);
    }
}
