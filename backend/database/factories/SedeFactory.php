<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Sede>
 */
class SedeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->lexify('S???'),
            'nombre' => 'Sede ' . fake()->city(),
            'direccion' => fake()->address(),
            'telefono' => fake()->numerify('#######'),
            'email' => fake()->companyEmail(),
            'activo' => true,
        ];
    }
}
