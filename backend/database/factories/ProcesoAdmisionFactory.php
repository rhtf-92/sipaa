<?php

namespace Database\Factories;

use App\Models\PeriodoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProcesoAdmision>
 */
class ProcesoAdmisionFactory extends Factory
{
    public function definition(): array
    {
        $start = now('America/Lima')->startOfDay();

        return [
            'periodo_lectivo_id' => PeriodoLectivo::factory(),
            'codigo' => fake()->unique()->bothify('ADM-####-??'),
            'nombre' => 'Admisión ' . $start->year,
            'fecha_inicio_inscripcion' => $start,
            'fecha_fin_inscripcion' => $start->copy()->addMonths(2),
            'fecha_examen' => $start->copy()->addMonths(2)->addDays(7),
            'fecha_publicacion_resultados' => $start->copy()->addMonths(2)->addDays(14),
            'estado' => 'Inscripciones',
            'activo' => true,
        ];
    }
}
