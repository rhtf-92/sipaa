<?php

namespace Database\Factories;

use App\Models\Estudiante;
use App\Models\PeriodoLectivo;
use App\Models\Turno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Matricula>
 */
class MatriculaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'estudiante_id' => Estudiante::factory(),
            'periodo_lectivo_id' => PeriodoLectivo::factory(),
            'turno_id' => Turno::factory(),
            'codigo_matricula' => 'MAT-' . date('Y') . '-' . str_pad(fake()->unique()->randomNumber(6), 6, '0', STR_PAD_LEFT),
            'ciclo' => fake()->numberBetween(1, 6),
            'seccion' => fake()->randomElement(['A', 'B', 'C']),
            'tipo' => 'Regular',
            'condicion' => 'Nuevo',
            'estado' => 'Matriculado',
            'fecha_matricula' => now(),
        ];
    }
}
