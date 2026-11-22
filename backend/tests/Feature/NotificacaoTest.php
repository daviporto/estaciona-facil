<?php

namespace Tests\Feature;

use App\Models\Notificacao;
use Tests\TestCase;

class NotificacaoTest extends TestCase
{
    public function test_lista_e_filtra_notificacoes_com_contador_de_nao_lidas(): void
    {
        $user = $this->criarUsuario();
        Notificacao::factory()->create(['user_id' => $user->id]);
        Notificacao::factory()->create(['user_id' => $user->id, 'lida_em' => now()]);
        $this->autenticar($user);

        $this->getJson('/api/notificacoes')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('nao_lidas', 1);

        $this->getJson('/api/notificacoes?nao_lidas=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('nao_lidas', 1);
    }

    public function test_marca_uma_notificacao_como_lida(): void
    {
        $user = $this->criarUsuario();
        $notificacao = Notificacao::factory()->create(['user_id' => $user->id]);
        $this->autenticar($user);

        $this->patchJson("/api/notificacoes/{$notificacao->id}/lida")
            ->assertOk()
            ->assertJsonPath('id', $notificacao->id);

        $this->assertNotNull($notificacao->refresh()->lida_em);
    }

    public function test_marca_todas_como_lidas(): void
    {
        $user = $this->criarUsuario();
        Notificacao::factory()->count(3)->create(['user_id' => $user->id]);
        $this->autenticar($user);

        $this->postJson('/api/notificacoes/ler-todas')
            ->assertOk()
            ->assertJsonPath('atualizadas', 3);

        $this->assertSame(0, $user->notificacoes()->whereNull('lida_em')->count());
    }

    public function test_nao_acessa_notificacao_de_outro_usuario(): void
    {
        $dono = $this->criarUsuario();
        $notificacao = Notificacao::factory()->create(['user_id' => $dono->id]);

        $intruso = $this->criarUsuario();
        $this->autenticar($intruso);

        $this->patchJson("/api/notificacoes/{$notificacao->id}/lida")->assertNotFound();
    }
}
