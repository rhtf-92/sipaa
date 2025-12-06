<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProgramaEstudio>
 */
class ProgramaEstudioFactory extends Factory
{
    public function definition(): array
    {
        $programas = [
            'Computación e Informática',
            'Enfermería Técnica',
            'Contabilidad',
            'Administración de Empresas',
            'Mecánica Automotriz',
        ];
        $nombre = fake()->randomElement($programas);

        return [
            'codigo' => fake()->unique()->lexify('???'),
            'nombre' => $nombre,
            'descripcion' => 'Programa de estudios en ' . $nombre,
            'duracion_semestres' => 6,
            'grado_academico' => 'Técnico',
            'titulo_otorgado' => 'Profesional Técnico en ' . $nombre,
            'resolucion_autorizacion' => 'R.D. N° ' . fake()->numberBetween(100, 999) . '-2020',
            'activo' => true,
        ];
    }
}
