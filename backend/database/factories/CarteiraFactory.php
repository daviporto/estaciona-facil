<?php

namespace Database\Factories;

use App\Models\Carteira;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Carteira>
 */
class CarteiraFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'saldo_centavos' => 5000,
        ];
    }
}
