<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_registro_cria_motorista_com_carteira_e_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Nova Motorista',
            'email' => 'nova@estacionafacil.test',
            'telefone' => '(31) 98888-7777',
            'password' => 'senha-segura',
            'password_confirmation' => 'senha-segura',
            'role' => 'admin',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'motorista')
            ->assertJsonPath('user.carteira.saldo_centavos', 0)
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

        $user = User::where('email', 'nova@estacionafacil.test')->firstOrFail();

        $this->assertSame('motorista', $user->role);
        $this->assertDatabaseHas('carteiras', [
            'user_id' => $user->id,
            'saldo_centavos' => 0,
        ]);
    }

    public function test_registro_rejeita_email_duplicado(): void
    {
        User::factory()->create(['email' => 'ja-existe@estacionafacil.test']);

        $this->postJson('/api/auth/register', [
            'name' => 'Outra Pessoa',
            'email' => 'ja-existe@estacionafacil.test',
            'password' => 'senha-segura',
            'password_confirmation' => 'senha-segura',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_login_retorna_token_e_rejeita_credenciais_invalidas(): void
    {
        $user = $this->criarUsuario(['email' => 'login@estacionafacil.test']);

        $this->postJson('/api/auth/login', [
            'email' => 'login@estacionafacil.test',
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['user', 'token']);

        $this->postJson('/api/auth/login', [
            'email' => 'login@estacionafacil.test',
            'password' => 'errada',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_me_retorna_o_usuario_e_a_carteira(): void
    {
        $user = $this->criarUsuario(['email' => 'me@estacionafacil.test']);
        $this->autenticar($user);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('carteira.saldo_centavos', 5000);
    }

    public function test_logout_revoga_o_token_atual(): void
    {
        $user = $this->criarUsuario();
        $token = $user->createToken('api')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_endpoints_protegidos_exigem_autenticacao(): void
    {
        $this->getJson('/api/carteira')->assertUnauthorized();
        $this->getJson('/api/sessoes')->assertUnauthorized();
    }
}
