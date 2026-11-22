<?php

namespace Tests;

use App\Models\AreaEstacionamento;
use App\Models\User;
use App\Models\Veiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    protected function congelar(string $quando = '2026-11-23 09:00:00'): void
    {
        Carbon::setTestNow(
            Carbon::createFromFormat('Y-m-d H:i:s', $quando, config('app.timezone')),
        );
    }

    protected function autenticar(User $user): User
    {
        Sanctum::actingAs($user);

        return $user;
    }

    protected function criarUsuario(array $atributos = [], int $saldoCentavos = 5000): User
    {
        $user = User::factory()->create($atributos);
        $user->carteira()->create(['saldo_centavos' => $saldoCentavos]);

        return $user;
    }

    protected function criarVeiculo(User $user, array $atributos = []): Veiculo
    {
        return $user->veiculos()->create(array_merge([
            'placa' => 'ABC1D23',
            'marca' => 'Fiat',
            'modelo' => 'Argo',
            'cor' => 'Branco',
            'ativo' => true,
        ], $atributos));
    }

    protected function criarArea(array $atributos = []): AreaEstacionamento
    {
        return AreaEstacionamento::factory()->create($atributos);
    }
}
