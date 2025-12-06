<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProcesoAdmision>
 */
class ProcesoAdmisionFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->numberBetween(2024, 2026);
        $ciclo = fake()->randomElement(['I', 'II']);

        return [
            'codigo' => "ADM-{$year}-{$ciclo}",
            'nombre' => "Admisión {$year}-{$ciclo}",
            'descripcion' => 'Proceso de Admisión',
            'fecha_inicio_inscripcion' => now(),
            'fecha_fin_inscripcion' => now()->addMonths(2),
            'fecha_examen' => now()->addMonths(2)->addDays(7),
            'fecha_publicacion_resultados' => now()->addMonths(2)->addDays(14),
            'estado' => 'Abierto',
            'activo' => true,
        ];
    }
}
