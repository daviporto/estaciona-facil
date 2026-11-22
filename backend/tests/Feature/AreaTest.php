<?php

namespace Tests\Feature;

use Tests\TestCase;

class AreaTest extends TestCase
{
    public function test_lista_somente_areas_ativas_com_ocupacao_mockada(): void
    {
        $this->congelar();
        $this->criarArea([
            'codigo' => 'BH-TST-0001',
            'nome' => 'Rua Ativa',
            'latitude' => -19.937,
            'longitude' => -43.933,
            'vagas_totais' => 40,
        ]);
        $this->criarArea([
            'codigo' => 'BH-TST-0002',
            'nome' => 'Rua Inativa',
            'ativo' => false,
        ]);

        $response = $this->getJson('/api/areas')->assertOk()->assertJsonCount(1);

        $response->assertJsonPath('0.codigo', 'BH-TST-0001')
            ->assertJsonPath('0.fonte', 'mock')
            ->assertJsonStructure(['0' => [
                'vagas_totais',
                'vagas_livres',
                'ocupacao_percentual',
                'atualizado_em',
            ]]);

        $this->assertGreaterThanOrEqual(0, $response->json('0.vagas_livres'));
        $this->assertLessThanOrEqual(40, $response->json('0.vagas_livres'));
        $this->assertArrayNotHasKey('distancia_metros', $response->json('0'));
    }

    public function test_filtra_por_raio_e_ordena_por_distancia(): void
    {
        $this->congelar();
        $perto = $this->criarArea([
            'codigo' => 'BH-TST-0010',
            'nome' => 'Área Perto',
            'latitude' => -19.9370,
            'longitude' => -43.9330,
        ]);
        $longe = $this->criarArea([
            'codigo' => 'BH-TST-0011',
            'nome' => 'Área Longe',
            'latitude' => -19.9000,
            'longitude' => -43.9000,
        ]);

        $response = $this->getJson('/api/areas?lat=-19.9370&lng=-43.9330&raio_metros=1000')
            ->assertOk()
            ->assertJsonCount(1);

        $this->assertSame($perto->id, $response->json('0.id'));
        $this->assertSame(0, $response->json('0.distancia_metros'));
        $this->assertNotSame($longe->id, $response->json('0.id'));
    }

    public function test_busca_por_nome_bairro_ou_logradouro(): void
    {
        $this->congelar();
        $this->criarArea(['codigo' => 'BH-TST-0020', 'nome' => 'Rua Pernambuco', 'bairro' => 'Savassi']);
        $this->criarArea(['codigo' => 'BH-TST-0021', 'nome' => 'Rua da Bahia', 'bairro' => 'Centro']);

        $this->getJson('/api/areas?search=Savassi')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.codigo', 'BH-TST-0020');
    }

    public function test_mostra_area_ativa_e_oculta_inativa(): void
    {
        $ativa = $this->criarArea(['codigo' => 'BH-TST-0030']);
        $inativa = $this->criarArea(['codigo' => 'BH-TST-0031', 'ativo' => false]);

        $this->getJson("/api/areas/{$ativa->id}")
            ->assertOk()
            ->assertJsonPath('id', $ativa->id)
            ->assertJsonPath('fonte', 'mock');

        $this->getJson("/api/areas/{$inativa->id}")->assertNotFound();
    }

    public function test_exige_latitude_e_longitude_juntas(): void
    {
        $this->getJson('/api/areas?lat=-19.9')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lng');
    }
}
