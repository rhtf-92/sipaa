<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PeriodoLectivo>
 */
class PeriodoLectivoFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->numberBetween(2024, 2026);
        $semestre = fake()->randomElement(['I', 'II']);

        return [
            'codigo' => "{$year}-{$semestre}",
            'nombre' => "Periodo Académico {$year}-{$semestre}",
            'fecha_inicio' => $semestre === 'I' ? "{$year}-03-01" : "{$year}-08-01",
            'fecha_fin' => $semestre === 'I' ? "{$year}-07-31" : "{$year}-12-20",
            'estado' => 'Activo',
            'activo' => true,
        ];
    }
}
