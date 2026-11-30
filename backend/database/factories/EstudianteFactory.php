<?php

namespace Database\Factories;

use App\Models\ProgramaEstudio;
use App\Models\Sede;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Estudiante>
 */
class EstudianteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'programa_estudio_id' => ProgramaEstudio::factory(),
            'sede_id' => Sede::factory(),
            'turno_id' => Turno::factory(),
            'codigo' => 'EST-' . date('Y') . '-' . str_pad(fake()->unique()->randomNumber(4), 4, '0', STR_PAD_LEFT),
            'tipo_documento' => 'DNI',
            'numero_documento' => fake()->unique()->numerify('########'),
            'apellido_paterno' => fake()->lastName(),
            'apellido_materno' => fake()->lastName(),
            'nombres' => fake()->firstName() . ' ' . fake()->firstName(),
            'sexo' => fake()->randomElement(['M', 'F']),
            'fecha_nacimiento' => fake()->dateTimeBetween('-30 years', '-18 years'),
            'email' => fake()->unique()->safeEmail(),
             'telefono' => fake()->numerify('9########'),
            'ciclo_actual' => fake()->numberBetween(1, 6),
            'fecha_ingreso' => now(),
            'anio_ingreso' => now()->year,
            'estado' => 'Activo',
            'activo' => true,
        ];
    }
}
