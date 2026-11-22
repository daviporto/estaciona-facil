<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Estaciona Fácil',
            'email' => 'admin@estacionafacil.test',
            'telefone' => '(31) 99999-0001',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $admin->carteira()->create(['saldo_centavos' => 0]);

        $motorista = User::create([
            'name' => 'Motorista Demo',
            'email' => 'motorista@estacionafacil.test',
            'telefone' => '(31) 99999-0002',
            'password' => 'password',
            'role' => 'motorista',
        ]);
        $motorista->carteira()->create(['saldo_centavos' => 5000]);

        $motorista->veiculos()->createMany([
            [
                'placa' => 'ABC1D23',
                'marca' => 'Fiat',
                'modelo' => 'Argo',
                'cor' => 'Branco',
                'ativo' => true,
            ],
            [
                'placa' => 'DEF5678',
                'marca' => 'Volkswagen',
                'modelo' => 'Gol',
                'cor' => 'Prata',
                'ativo' => true,
            ],
        ]);
    }
}
