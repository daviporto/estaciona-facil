<?php

namespace Database\Seeders;

use App\Models\AreaEstacionamento;
use Illuminate\Database\Seeder;

class AreaEstacionamentoSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            ['codigo' => 'BH-SAV-001', 'nome' => 'Rua Pernambuco', 'bairro' => 'Savassi', 'logradouro' => 'Rua Pernambuco, entre Av. Getúlio Vargas e Rua Antônio de Albuquerque', 'latitude' => -19.9370, 'longitude' => -43.9330, 'vagas_totais' => 40, 'duracao_maxima_minutos' => 120, 'preco_periodo_centavos' => 500],
            ['codigo' => 'BH-SAV-002', 'nome' => 'Rua Antônio de Albuquerque', 'bairro' => 'Savassi', 'logradouro' => 'Rua Antônio de Albuquerque, próximo à Praça Savassi', 'latitude' => -19.9340, 'longitude' => -43.9270, 'vagas_totais' => 30, 'duracao_maxima_minutos' => 120, 'preco_periodo_centavos' => 500],
            ['codigo' => 'BH-SAV-003', 'nome' => 'Avenida do Contorno', 'bairro' => 'Savassi', 'logradouro' => 'Avenida do Contorno, trecho Savassi', 'latitude' => -19.9350, 'longitude' => -43.9260, 'vagas_totais' => 60, 'duracao_maxima_minutos' => 300, 'preco_periodo_centavos' => 600],
            ['codigo' => 'BH-FUN-001', 'nome' => 'Rua dos Aimorés', 'bairro' => 'Funcionários', 'logradouro' => 'Rua dos Aimorés, entre Av. Afonso Pena e Rua da Bahia', 'latitude' => -19.9350, 'longitude' => -43.9250, 'vagas_totais' => 45, 'duracao_maxima_minutos' => 120, 'preco_periodo_centavos' => 500],
            ['codigo' => 'BH-FUN-002', 'nome' => 'Rua da Bahia', 'bairro' => 'Funcionários', 'logradouro' => 'Rua da Bahia, trecho Funcionários', 'latitude' => -19.9280, 'longitude' => -43.9300, 'vagas_totais' => 50, 'duracao_maxima_minutos' => 120, 'preco_periodo_centavos' => 500],
            ['codigo' => 'BH-FUN-003', 'nome' => 'Avenida Afonso Pena', 'bairro' => 'Funcionários', 'logradouro' => 'Avenida Afonso Pena, entre Rua dos Aimorés e Rua da Bahia', 'latitude' => -19.9245, 'longitude' => -43.9352, 'vagas_totais' => 80, 'duracao_maxima_minutos' => 300, 'preco_periodo_centavos' => 600],
            ['codigo' => 'BH-LOU-001', 'nome' => 'Avenida Álvares Cabral', 'bairro' => 'Lourdes', 'logradouro' => 'Avenida Álvares Cabral, próximo à Rua da Bahia', 'latitude' => -19.9290, 'longitude' => -43.9440, 'vagas_totais' => 35, 'duracao_maxima_minutos' => 300, 'preco_periodo_centavos' => 600],
            ['codigo' => 'BH-LOU-002', 'nome' => 'Rua da Bahia', 'bairro' => 'Lourdes', 'logradouro' => 'Rua da Bahia, trecho Lourdes', 'latitude' => -19.9260, 'longitude' => -43.9410, 'vagas_totais' => 25, 'duracao_maxima_minutos' => 120, 'preco_periodo_centavos' => 500],
            ['codigo' => 'BH-CEN-001', 'nome' => 'Avenida Amazonas', 'bairro' => 'Centro', 'logradouro' => 'Avenida Amazonas, entre Rua São Paulo e Rua Tupis', 'latitude' => -19.9200, 'longitude' => -43.9400, 'vagas_totais' => 70, 'duracao_maxima_minutos' => 120, 'preco_periodo_centavos' => 500],
            ['codigo' => 'BH-CEN-002', 'nome' => 'Rua São Paulo', 'bairro' => 'Centro', 'logradouro' => 'Rua São Paulo, entre Av. Amazonas e Av. Afonso Pena', 'latitude' => -19.9180, 'longitude' => -43.9370, 'vagas_totais' => 55, 'duracao_maxima_minutos' => 300, 'preco_periodo_centavos' => 600],
        ];

        foreach ($areas as $area) {
            AreaEstacionamento::create(array_merge([
                'minutos_por_periodo' => 60,
                'abre_as' => '08:00',
                'fecha_as' => '18:00',
                'ativo' => true,
            ], $area));
        }
    }
}
